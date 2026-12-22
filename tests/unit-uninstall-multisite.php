<?php
/**
 * 离线单元测试：uninstall.php 单站点/多站点无条件 Cron + 瞬态清理、可选数据删除与插件头/readme/.pot 元数据对齐。
 */

declare(strict_types=1);

define( 'WP_UNINSTALL_PLUGIN', 'wpcomments/wpcomments.php' );

$GLOBALS['wpcomments_test'] = array();

function wpcomments_test_reset( bool $multisite, array $options, array $site_options, array $sites = array( 1, 2 ) ): void {
	global $wpdb;
	$GLOBALS['wpcomments_test'] = array(
		'multisite'              => $multisite,
		'current_blog'           => 1,
		'sites'                  => $sites,
		'get_sites_args'         => null,
		'options'                => $options,
		'site_options'           => $site_options,
		'deleted_options'        => array(),
		'deleted_site_opt'       => array(),
		'deleted_meta'           => array(),
		'cleared_hooks'          => array(),
		'unscheduled_hooks'      => array(),
		'deleted_transients'     => array(),
		'deleted_site_transients' => array(),
		'queries'                => array(),
		'switched_blogs'         => array(),
		'restored_count'         => 0,
		'site_opt_reads'         => 0,
		'opt_reads'              => 0,
	);
	$wpdb = new class() {
		public string $prefix   = 'wp_';
		public string $options  = 'wp_options';
		public string $sitemeta = 'wp_sitemeta';

		public function esc_like( string $text ): string {
			return addcslashes( $text, '_%\\' );
		}

		public function prepare( string $query, ...$args ): string {
			$out = $query;
			foreach ( $args as $arg ) {
				$pos = strpos( $out, '%s' );
				if ( false !== $pos ) {
					$out = substr_replace( $out, "'" . addslashes( (string) $arg ) . "'", $pos, 2 );
				}
			}
			return $out;
		}

		public function get_col( string $sql ): array {
			$unescaped = str_replace( '\\', '', $sql );
			if ( false !== strpos( $unescaped, 'wp_sitemeta' ) ) {
				return array( '_site_transient_wpcomments_net_cache' );
			}
			if ( false !== strpos( $unescaped, '_site_transient_' ) ) {
				return array( '_site_transient_wpcomments_single_notice' );
			}
			return array( '_transient_wpcomments_rate_bucket' );
		}

		public function query( string $sql ): bool {
			$GLOBALS['wpcomments_test']['queries'][] = $sql;
			return true;
		}
	};
}

function is_multisite(): bool {
	return (bool) $GLOBALS['wpcomments_test']['multisite'];
}
function get_option( string $key, $default = false ) {
	$GLOBALS['wpcomments_test']['opt_reads']++;
	$blog = $GLOBALS['wpcomments_test']['current_blog'];
	return $GLOBALS['wpcomments_test']['options'][ $blog ][ $key ] ?? $default;
}
function delete_option( string $key ): bool {
	$blog = $GLOBALS['wpcomments_test']['current_blog'];
	$GLOBALS['wpcomments_test']['deleted_options'][ $blog ][] = $key;
	unset( $GLOBALS['wpcomments_test']['options'][ $blog ][ $key ] );
	return true;
}
function get_site_option( string $key, $default = false ) {
	$GLOBALS['wpcomments_test']['site_opt_reads']++;
	return $GLOBALS['wpcomments_test']['site_options'][ $key ] ?? $default;
}
function delete_site_option( string $key ): bool {
	$GLOBALS['wpcomments_test']['deleted_site_opt'][] = $key;
	unset( $GLOBALS['wpcomments_test']['site_options'][ $key ] );
	return true;
}
function get_sites( array $args = array() ): array {
	$GLOBALS['wpcomments_test']['get_sites_args'] = $args;
	return $GLOBALS['wpcomments_test']['sites'];
}
function switch_to_blog( int $blog_id ): bool {
	global $wpdb;
	$GLOBALS['wpcomments_test']['current_blog']     = $blog_id;
	$GLOBALS['wpcomments_test']['switched_blogs'][] = $blog_id;
	$wpdb->prefix                                   = $blog_id === 1 ? 'wp_' : "wp_{$blog_id}_";
	$wpdb->options                                  = $wpdb->prefix . 'options';
	return true;
}
function restore_current_blog(): bool {
	global $wpdb;
	$GLOBALS['wpcomments_test']['restored_count']++;
	$GLOBALS['wpcomments_test']['current_blog'] = 1;
	$wpdb->prefix                               = 'wp_';
	$wpdb->options                              = 'wp_options';
	return true;
}
function delete_metadata( string $type, int $id, string $key, string $value = '', bool $delete_all = false ): bool {
	$blog = $GLOBALS['wpcomments_test']['current_blog'];
	$GLOBALS['wpcomments_test']['deleted_meta'][ $blog ][] = array( $type, $id, $key, $delete_all );
	return true;
}
function wp_clear_scheduled_hook( string $hook ): int {
	$blog = $GLOBALS['wpcomments_test']['current_blog'];
	$GLOBALS['wpcomments_test']['cleared_hooks'][ $blog ][] = $hook;
	return 1;
}
function wp_unschedule_hook( string $hook ): int {
	$blog = $GLOBALS['wpcomments_test']['current_blog'];
	$GLOBALS['wpcomments_test']['unscheduled_hooks'][ $blog ][] = $hook;
	return 1;
}
function delete_transient( string $transient ): bool {
	$blog = $GLOBALS['wpcomments_test']['current_blog'];
	$GLOBALS['wpcomments_test']['deleted_transients'][ $blog ][] = $transient;
	return true;
}
function get_site_transient( string $transient ) {
	if ( 0 === strpos( $transient, 'wenpai_upd_int_lat_' ) ) {
		return array( 'package' => 'https://updates.wenpai.net/releases/wpcomments-2.0.1.zip' );
	}
	return false;
}
function delete_site_transient( string $transient ): bool {
	$GLOBALS['wpcomments_test']['deleted_site_transients'][] = $transient;
	return true;
}

