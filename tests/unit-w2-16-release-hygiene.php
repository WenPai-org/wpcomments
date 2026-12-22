<?php
/**
 * 离线回归测试（Wave 2 W2-16）：
 * 验证 wpcomments.php 2.0.1 入口加载、停用钩子单站/多站点 Cron 全量清理、
 * init/admin_init 自动 dbDelta 升级挂载，以及 languages/wpcomments.pot 完整性。
 *
 * @package WPComments
 */

declare(strict_types=1);

define( 'WPINC', 'wp-includes' );
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'DAY_IN_SECONDS', 86400 );

$GLOBALS['wpc_w216'] = array(
	'multisite'         => false,
	'network_active'    => false,
	'current_blog'      => 1,
	'sites'             => array( 1, 2, 3 ),
	'get_sites_args'    => array(),
	'switched_blogs'    => array(),
	'restored_count'    => 0,
	'actions'           => array(),
	'filters'           => array(),
	'activation_cb'     => null,
	'deactivation_cb'   => null,
	'cleared_hooks'     => array(),
	'unscheduled_hooks' => array(),
);

function plugin_dir_url( string $file ): string {
	unset( $file );
	return 'https://example.test/wp-content/plugins/wpcomments/';
}
function plugin_dir_path( string $file ): string {
	return dirname( $file ) . '/';
}
function plugin_basename( string $file ): string {
	return 'wpcomments/' . basename( $file );
}
function is_multisite(): bool {
	return (bool) $GLOBALS['wpc_w216']['multisite'];
}
function is_plugin_active_for_network( string $plugin ): bool {
	unset( $plugin );
	return (bool) $GLOBALS['wpc_w216']['network_active'];
}
function add_action( string $hook, $cb, int $prio = 10, int $args = 1 ): bool {
	$GLOBALS['wpc_w216']['actions'][ $hook ][] = array( $cb, $prio, $args );
	return true;
}
function add_filter( string $hook, $cb, int $prio = 10, int $args = 1 ): bool {
	$GLOBALS['wpc_w216']['filters'][ $hook ][] = array( $cb, $prio, $args );
	return true;
}
function register_activation_hook( string $file, $cb ): void {
	unset( $file );
	$GLOBALS['wpc_w216']['activation_cb'] = $cb;
}
function register_deactivation_hook( string $file, $cb ): void {
	unset( $file );
	$GLOBALS['wpc_w216']['deactivation_cb'] = $cb;
}
function get_sites( array $args = array() ): array {
	$GLOBALS['wpc_w216']['get_sites_args'] = $args;
	return $GLOBALS['wpc_w216']['sites'];
}
function switch_to_blog( int $blog_id ): bool {
	$GLOBALS['wpc_w216']['current_blog']     = $blog_id;
	$GLOBALS['wpc_w216']['switched_blogs'][] = $blog_id;
	return true;
}
function restore_current_blog(): bool {
	$GLOBALS['wpc_w216']['restored_count']++;
	$GLOBALS['wpc_w216']['current_blog'] = 1;
	return true;
}
function wp_clear_scheduled_hook( string $hook ): int {
	$blog = $GLOBALS['wpc_w216']['current_blog'];
	$GLOBALS['wpc_w216']['cleared_hooks'][ $blog ][] = $hook;
	return 1;
}
function wp_unschedule_hook( string $hook ): int {
	$blog = $GLOBALS['wpc_w216']['current_blog'];
	$GLOBALS['wpc_w216']['unscheduled_hooks'][ $blog ][] = $hook;
	return 1;
}

$repo_root = dirname( __DIR__ );
require_once $repo_root . '/wpcomments.php';

$failed = 0;
$assert = static function ( bool $cond, string $label ) use ( &$failed ): void {
	if ( $cond ) {
		echo "ok  {$label}\n";
	} else {
		++$failed;
		fwrite( STDERR, "FAIL {$label}\n" );
	}
};

// 1. Version constant & runtime dbDelta upgrade hooks (init + admin_init).
$assert( defined( 'WPCOMMENTS_VERSION' ) && '2.0.1' === WPCOMMENTS_VERSION, 'WPCOMMENTS_VERSION constant is 2.0.1' );

