<?php
/**
 * WordPress 6.9+ Core Abilities and EcoServiceGuard bridge for WPComments.
 *
 * Exposes a single read-only diagnostic ability (`wpcomments/status`) gated by
 * `manage_options` and returning non-secret version and feature flags only.
 *
 * @package WPComments
 * @since   2.1.0
 */

namespace WPComments;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\WPComments_Abilities', false ) ) {

	/**
	 * Read-only WP 6.9+ Ability and canonical EcoServiceGuard helper.
	 */
	final class WPComments_Abilities {

		const CATEGORY       = 'wpcomments';
		const ABILITY_STATUS = 'wpcomments/status';
		const ECO_OPTION_KEY = 'wpcomments_eco_services';

		/**
		 * Canonical WenPai EcosystemCatalog service IDs consumed by WPComments.
		 *
		 * @var array<int, string>
		 */
		const DECLARED_SERVICES = array(
			'wpbridge_updates',
		);

		/**
		 * Cached EcoServiceGuard singleton.
		 *
		 * @var \WenPai\PluginCore\Ecosystem\EcoServiceGuard|null
		 */
		private static $eco_guard = null;

		/**
		 * Register WP 6.9+ Abilities API hooks cleanly when WordPress loads.
		 *
		 * @return void
		 */
		public static function register_hooks(): void {
			if ( ! function_exists( 'add_action' ) ) {
				return;
			}
			add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
			add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ), 20 );
		}

		/**
		 * Return the shared EcoServiceGuard instance for WPComments canonical services.
		 *
		 * @param bool $fresh Force re-instantiation (for unit tests).
		 * @return \WenPai\PluginCore\Ecosystem\EcoServiceGuard|null
		 */
		public static function eco_service_guard( bool $fresh = false ): ?\WenPai\PluginCore\Ecosystem\EcoServiceGuard {
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
				if ( is_readable( $core_loader ) ) {
					require_once $core_loader;
				}
				if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
					wenpai_plugin_core_boot();
				}
			}
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				return null;
			}
			if ( $fresh || null === self::$eco_guard ) {
				self::$eco_guard = new \WenPai\PluginCore\Ecosystem\EcoServiceGuard(
					'wpcomments',
					self::DECLARED_SERVICES,
					array(
						'option_key' => self::ECO_OPTION_KEY,
						'env_prefix' => 'WPCOMMENTS',
					)
				);
			}
			return self::$eco_guard;
		}

		/**
		 * Check whether a declared canonical ecosystem service is currently enabled.
		 *
		 * @param string $service_id Canonical EcosystemCatalog service ID.
		 * @return bool
		 */
		public static function is_eco_service_enabled( string $service_id ): bool {
			$guard = self::eco_service_guard();
			if ( null === $guard ) {
				return in_array( $service_id, self::DECLARED_SERVICES, true );
			}
			return $guard->is_service_enabled( $service_id );
		}

		/**
		 * Register `wpcomments` ability category on `wp_abilities_api_categories_init`.
		 *
		 * @return void
		 */
		public static function register_category(): void {
			if ( ! function_exists( 'wp_register_ability_category' ) ) {
				return;
			}
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::CATEGORY ) ) {
				return;
			}
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => function_exists( '__' ) ? __( '文派品注', 'wpcomments' ) : '文派品注',
					'description' => function_exists( '__' ) ? __( '文派品注运行状态与功能开关只读诊断工具。', 'wpcomments' ) : '文派品注运行状态与功能开关只读诊断工具。',
				)
			);
		}

		/**
		 * Register read-only `wpcomments/status` ability on `wp_abilities_api_init`.
		 *
		 * @return void
		 */
		public static function register_abilities(): void {
			if ( ! function_exists( 'wp_register_ability' ) ) {
				return;
			}
			if ( function_exists( 'wp_has_ability' ) && wp_has_ability( self::ABILITY_STATUS ) ) {
				return;
			}
			wp_register_ability(
				self::ABILITY_STATUS,
				array(
					'label'               => function_exists( '__' ) ? __( '文派品注状态诊断', 'wpcomments' ) : '文派品注状态诊断',
					'description'         => '返回文派品注版本号、双核套件版本、功能模块开关与生态服务状态摘要。只读，不返回任何密钥、令牌或用户邮箱。',
					'category'            => self::CATEGORY,
					'input_schema'        => array(
						'type'                 => 'object',
						'properties'           => array(),
						'additionalProperties' => false,
					),
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
					'execute_callback'    => array( __CLASS__, 'execute_status' ),
					'meta'                => array(
						'public'       => true,
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => true,
							'destructive' => false,
							'idempotent'  => true,
						),
						'mcp'          => array(
							'public' => true,
						),
					),
				)
			);
		}

		/**
		 * Require `manage_options` capability for diagnostic ability access.
		 *
		 * @return bool
		 */
		public static function check_permission(): bool {
			return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
		}

		/**
		 * Execute `wpcomments/status` and return non-secret version and feature flags only.
		 *
		 * @param array<string, mixed> $input Optional input payload (unused).
		 * @return array<string, mixed>
		 */
		public static function execute_status( $input = array() ): array {
			unset( $input );

			$kit_info  = function_exists( 'wenpai_admin_ui_info' ) ? wenpai_admin_ui_info() : array();
			$core_info = function_exists( 'wenpai_plugin_core_info' ) ? wenpai_plugin_core_info() : array();

			$feature_map = array(
				'comments_disabled'            => 'wpcomments_disable_comments',
				'role_badge_enabled'           => 'wpcomments_enable_role_badge',
				'delete_pending_enabled'       => 'wpcomments_enable_delete_pending',
				'remove_website_field_enabled' => 'wpcomments_enable_remove_website_field',
				'frequently_replies_enabled'   => 'wpcomments_enable_frequently_replies',
				'validation_enabled'           => 'wpcomments_enable_validation',
				'moderation_info_enabled'      => 'wpcomments_enable_moderation_info',
				'email_notification_enabled'   => 'wpcomments_enable_email_notification',
				'private_comments_enabled'     => 'wpcomments_enable_private_comments',
				'comment_limiter_enabled'      => 'wpcomments_enable_comment_limiter',
				'report_comments_enabled'      => 'wpcomments_enable_report_comments',
				'sticky_comments_enabled'      => 'wpcomments_enable_sticky_comments',
				'gongan_beian_enabled'         => 'wpcomments_enable_gongan_beian',
			);

			$features = array();
			$from_bs  = class_exists( __NAMESPACE__ . '\WPComments_Bootstrap', false )
				? WPComments_Bootstrap::get_instance()->get_current_settings()
				: array();
			foreach ( $feature_map as $flag => $option_key ) {
				if ( array_key_exists( $flag, $from_bs ) ) {
					$features[ $flag ] = (bool) $from_bs[ $flag ];
				} else {
					$features[ $flag ] = function_exists( 'get_option' ) && (bool) get_option( $option_key, false );
				}
			}

			$eco_states = array();
			foreach ( self::DECLARED_SERVICES as $sid ) {
				$eco_states[ $sid ] = self::is_eco_service_enabled( $sid );
			}

			return array(
				'plugin'                 => 'wpcomments',
				'version'                => defined( 'WPCOMMENTS_VERSION' ) ? (string) WPCOMMENTS_VERSION : '',
				'db_version'             => defined( 'WPCOMMENTS_DB_VERSION' ) ? (string) WPCOMMENTS_DB_VERSION : '',
				'active'                 => true,
				'kit_version'            => isset( $kit_info['version'] ) ? (string) $kit_info['version'] : '',
				'core_version'           => isset( $core_info['version'] ) ? (string) $core_info['version'] : '',
				'updater_via_plugincore' => class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ),
				'is_network_activated'   => defined( 'WPCOMMENTS_IS_NETWORK' ) ? (bool) WPCOMMENTS_IS_NETWORK : false,
				'features'               => $features,
				'eco_services'           => $eco_states,
			);
		}
	}
}
