<?php
/**
 * Offline unit tests for Wave-4A P0 MySQL 8.0/8.4 strict mode, SQLite schema
 * compatibility, UTC report queries, and host-surface a11y fixes.
 *
 * @package WPComments
 */

declare(strict_types=1);

define('WPINC', 'wp-includes');
define('ABSPATH', dirname(__DIR__) . '/');
define('DAY_IN_SECONDS', 86400);
define('MINUTE_IN_SECONDS', 60);
define('SQLITE_DB_DROPIN_VERSION', '2.2.0');

$GLOBALS['wpc_p0'] = [
    'options'        => [],
    'dbdelta_sql'    => [],
    'actions'        => [],
    'filters'        => [],
    'failed_events'  => [],
    'deleted_meta'   => [],
    'table_exists'   => true,
    'forbidden_sql'  => [],
];

function plugin_dir_url(string $file): string { unset($file); return 'https://example.test/wp-content/plugins/wpcomments/'; }
function plugin_dir_path(string $file): string { return dirname($file) . '/'; }
function plugin_basename(string $file): string { return 'wpcomments/' . basename($file); }
function is_multisite(): bool { return false; }
function is_plugin_active_for_network(string $plugin): bool { unset($plugin); return false; }
function add_action(string $hook, $cb, int $prio = 10, int $args = 1): bool { $GLOBALS['wpc_p0']['actions'][$hook][] = [$cb, $prio, $args]; return true; }
function add_filter(string $hook, $cb, int $prio = 10, int $args = 1): bool { $GLOBALS['wpc_p0']['filters'][$hook][] = [$cb, $prio, $args]; return true; }
function apply_filters(string $hook, $value, ...$args) { unset($hook, $args); return $value; }
function do_action(string $hook, ...$args): void
{
    if ('wpcomments_database_upgrade_failed' === $hook) {
        $GLOBALS['wpc_p0']['failed_events'][] = $args;
    }
}
function register_activation_hook(string $file, $cb): void { unset($file, $cb); }
function register_deactivation_hook(string $file, $cb): void { unset($file, $cb); }
function get_option(string $name, $default = false) { return array_key_exists($name, $GLOBALS['wpc_p0']['options']) ? $GLOBALS['wpc_p0']['options'][$name] : $default; }
function update_option(string $name, $value, $autoload = null): bool { unset($autoload); $GLOBALS['wpc_p0']['options'][$name] = $value; return true; }
function delete_metadata(string $meta_type, int $object_id, string $meta_key, $meta_value = '', bool $delete_all = false): bool
{
    $GLOBALS['wpc_p0']['deleted_meta'][] = [$meta_type, $object_id, $meta_key, $meta_value, $delete_all];
    return true;
}
function wp_cache_delete($key, $group = ''): bool { unset($key, $group); return true; }
function dbDelta($sql): array
{
    $GLOBALS['wpc_p0']['dbdelta_sql'][] = (string) $sql;
    return [];
}

class WPCommentsP0MockWpdb
{
    public $prefix = 'wp_';
    public $last_error = '';
    public $queries = [];

    public function get_charset_collate(): string
    {
        return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci';
    }

    public function esc_like(string $text): string
    {
        return addcslashes($text, '_%\\');
    }

    public function prepare(string $query, ...$args): string
    {
        $i = 0;
        return (string) preg_replace_callback('/%[sd]/', static function ($m) use ($args, &$i) {
            $v = $args[$i++] ?? '';
            return '%d' === $m[0] ? (string) ((int) $v) : "'" . addslashes((string) $v) . "'";
        }, $query);
    }

    public function get_var(string $sql)
    {
        $this->queries[] = $sql;
        if (false !== stripos($sql, 'SHOW TABLES LIKE')) {
            return $GLOBALS['wpc_p0']['table_exists'] ? 'wp_wpcomments_reports' : null;
        }
        return null;
    }

    public function get_col(string $sql, int $x = 0): array
    {
        unset($x);
        $this->queries[] = $sql;
        if (false !== stripos($sql, 'SHOW INDEX') || false !== stripos($sql, 'SHOW COLUMNS')) {
            $GLOBALS['wpc_p0']['forbidden_sql'][] = $sql;
        }
        return [];
    }

    public function query(string $sql): int
    {
        $this->queries[] = $sql;
        return 1;
    }
}

$GLOBALS['wpdb'] = new WPCommentsP0MockWpdb();

require_once dirname(__DIR__) . '/wpcomments.php';

$passed = 0;
$failed = 0;
$assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo "ok  {$label}\n";
    } else {
        $failed++;
        fwrite(STDERR, "FAIL {$label}\n");
    }
};

