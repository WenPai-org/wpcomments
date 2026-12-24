<?php
/**
 * Offline unit tests for WPComments PluginCore UpdaterClient, EcoServiceGuard, and wpcomments/status Ability.
 *
 * Run: php tests/unit-plugincore-updater-and-abilities.php
 *
 * @package WPComments
 */

define( 'ABSPATH', '/tmp/wp/' );
define( 'WENPAI_CORE_UNIT_TEST', true );
define( 'WPCOMMENTS_VERSION', '2.0.1' );
define( 'WPCOMMENTS_DB_VERSION', '3' );
define( 'WPCOMMENTS_PATH', dirname( __DIR__ ) . '/' );
define( 'WPCOMMENTS_IS_NETWORK', false );

$GLOBALS['wpc_pc_filters']    = array();
$GLOBALS['wpc_pc_actions']    = array();
$GLOBALS['wpc_pc_transients'] = array();
$GLOBALS['wpc_pc_options']    = array(
	'wpcomments_enable_frequently_replies' => true,
	'wpcomments_enable_role_badge'         => true,
);
$GLOBALS['wpc_pc_overrides']  = array();
$GLOBALS['wpc_pc_brand']      = '';
$GLOBALS['wpc_pc_is_admin']   = false;
$GLOBALS['wpc_pc_categories'] = array();
$GLOBALS['wpc_pc_abilities']  = array();

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
			$this->data    = $data;
		}
		public function get_error_code() {
			return $this->code;
		}
		public function get_error_message() {
			return $this->message;
		}
	}
}
if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ) {
		return $thing instanceof WP_Error;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $cb, $prio = 10, $args = 1 ) {
		$GLOBALS['wpc_pc_filters'][ $hook ][] = array( $cb, $prio, $args );
		return true;
	}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $cb, $prio = 10, $args = 1 ) {
		$GLOBALS['wpc_pc_actions'][ $hook ][] = array( $cb, $prio, $args );
		return true;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		unset( $args );
		if ( array_key_exists( $hook, $GLOBALS['wpc_pc_overrides'] ) ) {
			return $GLOBALS['wpc_pc_overrides'][ $hook ];
		}
		if ( 'wenpai_plugin_display' === $hook && '' !== $GLOBALS['wpc_pc_brand'] ) {
			return array(
				'brand'      => $GLOBALS['wpc_pc_brand'],
				'whitelabel' => true,
			);
		}
		return $value;
	}
}
if ( ! function_exists( 'get_site_transient' ) ) {
	function get_site_transient( $key ) {
		return array_key_exists( $key, $GLOBALS['wpc_pc_transients'] ) ? $GLOBALS['wpc_pc_transients'][ $key ] : false;
	}
}
if ( ! function_exists( 'set_site_transient' ) ) {
	function set_site_transient( $key, $val, $ttl = 0 ) {
		unset( $ttl );
		$GLOBALS['wpc_pc_transients'][ $key ] = $val;
		return true;
	}
}
if ( ! function_exists( 'delete_site_transient' ) ) {
	function delete_site_transient( $key ) {
		unset( $GLOBALS['wpc_pc_transients'][ $key ] );
		return true;
	}
}
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		return array_key_exists( $key, $GLOBALS['wpc_pc_options'] ) ? $GLOBALS['wpc_pc_options'][ $key ] : $default;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $key, $val, $autoload = null ) {
		unset( $autoload );
		$GLOBALS['wpc_pc_options'][ $key ] = $val;
		return true;
	}
}
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $cap ) {
		return 'manage_options' === $cap && ! empty( $GLOBALS['wpc_pc_is_admin'] );
	}
}
if ( ! function_exists( 'wp_register_ability_category' ) ) {
	function wp_register_ability_category( $slug, $args ) {
		$GLOBALS['wpc_pc_categories'][ $slug ] = $args;
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability_category' ) ) {
	function wp_has_ability_category( $slug ) {
		return isset( $GLOBALS['wpc_pc_categories'][ $slug ] );
	}
}
if ( ! function_exists( 'wp_register_ability' ) ) {
	function wp_register_ability( $name, $args ) {
		$GLOBALS['wpc_pc_abilities'][ $name ] = $args;
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability' ) ) {
	function wp_has_ability( $name ) {
		return isset( $GLOBALS['wpc_pc_abilities'][ $name ] );
	}
}
if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data ) {
		return json_encode( $data );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $html ) {
		return preg_replace( '#<script\b[^>]*>.*?</script>#is', '', (string) $html );
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return (string) $url;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		unset( $domain );
		return (string) $text;
	}
}

