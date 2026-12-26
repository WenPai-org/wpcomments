<?php
/**
 * SuiteRegistrar M1 registration & D-54 opt-in UsageBeacon integration for WPComments.
 *
 * Strictly opt-in (default OFF), zero PII, white-label suppressed.
 *
 * @package WPComments
 */

namespace WPComments;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class WPComments_Telemetry {

	public const OPT_IN_OPTION = 'wpcomments_telemetry_opt_in';
	public const POST_ACTION   = 'wpcomments_save_telemetry';
	public const NONCE_ACTION  = 'wpcomments_telemetry_opt_in';
	public const ENDPOINT_URL  = 'https://updates.wenpai.net/api/v1/telemetry';
	public const CRON_HOOK     = 'wenpai_core_usage_beacon_wpcomments';

	/**
	 * Whether admin_post handler is registered.
	 *
	 * @var bool
	 */
	private static $initialized = false;

	/**
	 * Register SuiteRegistrar spec and admin_post handler idempotently.
	 *
	 * @return void
	 */
	public static function init(): void {
		if ( defined( 'WPINC' ) && function_exists( 'add_action' ) && function_exists( 'did_action' ) && ! did_action( 'init' ) ) {
			add_action( 'init', array( __CLASS__, 'register_suite' ), 5 );
		} else {
			self::register_suite();
		}
		if ( self::$initialized || ! function_exists( 'add_action' ) ) {
			return;
		}
		add_action( 'admin_post_' . self::POST_ACTION, array( __CLASS__, 'handle_post_save' ) );
		self::$initialized = true;
	}

	/**
	 * Reset initialization state for unit tests.
	 *
	 * @return void
	 */
	public static function reset_for_tests(): void {
		self::$initialized = false;
	}

	/**
	 * Whether user explicitly opted into anonymous usage telemetry (default false).
	 *
	 * @return bool
	 */
	public static function is_opted_in(): bool {
		$val = function_exists( 'get_option' ) ? get_option( self::OPT_IN_OPTION, false ) : false;
		if ( is_bool( $val ) ) {
			return $val;
		}
		if ( is_int( $val ) ) {
			return 1 === $val;
		}
		if ( is_string( $val ) ) {
			return in_array( strtolower( trim( $val ) ), array( '1', 'true', 'yes', 'on' ), true );
		}
		return false;
	}

