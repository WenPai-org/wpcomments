<?php
/**
 * Multisite M1 option governance adapter for WPComments (MULTISITE-STD-2026-20).
 *
 * Bridges WenPai\PluginCore\Storage\MultisiteOptionStore (MODE_NETWORK_DEFAULT_SITE_OVERRIDE)
 * with legacy per-key site/network options for 100% backward compatibility.
 *
 * @package WPComments
 */

namespace WPComments;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class WPComments_Multisite_Store {

	public const STORE_OPTION = 'wpcomments_ms_store';

	public const TAB_KEY_GROUPS = array(
		'basic'         => array(
			'wpcomments_disable_comments',
			'wpcomments_enable_validation',
			'wpcomments_enable_remove_website_field',
			'wpcomments_enable_private_comments',
			'wpcomments_enable_comment_limiter',
		),
		'features'      => array(
			'wpcomments_enable_role_badge',
			'wpcomments_enable_report_comments',
			'wpcomments_report_logged_in_only',
			'wpcomments_report_min_interval',
			'wpcomments_report_retention_days',
			'wpcomments_report_privacy_notice',
		),
		'management'    => array(
			'wpcomments_enable_delete_pending',
			'wpcomments_enable_frequently_replies',
			'wpcomments_enable_moderation_info',
			'wpcomments_enable_sticky_comments',
			'wpcomments_enable_gongan_beian',
		),
		'notifications' => array(
			'wpcomments_enable_email_notification',
		),
	);

	/**
	 * Cached MultisiteOptionStore instance.
	 *
	 * @var \WenPai\PluginCore\Storage\MultisiteOptionStore|null
	 */
	private static $store = null;

	/**
	 * Whether wp_delete_site cleanup hook is registered.
	 *
	 * @var bool
	 */
	private static $cleanup_registered = false;

	/**
	 * Default values for the 17 network-governed WPComments options.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'wpcomments_disable_comments'            => false,
			'wpcomments_enable_validation'           => false,
			'wpcomments_enable_remove_website_field' => false,
			'wpcomments_enable_private_comments'     => false,
			'wpcomments_enable_comment_limiter'      => false,
			'wpcomments_enable_role_badge'           => false,
			'wpcomments_enable_report_comments'      => false,
			'wpcomments_report_logged_in_only'       => false,
			'wpcomments_report_min_interval'         => 10,
			'wpcomments_report_retention_days'       => 90,
			'wpcomments_report_privacy_notice'       => '举报将记录必要信息用于防刷与审核，数据保留 {days} 天。',
			'wpcomments_enable_delete_pending'       => false,
			'wpcomments_enable_frequently_replies'   => false,
			'wpcomments_enable_moderation_info'      => false,
			'wpcomments_enable_sticky_comments'      => false,
			'wpcomments_enable_gongan_beian'         => false,
			'wpcomments_enable_email_notification'   => false,
		);
	}

	/**
	 * Optional wp-config.php constant overrides.
	 *
	 * @return array<string, string>
	 */
	public static function constant_map(): array {
		return array(
			'wpcomments_disable_comments' => 'WPCOMMENTS_DISABLE_COMMENTS',
		);
	}

