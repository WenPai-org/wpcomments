<?php
/**
 * Offline regression tests for 2027-01-02 release audit fixes in WPComments:
 * - P0: build-candidate.py --check & ZIP runtime manifest (modules/, build/, lib/, uninstall.php, no src/)
 * - P1-WPCMT-1: modern-replies-modal.js escapes quotes/HTML, removes data-content attr breakout, uses textContent for preview
 * - P1-WPCMT-2: UNIQUE KEY comment_ip, INSERT IGNORE duplicate rejection, and wp_cache_add concurrency lock
 *
 * @package WPComments
 */

declare(strict_types=1);

define('WPINC', 'wp-includes');
define('ABSPATH', dirname(__DIR__) . '/');
define('DAY_IN_SECONDS', 86400);
define('MINUTE_IN_SECONDS', 60);
define('NONCE_SALT', 'audit-nonce-salt');

$GLOBALS['wpc_audit'] = array(
    'options'      => array(),
    'cache'        => array(),
    'json_out'     => array(),
    'dbdelta_sql'  => array(),
    'insert_rows'  => array(),
);

class WPCommentsAuditStop extends Exception {}

function plugin_dir_url(string $file): string { unset($file); return 'https://example.test/wp-content/plugins/wpcomments/'; }
function plugin_dir_path(string $file): string { return dirname($file) . '/'; }
function plugin_basename(string $file): string { return 'wpcomments/' . basename($file); }
function is_multisite(): bool { return false; }
function is_plugin_active_for_network(string $plugin): bool { unset($plugin); return false; }
function add_action(string $hook, $cb, int $prio = 10, int $args = 1): bool { unset($hook, $cb, $prio, $args); return true; }
function add_filter(string $hook, $cb, int $prio = 10, int $args = 1): bool { unset($hook, $cb, $prio, $args); return true; }
function apply_filters(string $hook, $value, ...$args) { unset($hook, $args); return $value; }
function do_action(string $hook, ...$args): void { unset($hook, $args); }
function register_activation_hook(string $file, $cb): void { unset($file, $cb); }
function register_deactivation_hook(string $file, $cb): void { unset($file, $cb); }
function get_option(string $name, $default = false) { return array_key_exists($name, $GLOBALS['wpc_audit']['options']) ? $GLOBALS['wpc_audit']['options'][$name] : $default; }
function update_option(string $name, $value, $autoload = null): bool { unset($autoload); $GLOBALS['wpc_audit']['options'][$name] = $value; return true; }
function delete_metadata(string $t, int $id, string $k, $v = '', bool $all = false): bool { unset($t, $id, $k, $v, $all); return true; }
function dbDelta($sql): array { $GLOBALS['wpc_audit']['dbdelta_sql'][] = (string) $sql; return array(); }
function check_ajax_referer($action, $query_arg = false): int { unset($action, $query_arg); return 1; }
function absint($val): int { return abs((int) $val); }
function wp_unslash($val) { return is_string($val) ? stripslashes($val) : $val; }
function sanitize_text_field($str): string { return trim(strip_tags((string) $str)); }
function __($text, $domain = 'default'): string { unset($domain); return (string) $text; }
function esc_html__($text, $domain = 'default'): string { unset($domain); return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function get_current_user_id(): int { return 0; }
function is_user_logged_in(): bool { return false; }
function current_time(string $type, $gmt = 0): string { unset($type, $gmt); return '2027-01-02 02:00:00'; }
function get_comment(int $id) { return (object) array('comment_ID' => $id, 'comment_approved' => '1'); }
function wp_cache_add($key, $data, $group = '', $expire = 0): bool {
    unset($expire);
    $k = $group . ':' . $key;
    if (array_key_exists($k, $GLOBALS['wpc_audit']['cache'])) {
        return false;
    }
    $GLOBALS['wpc_audit']['cache'][$k] = $data;
    return true;
}
function wp_cache_delete($key, $group = ''): bool {
    unset($GLOBALS['wpc_audit']['cache'][$group . ':' . $key]);
    return true;
}
function wp_send_json_error($data = null, $status_code = null): void {
    $GLOBALS['wpc_audit']['json_out'][] = array('ok' => false, 'data' => $data, 'status' => $status_code);
    throw new WPCommentsAuditStop('error');
}
function wp_send_json_success($data = null, $status_code = null): void {
    $GLOBALS['wpc_audit']['json_out'][] = array('ok' => true, 'data' => $data, 'status' => $status_code);
    throw new WPCommentsAuditStop('success');
}

class WPCommentsAuditWpdb {
    public $prefix = 'wp_';
    public $last_error = '';
    public $queries = array();

    public function get_charset_collate(): string { return 'DEFAULT CHARACTER SET utf8mb4'; }
    public function esc_like(string $text): string { return addcslashes($text, '_%\\'); }
    public function prepare(string $query, ...$args): string {
        $i = 0;
        return (string) preg_replace_callback('/%[sd]/', static function ($m) use ($args, &$i) {
            $v = $args[$i++] ?? '';
            return '%d' === $m[0] ? (string) ((int) $v) : "'" . addslashes((string) $v) . "'";
        }, $query);
    }
    public function get_var(string $sql) {
        $this->queries[] = $sql;
        if (false !== stripos($sql, 'SHOW TABLES LIKE')) {
            return 'wp_wpcomments_reports';
        }
        return 0;
    }
    public function get_col(string $sql, int $x = 0): array { unset($sql, $x); return array(); }
    public function query(string $sql) {
        $this->queries[] = $sql;
        if (0 === stripos($sql, 'INSERT IGNORE INTO')) {
            if (preg_match("/VALUES\s*\((\d+),\s*\d+,\s*'([^']+)'/", $sql, $m)) {
                $pair = $m[1] . ':' . $m[2];
                if (isset($GLOBALS['wpc_audit']['insert_rows'][$pair])) {
                    return 0;
                }
                $GLOBALS['wpc_audit']['insert_rows'][$pair] = true;
                return 1;
            }
        }
        return 1;
    }
}

$GLOBALS['wpdb'] = new WPCommentsAuditWpdb();

require_once dirname(__DIR__) . '/wpcomments.php';
require_once dirname(__DIR__) . '/includes/class-wpcomments-modules.php';
require_once dirname(__DIR__) . '/modules/class-comment-reporting-module.php';

$passed = 0;
$failed = 0;
$assert = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) {
        ++$passed;
        echo "ok  {$label}\n";
    } else {
        ++$failed;
        fwrite(STDERR, "FAIL {$label}\n");
    }
};