$passed = 0;
$failed = 0;
$assert = static function ( $cond, $msg ) use ( &$passed, &$failed ) {
	if ( $cond ) {
		++$passed;
		echo "[PASS] {$msg}\n";
	} else {
		++$failed;
		echo "[FAIL] {$msg}\n";
	}
};

// 1. Dual-kernel boot via lib/wenpai-admin-ui/php/load.php -> core/load.php.
require_once WPCOMMENTS_PATH . 'lib/wenpai-admin-ui/php/load.php';
wenpai_admin_ui_boot();
wenpai_plugin_core_boot();
$assert( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ), 'UpdaterClient boots via lib/wenpai-admin-ui/core/load.php' );
$assert( class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ), 'EcoServiceGuard boots via lib/wenpai-admin-ui/core/load.php' );

require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-updater.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-abilities.php';

// 2. WPComments_Updater delegates to UpdaterClient and registers hooks.
$captured_url = '';
$transport    = static function ( string $url, array $args ) use ( &$captured_url ): array {
	unset( $args );
	$captured_url = $url;
	if ( false !== strpos( $url, '/update-check' ) ) {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => json_encode(
				array(
					'plugins' => array(
						'wpcomments/wpcomments.php' => array(
							'slug'    => 'wpcomments',
							'version' => '2.0.1',
							'url'     => 'https://wpcy.com/comments',
							'package' => 'https://updates.wenpai.net/releases/wpcomments-2.0.1.zip',
							'icons'   => array(
								'svg' => 'https://updates.wenpai.net/bad.svg',
								'2x'  => 'https://updates.wenpai.net/icon-256.png',
							),
						),
					),
				)
			),
		);
	}
	return array(
		'response' => array( 'code' => 200 ),
		'body'     => json_encode(
			array(
				'name'    => '文派品注',
				'slug'    => 'wpcomments',
				'version' => '2.0.1',
			)
		),
	);
};

$updater = new \WPComments_Updater( 'wpcomments/wpcomments.php', '2.0.0', array( 'transport' => $transport ) );
$assert( $updater->client() instanceof \WenPai\PluginCore\Updater\UpdaterClient, 'WPComments_Updater delegates to UpdaterClient' );
$assert( $updater->is_registered(), 'WPComments_Updater registers hooks when not overridden' );
$assert( ! empty( $GLOBALS['wpc_pc_filters']['update_plugins_updates.wenpai.net'] ), 'registers update_plugins_updates.wenpai.net' );
$assert( ! empty( $GLOBALS['wpc_pc_filters']['plugins_api'] ), 'registers plugins_api' );
$assert( ! empty( $GLOBALS['wpc_pc_filters']['upgrader_pre_download'] ), 'registers upgrader_pre_download integrity guard' );
$assert( ! empty( $GLOBALS['wpc_pc_actions']['upgrader_process_complete'] ), 'registers upgrader_process_complete action' );

// 3. check_update and plugin_info with whitelabel brand callback.
$upd = $updater->check_update( false, array( 'Version' => '2.0.0' ), 'wpcomments/wpcomments.php', array( 'zh_CN' ) );
$assert( 'https://updates.wenpai.net/api/v1/update-check' === $captured_url, 'update-check hits updates.wenpai.net/api/v1/update-check' );
$assert( is_object( $upd ) && '2.0.1' === ( $upd->new_version ?? '' ), 'check_update returns newer version payload' );
$assert( is_object( $upd ) && ! isset( $upd->icons['svg'] ) && isset( $upd->icons['2x'] ), 'check_update strips svg icon' );

$GLOBALS['wpc_pc_brand'] = '客户定制评论';
$info                    = $updater->plugin_info( false, 'plugin_information', (object) array( 'slug' => 'wpcomments' ) );
$assert( is_object( $info ) && '客户定制评论' === ( $info->name ?? '' ), 'plugin_info applies whitelabel brand_callback' );
$GLOBALS['wpc_pc_brand'] = '';

// 4. Cooperative override filters.
$GLOBALS['wpc_pc_filters']   = array();
$GLOBALS['wpc_pc_overrides'] = array( 'wpcomments_updater_override' => true );
$y1                          = new \WPComments_Updater( 'wpcomments/wpcomments.php', '2.0.0' );
$assert( ! $y1->is_registered() && empty( $GLOBALS['wpc_pc_filters']['update_plugins_updates.wenpai.net'] ), 'yields on wpcomments_updater_override' );