	/**
	 * Return shared M1 MultisiteOptionStore instance.
	 *
	 * @param bool $fresh Force fresh store instance for unit tests.
	 * @return \WenPai\PluginCore\Storage\MultisiteOptionStore|null
	 */
	public static function store( bool $fresh = false ): ?\WenPai\PluginCore\Storage\MultisiteOptionStore {
		if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
			$loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
			if ( is_readable( $loader ) ) {
				require_once $loader;
			}
			if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
				wenpai_plugin_core_boot();
			}
		}
		if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
			return null;
		}
		if ( $fresh || null === self::$store ) {
			self::$store = new \WenPai\PluginCore\Storage\MultisiteOptionStore(
				'wpcomments',
				self::STORE_OPTION,
				\WenPai\PluginCore\Storage\MultisiteOptionStore::MODE_NETWORK_DEFAULT_SITE_OVERRIDE,
				array(
					'defaults'      => self::defaults(),
					'constant_map'  => self::constant_map(),
					'autoload'      => false,
					'lock_meta_key' => '_network_locked',
				)
			);
		}
		return self::$store;
	}

	/**
	 * Reset cached store state for unit tests.
	 *
	 * @return void
	 */
	public static function reset_for_tests(): void {
		self::$store              = null;
		self::$cleanup_registered = false;
	}

	/**
	 * Wire wp_delete_site cleanup hook via MultisiteOptionStore.
	 *
	 * @return void
	 */
	public static function register_cleanup_hook(): void {
		if ( self::$cleanup_registered ) {
			return;
		}
		$store = self::store();
		if ( null !== $store ) {
			$store->register_site_delete_cleanup( array( __CLASS__, 'cleanup_deleted_site_extras' ) );
			self::$cleanup_registered = true;
		}
	}

	/**
	 * Clean per-site WPComments options when a subsite is deleted.
	 *
	 * @param int $blog_id Deleted blog ID.
	 * @return void
	 */
	public static function cleanup_deleted_site_extras( int $blog_id ): void {
		if ( $blog_id <= 0 ) {
			return;
		}
		$keys = array_merge(
			array_keys( self::defaults() ),
			array(
				'wpcomments_private_comment_options',
				'wpcomments_comment_limiter_options',
				'wpcomments_report_threshold',
				'wpcomments_frequently_replies',
				'wpcomments_character_limiter_options',
				'wpcomments_moderation_info_position',
				'wpcomments_moderation_info_show_author',
				'wpcomments_moderation_show_last_modified',
				'wpcomments_moderation_show_edit_author',
				'wpcomments_db_version',
				'wpcomments_delete_data_on_uninstall',
				'wpcomments_email_admin_notification',
				'wpcomments_email_admin_email',
				'wpcomments_email_default_subscribe',
				'wpcomments_email_gdpr_enabled',
				'wpcomments_email_privacy_url',
				'wpcomments_email_from_email',
				'wpcomments_email_from_name',
				'wpcomments_email_subject_type',
				'wpcomments_email_custom_subject',
				'wpcomments_telemetry_opt_in',
				'_wpcomments_demo_backup',
				'_wpcomments_demo_state',
				'_wpcomments_demo_stats',
			)
		);
		if ( class_exists( '\WenPai\PluginCore\Storage\OptionMergeHelper' ) ) {
			\WenPai\PluginCore\Storage\OptionMergeHelper::delete_site_options_for_blog( $blog_id, $keys );
		} elseif ( function_exists( 'delete_blog_option' ) ) {
			foreach ( $keys as $k ) {
				delete_blog_option( $blog_id, $k );
			}
		}
	}

	/**
	 * Whether network policy hides the subsite menu from subsite admins.
	 *
	 * @return bool
	 */
	public static function is_subsite_menu_hidden(): bool {
		$store = self::store();
		if ( null !== $store && $store->is_subsite_menu_hidden() ) {
			return true;
		}
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) || ! function_exists( 'get_site_option' ) ) {
			return false;
		}
		return (bool) get_site_option( 'wenpai_core_hide_subsite_menu_wpcomments', false )
			|| ( (bool) get_site_option( 'wpcomments_network_enabled', 1 ) && (bool) get_site_option( 'wpcomments_network_enforce', 0 ) );
	}

	/**
	 * Whether the subsite menu should be hidden for the current user (Super Admins stay visible).
	 *
	 * @return bool
	 */
	public static function should_hide_subsite_menu(): bool {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return false;
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}
		if ( function_exists( 'current_user_can' ) && current_user_can( 'manage_network_options' ) ) {
			return false;
		}
		return self::is_subsite_menu_hidden();
	}

	/**
	 * Persist subsite menu visibility policy via MultisiteOptionStore.
	 *
	 * @param bool $hidden True to hide menu from subsite admins.
	 * @return bool|\WP_Error
	 */
	public static function set_subsite_menu_hidden( bool $hidden ) {
		$store = self::store();
		if ( null !== $store ) {
			return $store->set_subsite_menu_hidden( $hidden );
		}
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
			return false;
		}
		return function_exists( 'update_site_option' ) && (bool) update_site_option( 'wenpai_core_hide_subsite_menu_wpcomments', $hidden );
	}

	/**
	 * Return normalized list of currently locked option keys.
	 *
	 * @return string[]
	 */
	public static function get_locked_keys(): array {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return array();
		}
		$all_keys = array_keys( self::defaults() );
		if ( function_exists( 'get_site_option' ) ) {
			$net_enabled    = (bool) get_site_option( 'wpcomments_network_enabled', 1 );
			$net_enforce    = (bool) get_site_option( 'wpcomments_network_enforce', 0 );
			$allow_override = (bool) get_site_option( 'wpcomments_allow_site_override', true );
			if ( $net_enforce || ! $allow_override ) {
				return $all_keys;
			}
			if ( ! $net_enabled ) {
				return array();
			}
		}

		$store   = self::store();
		$net_raw = null !== $store ? $store->read_raw( true ) : array();
		if ( array_key_exists( '_network_locked', $net_raw ) && is_array( $net_raw['_network_locked'] ) ) {
			if ( in_array( '*', $net_raw['_network_locked'], true ) ) {
				return $all_keys;
			}
			return array_values( array_intersect( $all_keys, $net_raw['_network_locked'] ) );
		}

		$legacy = function_exists( 'get_site_option' ) ? get_site_option( 'wpcomments_network_controlled_options', array() ) : array();
		if ( ! is_array( $legacy ) ) {
			$legacy = array_filter( array_map( 'trim', explode( ',', (string) $legacy ) ) );
		}
		return array_values( array_intersect( $all_keys, $legacy ) );
	}

	/**
	 * Persist locked keys to both MultisiteOptionStore and legacy site option.
	 *
	 * @param array<int, string> $keys Keys to lock.
	 * @return bool|\WP_Error
	 */
	public static function set_locked_keys( array $keys ) {
		$all_keys = array_keys( self::defaults() );
		$clean    = array_values( array_unique( array_intersect( $all_keys, array_map( 'strval', $keys ) ) ) );

		$store = self::store();
		if ( null !== $store ) {
			$res = $store->set_network_locked_keys( $clean );
			if ( function_exists( 'is_wp_error' ) && is_wp_error( $res ) ) {
				return $res;
			}
		} elseif ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
			return false;
		}
		if ( function_exists( 'update_site_option' ) ) {
			update_site_option( 'wpcomments_network_controlled_options', $clean );
		}
		return true;
	}

	/**
	 * Check whether an option key is locked by constant or network policy.
	 *
	 * @param string $key Option key.
	 * @return bool
	 */
	public static function is_key_locked( string $key ): bool {
		$consts = self::constant_map();
		if ( isset( $consts[ $key ] ) && defined( $consts[ $key ] ) ) {
			return true;
		}
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return false;
		}
		return in_array( $key, self::get_locked_keys(), true );
	}

	/**
	 * Persist network values through MultisiteOptionStore and mirror to legacy site options.
	 *
	 * @param array<string, mixed> $values Key => sanitized value map.
	 * @return bool|\WP_Error
	 */
	public static function save_network_values( array $values ) {
		$clean = array_intersect_key( $values, self::defaults() );
		if ( array() === $clean ) {
			return true;
		}
		$store = self::store();
		if ( null !== $store ) {
			$res = $store->save( $clean, true );
			if ( function_exists( 'is_wp_error' ) && is_wp_error( $res ) ) {
				return $res;
			}
		} elseif ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
			return false;
		}
		if ( function_exists( 'update_site_option' ) ) {
			foreach ( $clean as $k => $v ) {
				update_site_option( $k, $v );
			}
		}
		return true;
	}

	/**
	 * Enforce server-side network lock on subsite pre_update_option_{key} saves.
	 *
	 * @param mixed  $value     New value.
	 * @param mixed  $old_value Old value.
	 * @param string $option    Option key.
	 * @return mixed
	 */
	public static function enforce_subsite_save( $value, $old_value, string $option ) {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return $value;
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return $value;
		}
		if ( self::is_key_locked( $option ) ) {
			return $old_value;
		}
		$store = self::store();
		if ( null !== $store && array_key_exists( $option, self::defaults() ) ) {
			$store->save( array( $option => $value ), false );
		}
		return $value;
	}

	/**
	 * Read effective option value respecting constant > network lock > subsite override > network default > default.
	 *
	 * @param string $option_name Option key.
	 * @param mixed  $default     Fallback default.
	 * @return mixed
	 */
	public static function read_effective_option( string $option_name, $default = false ) {
		$consts = self::constant_map();
		if ( isset( $consts[ $option_name ] ) && defined( $consts[ $option_name ] ) ) {
			return constant( $consts[ $option_name ] );
		}
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return get_option( $option_name, $default );
		}

		$net_enabled    = (bool) get_site_option( 'wpcomments_network_enabled', 1 );
		$net_enforce    = (bool) get_site_option( 'wpcomments_network_enforce', 0 );
		$allow_override = (bool) get_site_option( 'wpcomments_allow_site_override', true );

		if ( $net_enforce || ! $allow_override || ( $net_enabled && self::is_key_locked( $option_name ) ) ) {
			$store   = self::store();
			$net_raw = null !== $store ? $store->read_raw( true ) : array();
			if ( array_key_exists( $option_name, $net_raw ) ) {
				return $net_raw[ $option_name ];
			}
			return get_site_option( $option_name, $default );
		}

		$sentinel = '__wpcomments_opt_missing__';
		$site_val = get_option( $option_name, $sentinel );
		if ( $sentinel !== $site_val ) {
			return $site_val;
		}

		if ( $net_enabled ) {
			$store   = self::store();
			$net_raw = null !== $store ? $store->read_raw( true ) : array();
			if ( array_key_exists( $option_name, $net_raw ) ) {
				return $net_raw[ $option_name ];
			}
			$net_val = get_site_option( $option_name, $sentinel );
			if ( $sentinel !== $net_val ) {
				return $net_val;
			}
		}

		return $default;
	}
}