	/**
	 * Persist opt-in preference (non-autoload) and reconcile UsageBeacon weekly cron.
	 *
	 * @param bool $enabled Desired opt-in state.
	 * @return bool
	 */
	public static function set_opt_in( bool $enabled ): bool {
		if ( function_exists( 'update_option' ) ) {
			update_option( self::OPT_IN_OPTION, $enabled ? 1 : 0, false );
		}
		if ( class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) && class_exists( '\WenPai\PluginCore\Telemetry\UsageBeacon' ) ) {
			$guard = new \WenPai\PluginCore\Ecosystem\EcoServiceGuard( 'wpcomments', array( \WenPai\PluginCore\Telemetry\UsageBeacon::SERVICE_ID ) );
			$guard->set_service_enabled( \WenPai\PluginCore\Telemetry\UsageBeacon::SERVICE_ID, $enabled );
		}
		if ( class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon( 'wpcomments' );
			if ( null !== $beacon ) {
				$beacon->register_cron();
			}
		}
		if ( ! $enabled ) {
			self::clear_scheduled_cron();
		}
		return true;
	}

	/**
	 * Clear scheduled UsageBeacon cron hook on opt-out or deactivation.
	 *
	 * @return void
	 */
	public static function clear_scheduled_cron(): void {
		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}
	}

	/**
	 * Register WPComments with WenPai\PluginCore\Ecosystem\SuiteRegistrar (M1 + UsageBeacon).
	 *
	 * @return bool
	 */
	public static function register_suite(): bool {
		if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			$loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
			if ( is_readable( $loader ) ) {
				require_once $loader;
			}
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
				wenpai_plugin_core_boot();
			}
		}
		if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			return false;
		}

		\WenPai\PluginCore\Ecosystem\SuiteRegistrar::register(
			array(
				'slug'              => 'wpcomments',
				'name'              => ( function_exists( 'did_action' ) && did_action( 'init' ) ) ? __( '文派品注', 'wpcomments' ) : '文派品注',
				'plugin_name'       => 'WPComments',
				'version'           => defined( 'WPCOMMENTS_VERSION' ) ? (string) WPCOMMENTS_VERSION : '2.0.1',
				'homepage_url'      => 'https://wpcy.com/comments',
				'docs_url'          => 'https://wpcy.com/document',
				'support_url'       => 'https://meta.cyberforums.com/c/wenpai-org/2',
				'multisite_profile' => 'M1',
				'store'             => WPComments_Multisite_Store::store(),
				'diagnostics'       => array( __CLASS__, 'diagnostics_payload' ),
				'status'            => array( __CLASS__, 'suite_status_payload' ),
				'telemetry'         => self::beacon_spec(),
			)
		);
		return true;
	}

	/**
	 * Build secret-free diagnostic payload for SuiteRegistrar.
	 *
	 * @return array<string, mixed>
	 */
	public static function diagnostics_payload(): array {
		$summary = WPComments_Suite_Integration::runtime_summary();
		$health  = ( $summary['comments_disabled'] || $summary['enabled_count'] > 0 ) ? 'ok' : 'warn';
		$text    = $summary['comments_disabled']
			? __( '已全站禁用评论', 'wpcomments' )
			: sprintf( '%d/%d 模块启用', $summary['enabled_count'], $summary['total_count'] );

		return array(
			'version' => defined( 'WPCOMMENTS_VERSION' ) ? (string) WPCOMMENTS_VERSION : '2.0.1',
			'health'  => $health,
			'summary' => $text,
			'details' => array(
				'comments_disabled' => $summary['comments_disabled'],
				'enabled_count'     => $summary['enabled_count'],
				'total_count'       => $summary['total_count'],
			),
		);
	}

	/**
	 * Build SuiteRegistrar service status payload.
	 *
	 * @return array<string, string>
	 */
	public static function suite_status_payload(): array {
		$st    = WPComments_Suite_Integration::filter_service_status( array() );
		$entry = isset( $st['noise'] ) ? $st['noise'] : array();
		return array(
			'status'       => isset( $entry['state'] ) ? (string) $entry['state'] : 'inactive',
			'summary'      => isset( $entry['summary'] ) ? (string) $entry['summary'] : '',
			'action_label' => isset( $entry['action_label'] ) ? (string) $entry['action_label'] : '',
			'action_url'   => isset( $entry['action_url'] ) ? (string) $entry['action_url'] : '',
		);
	}

	/**
	 * Return UsageBeacon telemetry spec.
	 *
	 * @return array<string, mixed>
	 */
	public static function beacon_spec(): array {
		return array(
			'endpoint'          => self::ENDPOINT_URL,
			'opt_in_option'     => self::OPT_IN_OPTION,
			'features_callback' => array( __CLASS__, 'enabled_features' ),
		);
	}

	/**
	 * Return strictly zero-PII active module feature slugs for UsageBeacon.
	 *
	 * @return string[]
	 */
	public static function enabled_features(): array {
		$features = array();
		if ( (bool) WPComments_Suite_Integration::effective_setting( 'wpcomments_disable_comments', false ) ) {
			$features[] = 'disable_comments';
		}
		foreach ( array_keys( WPComments_Suite_Integration::module_catalog() ) as $opt_key ) {
			if ( (bool) WPComments_Suite_Integration::effective_setting( $opt_key, false ) ) {
				$features[] = str_replace( 'wpcomments_enable_', '', $opt_key );
			}
		}
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			$features[] = 'multisite_m1';
		}
		return $features;
	}

	/**
	 * Build D-54 help_page() telemetry_opt_in config array.
	 *
	 * @param array<string, mixed> $display Display metadata.
	 * @return array<string, mixed>
	 */
	public static function help_page_config( array $display ): array {
		$action_url = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : 'admin-post.php';
		$nonce      = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( self::NONCE_ACTION ) : '';
		return array(
			'enabled'        => self::is_opted_in(),
			'option_name'    => self::OPT_IN_OPTION,
			'action_url'     => $action_url,
			'ajax_action'    => self::POST_ACTION,
			'nonce'          => $nonce,
			'nonce_name'     => '_wpnonce',
			'whitelabel'     => ! empty( $display['whitelabel'] ),
			'hide_links'     => ! empty( $display['whitelabel'] ),
		);
	}

	/**
	 * Handle POST submission from Help page telemetry opt-in card.
	 *
	 * @return void
	 */
	public static function handle_post_save(): void {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '您没有足够权限访问此页面。', 'wpcomments' ) );
			return;
		}
		check_admin_referer( self::NONCE_ACTION );

		$raw_val = isset( $_POST[ self::OPT_IN_OPTION ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::OPT_IN_OPTION ] ) ) : '0';
		$enabled = in_array( strtolower( trim( $raw_val ) ), array( '1', 'true', 'yes', 'on' ), true );
		self::set_opt_in( $enabled );

		wp_safe_redirect(
			WPComments_Suite_Integration::settings_url(
				array(
					'tab'              => 'help',
					'settings-updated' => 'true',
				)
			)
		);
		exit;
	}
}