$GLOBALS['wpc_pc_filters']   = array();
$GLOBALS['wpc_pc_overrides'] = array( 'wenpai_updater_override' => true );
$y2                          = new \WPComments_Updater( 'wpcomments/wpcomments.php', '2.0.0' );
$assert( ! $y2->is_registered() && empty( $GLOBALS['wpc_pc_filters']['update_plugins_updates.wenpai.net'] ), 'yields on wenpai_updater_override' );
$GLOBALS['wpc_pc_overrides'] = array();

// 5. WP 6.9+ Core Ability wpcomments/status & EcoServiceGuard.
\WPComments\WPComments_Abilities::register_hooks();
$assert( ! empty( $GLOBALS['wpc_pc_actions']['wp_abilities_api_categories_init'] ), 'hooks wp_abilities_api_categories_init' );
$assert( ! empty( $GLOBALS['wpc_pc_actions']['wp_abilities_api_init'] ), 'hooks wp_abilities_api_init' );

\WPComments\WPComments_Abilities::register_category();
\WPComments\WPComments_Abilities::register_abilities();
$assert( isset( $GLOBALS['wpc_pc_categories']['wpcomments'] ), 'registers wpcomments ability category' );
$assert( isset( $GLOBALS['wpc_pc_abilities']['wpcomments/status'] ), 'registers wpcomments/status ability' );

$ab          = $GLOBALS['wpc_pc_abilities']['wpcomments/status'];
$annotations = $ab['meta']['annotations'] ?? array();
$assert( true === ( $annotations['readonly'] ?? null ) && false === ( $annotations['destructive'] ?? null ) && true === ( $annotations['idempotent'] ?? null ), 'wpcomments/status annotations are readonly=true, destructive=false, idempotent=true' );

// Non-admin denied; admin allowed.
$GLOBALS['wpc_pc_is_admin'] = false;
$assert( false === call_user_func( $ab['permission_callback'] ), 'wpcomments/status denies non-admin' );
$GLOBALS['wpc_pc_is_admin'] = true;
$assert( true === call_user_func( $ab['permission_callback'] ), 'wpcomments/status allows manage_options admin' );

$status = call_user_func( $ab['execute_callback'], array() );
$assert( '2.0.1' === \WPComments_Updater::VERSION, 'WPComments_Updater::VERSION matches 2.0.1' );
$assert( 'wpcomments' === ( $status['plugin'] ?? '' ) && '2.0.1' === ( $status['version'] ?? '' ), 'wpcomments/status returns plugin and version' );
$assert( '' !== ( $status['kit_version'] ?? '' ) && '' !== ( $status['core_version'] ?? '' ), 'wpcomments/status returns kit and core versions' );
$assert( true === ( $status['updater_via_plugincore'] ?? false ), 'wpcomments/status reports updater_via_plugincore=true' );
$assert( true === ( $status['features']['frequently_replies_enabled'] ?? false ) && true === ( $status['features']['role_badge_enabled'] ?? false ), 'wpcomments/status returns non-secret feature flags' );
$assert( true === ( $status['eco_services']['wpbridge_updates'] ?? false ), 'wpcomments/status includes canonical EcoServiceGuard states' );

// Zero secrets/tokens/keys assertion.
$encoded = strtolower( (string) json_encode( $status ) );
$assert(
	false === strpos( $encoded, 'secret' )
	&& false === strpos( $encoded, 'token' )
	&& false === strpos( $encoded, 'password' )
	&& false === strpos( $encoded, 'api_key' ),
	'wpcomments/status payload contains zero secret/token/password/api_key fields'
);

// EcoServiceGuard Tier-0 lock verification.
$guard = \WPComments\WPComments_Abilities::eco_service_guard( true );
$assert( $guard instanceof \WenPai\PluginCore\Ecosystem\EcoServiceGuard, 'WPComments_Abilities exposes EcoServiceGuard' );
$tier0_err = $guard->set_service_enabled( 'wpbridge_updates', false );
$assert( is_wp_error( $tier0_err ) && 'wenpai_tier0_locked' === $tier0_err->get_error_code(), 'EcoServiceGuard locks Tier-0 wpbridge_updates' );

echo "Summary: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