// 1. Under SQLITE_DB_DROPIN_VERSION, wpcomments_create_reports_table() succeeds with zero 0000-00-00 and zero SHOW INDEX/COLUMNS.
$created = \WPComments\wpcomments_create_reports_table();
$create_sql = $GLOBALS['wpc_p0']['dbdelta_sql'][0] ?? '';

$assert(true === $created, 'wpcomments_create_reports_table() returns true under SQLITE_DB_DROPIN_VERSION');
$assert(false === strpos($create_sql, '0000-00-00'), 'CREATE TABLE SQL contains zero 0000-00-00 defaults');
$assert(
    false !== strpos($create_sql, 'report_time datetime NULL DEFAULT NULL')
    && false !== strpos($create_sql, 'report_date datetime NULL DEFAULT NULL'),
    'report_time and report_date use MySQL 8.0/8.4 strict-mode safe datetime NULL DEFAULT NULL'
);
$assert(
    [] === $GLOBALS['wpc_p0']['forbidden_sql']
    && [] === $GLOBALS['wpc_p0']['failed_events'],
    'SQLite drop-in triggers zero SHOW INDEX / SHOW COLUMNS and zero wpcomments_database_upgrade_failed'
);
$assert(
    isset($GLOBALS['wpdb']->queries[0]) && false !== strpos($GLOBALS['wpdb']->queries[0], 'SHOW TABLES LIKE'),
    'Table existence verified via SHOW TABLES LIKE'
);
$assert(
    WPCOMMENTS_DB_VERSION === (string) get_option('wpcomments_db_version', ''),
    'wpcomments_db_version updated after successful SQLite schema verification'
);

// 2. When table does not exist, wpcomments_create_reports_table() returns false and fires upgrade_failed.
$GLOBALS['wpc_p0']['table_exists'] = false;
$GLOBALS['wpc_p0']['options'] = [];
$GLOBALS['wpc_p0']['failed_events'] = [];
$missing_result = \WPComments\wpcomments_create_reports_table();
$assert(
    false === $missing_result
    && 1 === count($GLOBALS['wpc_p0']['failed_events'])
    && '' === (string) get_option('wpcomments_db_version', ''),
    'Missing table returns false, fires wpcomments_database_upgrade_failed, and does not advance db version'
);

// 3. cleanup_old_reports() uses PHP UTC cutoff (zero NOW() - INTERVAL).
$GLOBALS['wpdb']->queries = [];
\WPComments\cleanup_old_reports();
$cleanup_sql = $GLOBALS['wpdb']->queries[0] ?? '';
$assert(
    1 === preg_match("/^DELETE FROM `wp_wpcomments_reports` WHERE report_date < '\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}'$/", $cleanup_sql)
    && false === stripos($cleanup_sql, 'NOW(')
    && false === stripos($cleanup_sql, 'INTERVAL'),
    'cleanup_old_reports() uses PHP UTC cutoff without NOW() - INTERVAL'
);

// 4. Static source checks: no SHOW INDEX, UTC writes, WP 6.2/7.2 headers, target="_blank" rel="noopener noreferrer".
$main_src = (string) file_get_contents(dirname(__DIR__) . '/wpcomments.php');
$report_src = (string) file_get_contents(dirname(__DIR__) . '/modules/class-comment-reporting-module.php');
$modal_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/modern-replies-modal.js');
$readme_src = (string) file_get_contents(dirname(__DIR__) . '/readme.txt');

$assert(
    false === stripos($main_src, 'SHOW INDEX'),
    'wpcomments.php contains zero SHOW INDEX queries'
);
$assert(
    false !== strpos($report_src, "current_time('mysql', true)")
    && false === stripos($report_src, 'NOW()')
    && false === stripos($main_src, 'NOW()'),
    'Report module writes UTC timestamps and neither file uses MySQL-only NOW()'
);
$assert(
    false !== strpos($main_src, 'Requires at least: 6.2')
    && false !== strpos($main_src, 'Tested up to: 7.2')
    && false !== strpos($readme_src, 'Requires at least: 6.2'),
    'wpcomments.php and readme.txt declare Requires at least: 6.2 and Tested up to: 7.2'
);

$missing_rel = 0;
if (preg_match_all('/<a\b[^>]*\btarget\s*=\s*["\']_blank["\'][^>]*>/i', $modal_js, $matches)) {
    foreach ($matches[0] as $tag) {
        if (!preg_match('/\brel\s*=\s*["\'][^"\']*noopener[^"\']*noreferrer[^"\']*["\']/i', $tag)) {
            $missing_rel++;
        }
    }
}
$assert(0 === $missing_rel, 'All target="_blank" anchors in modern-replies-modal.js include rel="noopener noreferrer"');

echo "\nWPComments P0 MySQL8/SQLite/a11y unit tests: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