$init_cbs       = array_column( $GLOBALS['wpc_w216']['actions']['init'] ?? array(), 0 );
$admin_init_cbs = array_column( $GLOBALS['wpc_w216']['actions']['admin_init'] ?? array(), 0 );
$assert(
	in_array( 'WPComments\\maybe_upgrade_database', $init_cbs, true )
	&& in_array( 'WPComments\\maybe_upgrade_database', $admin_init_cbs, true ),
	'maybe_upgrade_database hooked on both init and admin_init for in-place ZIP upgrades'
);

// 2. Deactivation hook registration & single-site cleanup of both Cron hooks.
$deact_cb = $GLOBALS['wpc_w216']['deactivation_cb'];
$assert( 'WPComments\\deactivate_wpcomments' === $deact_cb && is_callable( $deact_cb ), 'register_deactivation_hook points to WPComments\\deactivate_wpcomments' );

call_user_func( $deact_cb, false );
$assert(
	in_array( 'wpcomments_cleanup_reports', $GLOBALS['wpc_w216']['cleared_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_reinit_features', $GLOBALS['wpc_w216']['cleared_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_cleanup_reports', $GLOBALS['wpc_w216']['unscheduled_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_reinit_features', $GLOBALS['wpc_w216']['unscheduled_hooks'][1] ?? array(), true ),
	'single-site deactivation clears both wpcomments_cleanup_reports and wpcomments_reinit_features'
);

// 3. Multisite network-wide deactivation clears both Cron hooks on every blog with number=0.
$GLOBALS['wpc_w216']['multisite']         = true;
$GLOBALS['wpc_w216']['cleared_hooks']     = array();
$GLOBALS['wpc_w216']['unscheduled_hooks'] = array();
$GLOBALS['wpc_w216']['switched_blogs']    = array();
$GLOBALS['wpc_w216']['restored_count']    = 0;

call_user_func( $deact_cb, true );
$assert( 0 === ( $GLOBALS['wpc_w216']['get_sites_args']['number'] ?? null ), 'multisite deactivation queries get_sites with number=0' );
$assert( array( 1, 2, 3 ) === $GLOBALS['wpc_w216']['switched_blogs'] && 3 === $GLOBALS['wpc_w216']['restored_count'], 'multisite deactivation switches and restores all 3 blogs' );
foreach ( array( 1, 2, 3 ) as $blog_id ) {
	$assert(
		in_array( 'wpcomments_cleanup_reports', $GLOBALS['wpc_w216']['cleared_hooks'][ $blog_id ] ?? array(), true )
		&& in_array( 'wpcomments_reinit_features', $GLOBALS['wpc_w216']['cleared_hooks'][ $blog_id ] ?? array(), true ),
		"multisite deactivation clears both Cron hooks on blog {$blog_id}"
	);
}

// 4. Translation template languages/wpcomments.pot completeness & 2.0.1 header alignment.
$pot_path = $repo_root . '/languages/wpcomments.pot';
$assert( is_file( $pot_path ) && filesize( $pot_path ) > 5000, 'languages/wpcomments.pot exists and is non-trivial (>5 KB)' );
$pot_body = is_file( $pot_path ) ? (string) file_get_contents( $pot_path ) : '';
$assert(
	1 === preg_match( '/"Project-Id-Version:\s*[^"]*2\.0\.1\\\\n"/u', $pot_body ),
	'languages/wpcomments.pot Project-Id-Version aligns with 2.0.1'
);
$assert(
	false !== strpos( $pot_body, '"X-Domain: wpcomments\n"' ),
	'languages/wpcomments.pot declares X-Domain: wpcomments'
);
$msgid_count = preg_match_all( '/^msgid\s+"[^"\r\n]+"/m', $pot_body );
$assert( is_int( $msgid_count ) && $msgid_count >= 200, "languages/wpcomments.pot contains >= 200 unique non-empty msgids (got {$msgid_count})" );

if ( $failed > 0 ) {
	fwrite( STDERR, "\nFAILED: {$failed} assertion(s)\n" );
	exit( 1 );
}
echo "\nALL PASSED\n";