$repo_root      = dirname( __DIR__ );
$uninstall_file = $repo_root . '/uninstall.php';
$failed         = 0;
$assert         = static function ( bool $cond, string $label ) use ( &$failed ): void {
	if ( $cond ) {
		echo "ok  {$label}\n";
	} else {
		$failed++;
		fwrite( STDERR, "FAIL {$label}\n" );
	}
};

$has_drop_query = static function ( array $queries ): bool {
	foreach ( $queries as $q ) {
		if ( false !== strpos( $q, 'DROP TABLE' ) ) {
			return true;
		}
	}
	return false;
};

// 1. 单站点：delete-on-uninstall = false 无条件清 Cron 与瞬态，保留用户配置与举报表
wpcomments_test_reset( false, array( 1 => array( 'wpcomments_delete_data_on_uninstall' => false, 'wpcomments_disable_comments' => 1 ) ), array() );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( $t['opt_reads'] === 1 && $t['site_opt_reads'] === 0, 'single-site opt-out reads get_option only' );
$assert(
	in_array( 'wpcomments_cleanup_reports', $t['cleared_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_reinit_features', $t['cleared_hooks'][1] ?? array(), true ),
	'single-site opt-out unconditionally clears both Cron hooks'
);
$assert(
	in_array( 'wpcomments_rate_bucket', $t['deleted_transients'][1] ?? array(), true )
	&& in_array( 'wpcomments_single_notice', $t['deleted_site_transients'], true ),
	'single-site opt-out unconditionally deletes wpcomments_* transients'
);
$assert(
	empty( $t['deleted_options'] ) && empty( $t['deleted_site_opt'] ) && empty( $t['deleted_meta'] ) && ! $has_drop_query( $t['queries'] ),
	'single-site opt-out preserves options, comment meta, and reports table'
);

// 2. 单站点：delete-on-uninstall = true 清理全部站点选项、评论元数据、计划任务、瞬态与举报表
wpcomments_test_reset( false, array( 1 => array( 'wpcomments_delete_data_on_uninstall' => true, 'wpcomments_enable_gongan_beian' => 1 ) ), array() );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( $t['site_opt_reads'] === 0 && empty( $t['deleted_site_opt'] ), 'single-site opt-in never touches site_option' );
$assert( in_array( 'wpcomments_disable_comments', $t['deleted_options'][1] ?? array(), true ), 'single-site deletes core site options' );
$assert( in_array( 'wpcomments_enable_gongan_beian', $t['deleted_options'][1] ?? array(), true ), 'single-site deletes wpcomments_enable_gongan_beian' );
$assert( count( $t['deleted_meta'][1] ?? array() ) === 5, 'single-site deletes all 5 comment meta keys' );
$assert(
	in_array( 'wpcomments_cleanup_reports', $t['cleared_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_reinit_features', $t['cleared_hooks'][1] ?? array(), true ),
	'single-site opt-in clears both scheduled Cron hooks'
);
$assert( in_array( 'DROP TABLE IF EXISTS `wp_wpcomments_reports`', $t['queries'], true ), 'single-site drops wp_wpcomments_reports' );

// 3. 多站点：get_site_option = false 时无条件遍历子站清 Cron 与瞬态，保留全部用户数据
wpcomments_test_reset( true, array( 1 => array( 'wpcomments_delete_data_on_uninstall' => true ) ), array( 'wpcomments_delete_data_on_uninstall' => false ), array( 1, 2 ) );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( $t['site_opt_reads'] === 1 && $t['opt_reads'] === 0, 'multisite opt-out checks get_site_option only' );
$assert(
	in_array( 'wpcomments_cleanup_reports', $t['cleared_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_reinit_features', $t['cleared_hooks'][1] ?? array(), true )
	&& in_array( 'wpcomments_cleanup_reports', $t['cleared_hooks'][2] ?? array(), true )
	&& in_array( 'wpcomments_reinit_features', $t['cleared_hooks'][2] ?? array(), true ),
	'multisite opt-out unconditionally clears both Cron hooks on every blog'
);
$assert(
	in_array( 'wpcomments_net_cache', $t['deleted_site_transients'], true )
	&& in_array( 'wpcomments_rate_bucket', $t['deleted_transients'][1] ?? array(), true )
	&& in_array( 'wpcomments_rate_bucket', $t['deleted_transients'][2] ?? array(), true ),
	'multisite opt-out unconditionally deletes network and per-blog wpcomments_* transients'
);
$assert(
	empty( $t['deleted_site_opt'] ) && empty( $t['deleted_options'] ) && empty( $t['deleted_meta'] ) && ! $has_drop_query( $t['queries'] ),
	'multisite opt-out preserves network and per-site data and reports tables'
);

// 4. 多站点：get_site_option = true 时删除网络选项并遍历全部站点清理
wpcomments_test_reset( true, array( 1 => array(), 2 => array() ), array( 'wpcomments_delete_data_on_uninstall' => true ), array( 1, 2 ) );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( in_array( 'wpcomments_network_enabled', $t['deleted_site_opt'], true ), 'multisite deletes network site_options' );
$assert( ( $t['get_sites_args']['number'] ?? null ) === 0, 'multisite get_sites passes number=0 for all sites' );
$assert( count( $t['switched_blogs'] ) === 4 && $t['restored_count'] === 4, 'multisite switches and restores every blog cleanly' );
$assert( in_array( 'DROP TABLE IF EXISTS `wp_wpcomments_reports`', $t['queries'], true ) && in_array( 'DROP TABLE IF EXISTS `wp_2_wpcomments_reports`', $t['queries'], true ), 'multisite drops reports table for every blog' );

// 5. 元数据对齐与不变量校验（2.0.1 + Domain Path + .pot）
$plugin_hdr  = (string) file_get_contents( $repo_root . '/wpcomments.php' );
$readme_txt  = (string) file_get_contents( $repo_root . '/readme.txt' );
$updater_php = (string) file_get_contents( $repo_root . '/includes/class-wpcomments-updater.php' );
$assert(
	1 === preg_match( '/^\s*\*\s*Version:\s*2\.0\.1\s*$/m', $plugin_hdr )
	&& false !== strpos( $plugin_hdr, 'define("WPCOMMENTS_VERSION", "2.0.1");' )
	&& 1 === preg_match( '/^Stable tag:\s*2\.0\.1\s*$/m', $readme_txt )
	&& false !== strpos( $updater_php, "const VERSION         = '2.0.1';" ),
	'version 2.0.1 aligned across header, WPCOMMENTS_VERSION, readme Stable tag, and WPComments_Updater'
);
$assert(
	1 === preg_match( '/^\s*\*\s*Domain Path:\s*\/languages\s*$/m', $plugin_hdr )
	&& 1 === preg_match( '/^\s*\*\s*Text Domain:\s*wpcomments\s*$/m', $plugin_hdr ),
	'Text Domain and Domain Path: /languages headers present in wpcomments.php'
);
$assert( strpos( $plugin_hdr, 'Tested up to: 7.2' ) !== false && strpos( $readme_txt, 'Tested up to: 7.2' ) !== false, 'Tested up to: 7.2 aligned in wpcomments.php and readme.txt' );
$assert( strpos( $plugin_hdr, 'Requires PHP: 7.4' ) !== false && strpos( $readme_txt, 'Requires PHP: 7.4' ) !== false, 'Requires PHP: 7.4 aligned in wpcomments.php and readme.txt' );
$assert( strpos( $plugin_hdr, 'Plugin Name:  文派评论' ) !== false && strpos( $plugin_hdr, 'Update URI:   https://updates.wenpai.net' ) !== false, 'preserves Plugin Name and Update URI invariants' );

if ( $failed > 0 ) {
	fwrite( STDERR, "\nFAILED: {$failed} assertion(s)\n" );
	exit( 1 );
}
echo "\nALL PASSED\n";
