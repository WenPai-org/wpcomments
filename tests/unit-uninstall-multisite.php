<?php
/**
 * 离线单元测试：uninstall.php 单站点/多站点分支清理行为与插件头/readme 元数据对齐。
 */

declare(strict_types=1);

define( 'WP_UNINSTALL_PLUGIN', 'wpcomments/wpcomments.php' );

$GLOBALS['wpcomments_test'] = array();

function wpcomments_test_reset( bool $multisite, array $options, array $site_options, array $sites = array( 1, 2 ) ): void {
	global $wpdb;
	$GLOBALS['wpcomments_test'] = array(
		'multisite'        => $multisite,
		'current_blog'     => 1,
		'sites'            => $sites,
		'get_sites_args'   => null,
		'options'          => $options,
		'site_options'     => $site_options,
		'deleted_options'  => array(),
		'deleted_site_opt' => array(),
		'deleted_meta'     => array(),
		'cleared_hooks'    => array(),
		'queries'          => array(),
		'switched_blogs'   => array(),
		'restored_count'   => 0,
		'site_opt_reads'   => 0,
		'opt_reads'        => 0,
	);
	$wpdb = new class() {
		public string $prefix = 'wp_';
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
	return true;
}
function restore_current_blog(): bool {
	global $wpdb;
	$GLOBALS['wpcomments_test']['restored_count']++;
	$GLOBALS['wpcomments_test']['current_blog'] = 1;
	$wpdb->prefix                               = 'wp_';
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

// 1. 单站点：delete-on-uninstall = false 必须保留全部数据
wpcomments_test_reset( false, array( 1 => array( 'wpcomments_delete_data_on_uninstall' => false, 'wpcomments_disable_comments' => 1 ) ), array() );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( $t['opt_reads'] === 1 && $t['site_opt_reads'] === 0, 'single-site opt-out reads get_option only' );
$assert( empty( $t['deleted_options'] ) && empty( $t['deleted_site_opt'] ) && empty( $t['queries'] ), 'single-site opt-out preserves options and table' );

// 2. 单站点：delete-on-uninstall = true 清理全部站点选项、评论元数据、计划任务与举报表
wpcomments_test_reset( false, array( 1 => array( 'wpcomments_delete_data_on_uninstall' => true, 'wpcomments_enable_gongan_beian' => 1 ) ), array() );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( $t['site_opt_reads'] === 0 && empty( $t['deleted_site_opt'] ), 'single-site opt-in never touches site_option' );
$assert( in_array( 'wpcomments_disable_comments', $t['deleted_options'][1] ?? array(), true ), 'single-site deletes core site options' );
$assert( in_array( 'wpcomments_enable_gongan_beian', $t['deleted_options'][1] ?? array(), true ), 'single-site deletes wpcomments_enable_gongan_beian' );
$assert( count( $t['deleted_meta'][1] ?? array() ) === 5, 'single-site deletes all 5 comment meta keys' );
$assert( in_array( 'wpcomments_cleanup_reports', $t['cleared_hooks'][1] ?? array(), true ), 'single-site clears scheduled hook' );
$assert( in_array( 'DROP TABLE IF EXISTS `wp_wpcomments_reports`', $t['queries'], true ), 'single-site drops wp_wpcomments_reports' );

// 3. 多站点：get_site_option = false 时（即便子站 option 为 true）仍保留全部数据
wpcomments_test_reset( true, array( 1 => array( 'wpcomments_delete_data_on_uninstall' => true ) ), array( 'wpcomments_delete_data_on_uninstall' => false ), array( 1, 2 ) );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( $t['site_opt_reads'] === 1 && $t['opt_reads'] === 0, 'multisite opt-out checks get_site_option only' );
$assert( empty( $t['deleted_site_opt'] ) && empty( $t['deleted_options'] ) && empty( $t['queries'] ), 'multisite opt-out preserves network and per-site data' );

// 4. 多站点：get_site_option = true 时删除网络选项并遍历全部站点清理
wpcomments_test_reset( true, array( 1 => array(), 2 => array() ), array( 'wpcomments_delete_data_on_uninstall' => true ), array( 1, 2 ) );
require $uninstall_file;
$t = $GLOBALS['wpcomments_test'];
$assert( in_array( 'wpcomments_network_enabled', $t['deleted_site_opt'], true ), 'multisite deletes network site_options' );
$assert( ( $t['get_sites_args']['number'] ?? null ) === 0, 'multisite get_sites passes number=0 for all sites' );
$assert( $t['switched_blogs'] === array( 1, 2 ) && $t['restored_count'] === 2, 'multisite switches and restores every blog' );
$assert( in_array( 'DROP TABLE IF EXISTS `wp_wpcomments_reports`', $t['queries'], true ) && in_array( 'DROP TABLE IF EXISTS `wp_2_wpcomments_reports`', $t['queries'], true ), 'multisite drops reports table for every blog' );

// 5. 元数据对齐与不变量校验
$plugin_hdr = (string) file_get_contents( $repo_root . '/wpcomments.php' );
$readme_txt = (string) file_get_contents( $repo_root . '/readme.txt' );
$assert( strpos( $plugin_hdr, 'Tested up to: 7.2' ) !== false && strpos( $readme_txt, 'Tested up to: 7.2' ) !== false, 'Tested up to: 7.2 aligned in wpcomments.php and readme.txt' );
$assert( strpos( $plugin_hdr, 'Requires PHP: 7.4' ) !== false && strpos( $readme_txt, 'Requires PHP: 7.4' ) !== false, 'Requires PHP: 7.4 aligned in wpcomments.php and readme.txt' );
$assert( strpos( $plugin_hdr, 'Plugin Name:  WenPai Comments' ) !== false && strpos( $plugin_hdr, 'Update URI:   https://updates.wenpai.net' ) !== false, 'preserves Plugin Name and Update URI invariants' );

if ( $failed > 0 ) {
	fwrite( STDERR, "\nFAILED: {$failed} assertion(s)\n" );
	exit( 1 );
}
echo "\nALL PASSED\n";