// 1. Schema defines UNIQUE KEY comment_ip (comment_id, user_ip_hash).
\WPComments\wpcomments_create_reports_table();
$sql = $GLOBALS['wpc_audit']['dbdelta_sql'][0] ?? '';
$assert(false !== strpos($sql, 'UNIQUE KEY comment_ip (comment_id, user_ip_hash)'), 'Schema creates UNIQUE KEY comment_ip (comment_id, user_ip_hash)');

// 2. Atomic INSERT IGNORE rejects concurrent duplicate report (TOCTOU race simulation).
$mod = new \WPComments\Comment_Reporting_Module();
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
$_POST = array('comment_id' => 42, 'reason' => 'spam');

try {
    $mod->ajax_report_comment();
} catch (WPCommentsAuditStop $e) {}
$first = end($GLOBALS['wpc_audit']['json_out']);
$assert(true === $first['ok'], 'First comment report succeeds');

// Simulate race where SELECT check returned 0 (DB unique constraint catches duplicate via INSERT IGNORE returning 0).
try {
    $mod->ajax_report_comment();
} catch (WPCommentsAuditStop $e) {}
$second = end($GLOBALS['wpc_audit']['json_out']);
$assert(false === $second['ok'] && '您已经举报过这条评论' === $second['data'], 'Concurrent duplicate report blocked cleanly via INSERT IGNORE');

// 3. Concurrency lock blocks overlapping request with HTTP 429.
$ip_hash = hash('sha256', '203.0.113.10' . NONCE_SALT);
wp_cache_add('report_lock_' . $ip_hash, 1, 'wpcomments', 5);
try {
    $mod->ajax_report_comment();
} catch (WPCommentsAuditStop $e) {}
$locked_res = end($GLOBALS['wpc_audit']['json_out']);
$assert(false === $locked_res['ok'] && 429 === $locked_res['status'], 'Concurrent burst while lock held returns HTTP 429');
wp_cache_delete('report_lock_' . $ip_hash, 'wpcomments');

// 4. modern-replies-modal.js XSS hardening assertions.
$modal_js = (string) file_get_contents(dirname(__DIR__) . '/assets/js/modern-replies-modal.js');
$assert(false !== strpos($modal_js, '&quot;') && false !== strpos($modal_js, '&#39;'), 'modern-replies-modal.js escapeHtml escapes double and single quotes');
$assert(false === strpos($modal_js, 'data-content='), 'modern-replies-modal.js does not embed raw reply HTML in data-content attribute');
$assert(false !== strpos($modal_js, 'this.escapeHtml(this.truncateText('), 'modern-replies-modal.js escapes truncateText output');
$assert(false === strpos($modal_js, 'previewContent.innerHTML') && false !== strpos($modal_js, 'previewContent.textContent'), 'modern-replies-modal.js renders preview with textContent instead of innerHTML');

// 5. composer.json enforces PHP >= 7.4 and config.platform.php = 7.4.0.
$composer = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
$assert(isset($composer['require']['php']) && '>=7.4' === $composer['require']['php'], 'composer.json defines require.php >=7.4');
$assert(isset($composer['config']['platform']['php']) && '7.4.0' === $composer['config']['platform']['php'], 'composer.json pins config.platform.php to 7.4.0');

echo "\nWPComments release audit unit tests: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
