<?php
/**
 * Offline unit tests for Wave S3-B Golden Template (v0.16.2 + core v0.2.0) on WPComments:
 * - SuiteRegistrar M1 registration & D-54 UsageBeacon opt-in (strictly default OFF, zero PII)
 * - Multisite M1 (MultisiteOptionStore, scope banner, provenance badges, inline lock toggles, tamper-proof lock, hide-subsite-menu, wp_delete_site cleanup)
 * - Standard Demo-Data Fixture Pack (DEMO-STD-2026-21: prod guard, idempotent seed/reset, zero residue)
 * - Declarative .tushuo/wpcomments.json & <= 500L / <= 320L file budgets
 */

declare(strict_types=1);

define('ABSPATH', dirname(__DIR__) . '/');
define('WPINC', 'wp-includes');
define('WENPAI_CORE_UNIT_TEST', true);
define('WPCOMMENTS_VERSION', '2.0.1');
define('WPCOMMENTS_DB_VERSION', '3');
define('WPCOMMENTS_PLUGIN_FILE', dirname(__DIR__) . '/wpcomments.php');
define('WPCOMMENTS_URL', 'https://example.invalid/wp-content/plugins/wpcomments/');
define('WPCOMMENTS_PATH', dirname(__DIR__) . '/');
define('WPCOMMENTS_IS_NETWORK', false);

if (!class_exists('WP_Error', false)) {
    class WP_Error {
        private string $code;
        private string $message;
        private $data;
        public function __construct($code = '', $message = '', $data = '') {
            $this->code    = (string) $code;
            $this->message = (string) $message;
            $this->data    = $data;
        }
        public function get_error_code(): string { return $this->code; }
        public function get_error_message(): string { return $this->message; }
        public function get_error_data() { return $this->data; }
    }
}

$GLOBALS['wpc_gs'] = [
    'blog_options'  => [1 => [], 2 => []],
    'site_options'  => [],
    'filters'       => [],
    'actions'       => [],
    'crons'         => [],
    'options_pages' => [],
    'submenus'      => [],
    'is_multisite'  => false,
    'is_network'    => false,
    'current_blog'  => 1,
    'blog_stack'    => [],
    'env_type'      => 'local',
    'caps'          => ['manage_options' => true, 'manage_network_options' => true],
    'sites'         => [
        1 => (object) ['blog_id' => 1, 'domain' => 'main.invalid', 'path' => '/'],
        2 => (object) ['blog_id' => 2, 'domain' => 'sub.invalid', 'path' => '/'],
    ],
];

function is_wp_error($thing): bool { return $thing instanceof WP_Error; }
function wp_get_environment_type(): string { return (string) $GLOBALS['wpc_gs']['env_type']; }
function is_multisite(): bool { return (bool) $GLOBALS['wpc_gs']['is_multisite']; }
function is_network_admin(): bool { return (bool) $GLOBALS['wpc_gs']['is_network']; }
function get_current_blog_id(): int { return (int) $GLOBALS['wpc_gs']['current_blog']; }
function get_site($blog_id) { return $GLOBALS['wpc_gs']['sites'][(int) $blog_id] ?? null; }
function get_sites($args = []): array { unset($args); return array_values($GLOBALS['wpc_gs']['sites']); }
function switch_to_blog($blog_id): bool {
    $GLOBALS['wpc_gs']['blog_stack'][] = $GLOBALS['wpc_gs']['current_blog'];
    $GLOBALS['wpc_gs']['current_blog'] = (int) $blog_id;
    if (!isset($GLOBALS['wpc_gs']['blog_options'][(int) $blog_id])) {
        $GLOBALS['wpc_gs']['blog_options'][(int) $blog_id] = [];
    }
    return true;
}
function restore_current_blog(): bool {
    $prev = array_pop($GLOBALS['wpc_gs']['blog_stack']);
    if (null !== $prev) {
        $GLOBALS['wpc_gs']['current_blog'] = (int) $prev;
    }
    return true;
}
function get_option($name, $default = false) {
    $bid = get_current_blog_id();
    return array_key_exists($name, $GLOBALS['wpc_gs']['blog_options'][$bid])
        ? $GLOBALS['wpc_gs']['blog_options'][$bid][$name]
        : $default;
}
function update_option($name, $value, $autoload = null): bool {
    unset($autoload);
    $bid = get_current_blog_id();
    $old = $GLOBALS['wpc_gs']['blog_options'][$bid][$name] ?? false;
    $filtered = apply_filters('pre_update_option_' . $name, $value, $old, $name);
    $GLOBALS['wpc_gs']['blog_options'][$bid][$name] = $filtered;
    return true;
}
function delete_option($name): bool {
    $bid = get_current_blog_id();
    unset($GLOBALS['wpc_gs']['blog_options'][$bid][$name]);
    return true;
}
function delete_blog_option($blog_id, $name): bool {
    unset($GLOBALS['wpc_gs']['blog_options'][(int) $blog_id][$name]);
    return true;
}
function get_site_option($name, $default = false) {
    return array_key_exists($name, $GLOBALS['wpc_gs']['site_options'])
        ? $GLOBALS['wpc_gs']['site_options'][$name]
        : $default;
}
function update_site_option($name, $value): bool {
    $GLOBALS['wpc_gs']['site_options'][$name] = $value;
    return true;
}
function delete_site_option($name): bool {
    unset($GLOBALS['wpc_gs']['site_options'][$name]);
    return true;
}
function current_user_can($cap): bool { return !empty($GLOBALS['wpc_gs']['caps'][$cap]); }
function is_super_admin(): bool { return !empty($GLOBALS['wpc_gs']['caps']['manage_network_options']); }
function add_filter($tag, $cb, $priority = 10, $accepted_args = 1): bool {
    $GLOBALS['wpc_gs']['filters'][$tag][$priority][] = [$cb, $accepted_args];
    return true;
}
function remove_filter($tag, $cb, $priority = 10): bool {
    if (empty($GLOBALS['wpc_gs']['filters'][$tag][$priority])) return false;
    foreach ($GLOBALS['wpc_gs']['filters'][$tag][$priority] as $i => $item) {
        if ($item[0] === $cb) unset($GLOBALS['wpc_gs']['filters'][$tag][$priority][$i]);
    }
    return true;
}
function apply_filters($tag, $value, ...$args) {
    if (empty($GLOBALS['wpc_gs']['filters'][$tag])) return $value;
    $buckets = $GLOBALS['wpc_gs']['filters'][$tag];
    ksort($buckets);
    foreach ($buckets as $callbacks) {
        foreach ($callbacks as $item) {
            $call_args = array_merge([$value], $args);
            $value = call_user_func_array($item[0], array_slice($call_args, 0, max(1, (int) $item[1])));
        }
    }
    return $value;
}
function add_action($tag, $cb, $priority = 10, $accepted_args = 1): bool {
    $GLOBALS['wpc_gs']['actions'][$tag][$priority][] = [$cb, $accepted_args];
    return add_filter($tag, $cb, $priority, $accepted_args);
}
function do_action($tag, ...$args): void {
    if (empty($GLOBALS['wpc_gs']['actions'][$tag])) return;
    $buckets = $GLOBALS['wpc_gs']['actions'][$tag];
    ksort($buckets);
    foreach ($buckets as $callbacks) {
        foreach ($callbacks as $item) {
            call_user_func_array($item[0], array_slice($args, 0, max(0, (int) $item[1])));
        }
    }
}
function wp_next_scheduled($hook) { return $GLOBALS['wpc_gs']['crons'][$hook] ?? false; }
function wp_schedule_event($ts, $recurrence, $hook): bool { $GLOBALS['wpc_gs']['crons'][$hook] = compact('ts', 'recurrence'); return true; }
function wp_clear_scheduled_hook($hook): int { unset($GLOBALS['wpc_gs']['crons'][$hook]); return 1; }
function home_url($path = ''): string { return 'https://wpcomments-cn-site.invalid/' . ltrim((string) $path, '/'); }
function wp_salt($scheme = 'auth'): string { return 'wpcomments-unit-salt-' . $scheme; }
function get_locale(): string { return 'zh_CN'; }
function get_bloginfo($show = ''): string { return 'version' === $show ? '7.2' : '示例评论站点'; }
function wp_count_comments(): stdClass { return (object) ['moderated' => 2, 'total_comments' => 36]; }
function get_blog_count(): int { return 2; }
function __($text, $domain = null): string { unset($domain); return (string) $text; }
function esc_html__($text, $domain = null): string { unset($domain); return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr__($text, $domain = null): string { unset($domain); return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_html($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_attr($text): string { return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url): string { return (string) $url; }
function esc_url_raw($url): string { return trim((string) $url); }
function esc_html_e($text, $domain = null): void { echo esc_html__($text, $domain); }
function sanitize_key($v): string { return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $v)); }
function sanitize_text_field($v): string { return trim(strip_tags((string) $v)); }
function sanitize_email($v): string { return filter_var(trim((string) $v), FILTER_VALIDATE_EMAIL) ? trim((string) $v) : ''; }
function sanitize_html_class($v): string { return (string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $v); }
function absint($v): int { return abs((int) $v); }
function wp_parse_url($url, $component = -1) { return parse_url((string) $url, $component); }
function wp_unslash($v) { return $v; }
function wp_strip_all_tags($v): string { return strip_tags((string) $v); }
function checked($c, $cur = true, $echo = true): string { $r = (string) $c === (string) $cur ? ' checked="checked"' : ''; if ($echo) echo $r; return $r; }
function selected($s, $cur = true, $echo = true): string { $r = (string) $s === (string) $cur ? ' selected="selected"' : ''; if ($echo) echo $r; return $r; }
function disabled($d, $cur = true, $echo = true): string { $r = (string) $d === (string) $cur ? ' disabled="disabled"' : ''; if ($echo) echo $r; return $r; }
function admin_url($p = ''): string { return 'https://site.invalid/wp-admin/' . ltrim((string) $p, '/'); }
function network_admin_url($p = ''): string { return 'https://site.invalid/wp-admin/network/' . ltrim((string) $p, '/'); }
function plugins_url($p = '', $plugin = ''): string { unset($plugin); return 'https://site.invalid/wp-content/plugins/wpcomments/' . ltrim((string) $p, '/'); }
function plugin_basename($f): string { unset($f); return 'wpcomments/wpcomments.php'; }
function add_query_arg($args, $url = ''): string { $sep = false === strpos((string) $url, '?') ? '?' : '&'; return $url . $sep . http_build_query((array) $args); }
function add_options_page($t, $l, $c, $s, $cb): string { $GLOBALS['wpc_gs']['options_pages'][$s] = compact('t', 'l', 'c', 's', 'cb'); return 'settings_page_' . $s; }
function add_submenu_page($p, $t, $l, $c, $s, $cb): string { $GLOBALS['wpc_gs']['submenus'][$s] = compact('p', 't', 'l', 'c', 's', 'cb'); return $p . '_page_' . $s; }
function register_setting($group, $name, $args = []): void { unset($group, $name, $args); }
function settings_fields($group): void { echo '<input type="hidden" name="option_page" value="' . esc_attr($group) . '">'; }
function wp_referer_field($display = true): string { $h = '<input type="hidden" name="_wp_http_referer" value="/wp-admin/">'; if ($display) echo $h; return $h; }
function wp_create_nonce($action = -1): string { return 'nonce-' . sanitize_key((string) $action); }
function wp_nonce_field($action = -1, $name = '_wpnonce', $referer = true, $display = true): string {
    unset($referer);
    $o = '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr(wp_create_nonce($action)) . '">';
    if ($display) echo $o;
    return $o;
}
function get_settings_errors($s = ''): array { unset($s); return []; }
function wp_json_encode($data) { return json_encode($data); }
function wp_parse_args($args, $defaults = []): array { return is_array($args) ? array_merge($defaults, $args) : $defaults; }
function wp_kses($string, $allowed = []): string { unset($allowed); return (string) $string; }
function wp_kses_post($string): string { return (string) $string; }
function wp_kses_allowed_html($ctx = ''): array { unset($ctx); return []; }

require_once WPCOMMENTS_PATH . 'lib/wenpai-admin-ui/php/load.php';
require_once WPCOMMENTS_PATH . 'lib/wenpai-admin-ui/core/load.php';
do_action('plugins_loaded');

require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-multisite-store.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-multisite-ui.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-telemetry.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-suite-integration.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-network-settings.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-settings.php';
require_once WPCOMMENTS_PATH . 'includes/Demo/DemoCatalog.php';
require_once WPCOMMENTS_PATH . 'includes/Demo/DemoFixtures.php';
require_once WPCOMMENTS_PATH . 'includes/Demo/DemoCliCommand.php';

\WPComments\WPComments_Suite_Integration::init();
\WPComments\WPComments_Telemetry::init();

$passed = 0;
$failed = 0;
$assert = static function (bool $cond, string $msg) use (&$passed, &$failed): void {
    if ($cond) {
        ++$passed;
    } else {
        ++$failed;
        fwrite(STDERR, "FAIL: {$msg}\n");
    }
};

// === 1. SuiteRegistrar & D-54 UsageBeacon Opt-In ===
$meta = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::display_meta('wpcomments');
$assert('文派品注' === $meta['name'] && 'https://wpcy.com/document' === $meta['docs_url'], 'SuiteRegistrar registers wpcomments display_meta with wpcy.com docs URL');

$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon('wpcomments');
$assert(null !== $beacon, 'SuiteRegistrar attaches UsageBeacon for wpcomments');
$assert(false === \WPComments\WPComments_Telemetry::is_opted_in(), 'Telemetry opt-in defaults strictly to OFF');
$assert(null !== $beacon && false === $beacon->is_opted_in() && false === $beacon->can_send(), 'UsageBeacon cannot send when opt-in is default OFF');
$assert(empty($GLOBALS['wpc_gs']['crons']['wenpai_core_usage_beacon_wpcomments']), 'No telemetry cron scheduled when opt-in is OFF');

$diag = apply_filters('wenpai_site_diagnostics', []);
$assert(isset($diag['wpcomments']['multisite']['profile']) && 'M1' === $diag['wpcomments']['multisite']['profile'], 'SuiteRegistrar diagnostics reports multisite profile M1');

$settings = new \WPComments\WPComments_Settings();
$settings->register_settings();
$tab_ref = new ReflectionMethod($settings, 'render_tab_content');
$tab_ref->setAccessible(true);

ob_start();
$tab_ref->invoke($settings, 'help');
$help_html = (string) ob_get_clean();
$assert(false !== strpos($help_html, 'data-wenpai-telemetry-card="1"'), 'Help tab renders D-54 telemetry card');
$assert(false !== strpos($help_html, 'data-wenpai-telemetry-toggle="1"') && false === strpos($help_html, 'updates.wenpai.net'), 'Help tab renders telemetry toggle without leaking updates.wenpai.net');
$assert(false === strpos($help_html, 'checked="checked"'), 'Help tab telemetry toggle is unchecked by default');

$wl_cb = static function ($d) {
    $d['whitelabel'] = true;
    $d['hide_links'] = true;
    return $d;
};
add_filter('wenpai_plugin_display', $wl_cb, 20);
ob_start();
$tab_ref->invoke($settings, 'help');
$wl_help_html = (string) ob_get_clean();
remove_filter('wenpai_plugin_display', $wl_cb, 20);
$assert(false === strpos($wl_help_html, 'data-wenpai-telemetry-card="1"'), 'White-label mode suppresses D-54 telemetry card');

update_option('wpcomments_enable_validation', 1);
\WPComments\WPComments_Telemetry::set_opt_in(true);
$assert(true === \WPComments\WPComments_Telemetry::is_opted_in() && null !== $beacon && true === $beacon->is_opted_in(), 'WPComments_Telemetry::set_opt_in(true) enables UsageBeacon');
$payload = null !== $beacon ? $beacon->build_payload() : [];
$payload_json = (string) json_encode($payload);
$assert(false === strpos($payload_json, 'wpcomments-cn-site.invalid') && false === strpos($payload_json, '@'), 'UsageBeacon payload contains zero domain or email PII');
$assert(!empty($payload['site_uuid']) && in_array('validation', $payload['extra']['enabled_features'] ?? [], true), 'UsageBeacon payload includes anonymous site_uuid and enabled_features');
\WPComments\WPComments_Telemetry::set_opt_in(false);
$assert(empty($GLOBALS['wpc_gs']['crons']['wenpai_core_usage_beacon_wpcomments']), 'Turning telemetry OFF clears scheduled cron');

// === 2. Multisite M1 (MULTISITE-STD-2026-20) ===
$GLOBALS['wpc_gs']['is_multisite'] = true;
$GLOBALS['wpc_gs']['is_network']   = true;
$GLOBALS['wpc_gs']['site_options']['wpcomments_network_enabled']     = 1;
$GLOBALS['wpc_gs']['site_options']['wpcomments_network_enforce']     = 0;
$GLOBALS['wpc_gs']['site_options']['wpcomments_allow_site_override'] = true;

$store = \WPComments\WPComments_Multisite_Store::store(true);
$assert(null !== $store && \WenPai\PluginCore\Storage\MultisiteOptionStore::MODE_NETWORK_DEFAULT_SITE_OVERRIDE === $store->get_mode(), 'MultisiteStore uses M1 MODE_NETWORK_DEFAULT_SITE_OVERRIDE');

\WPComments\WPComments_Multisite_Store::save_network_values([
    'wpcomments_enable_validation'           => 1,
    'wpcomments_enable_remove_website_field' => 1,
    'wpcomments_enable_private_comments'     => 0,
]);
\WPComments\WPComments_Multisite_Store::set_locked_keys(['wpcomments_enable_validation', 'wpcomments_disable_comments']);
$assert(in_array('wpcomments_enable_validation', \WPComments\WPComments_Multisite_Store::get_locked_keys(), true), 'Network locked keys persisted via WPComments_Multisite_Store');

// Server-side tamper-proof lock enforcement on subsite POST
$GLOBALS['wpc_gs']['is_network'] = false;
switch_to_blog(2);
update_option('wpcomments_enable_validation', 0);
$assert(1 === (int) \WPComments\WPComments_Network_Settings::get_effective_setting('wpcomments_enable_validation', 0), 'Server-side lock enforcement preserves network-locked wpcomments_enable_validation');
$tampered = \WPComments\WPComments_Settings::preserve_locked_option(0, 1, 'wpcomments_enable_validation');
$assert(1 === $tampered, 'preserve_locked_option blocks subsite overwrite of locked key');

update_option('wpcomments_enable_private_comments', 1);
$assert(1 === (int) \WPComments\WPComments_Network_Settings::get_effective_setting('wpcomments_enable_private_comments', 0), 'Unlocked wpcomments_enable_private_comments allows subsite override');

// Provenance badges on subsite basic screen
$assert('network_locked' === \WPComments\WPComments_Multisite_UI::field_provenance('wpcomments_enable_validation'), 'Locked field provenance resolves to network_locked');
$assert('site_override' === \WPComments\WPComments_Multisite_UI::field_provenance('wpcomments_enable_private_comments'), 'Overridden field provenance resolves to site_override');
$assert('network_default' === \WPComments\WPComments_Multisite_UI::field_provenance('wpcomments_enable_comment_limiter'), 'Inherited field provenance resolves to network_default');

ob_start();
$settings->render_settings_page();
$sub_html = (string) ob_get_clean();
$assert(false !== strpos($sub_html, 'data-wenpai-ms-scope="site"'), 'Subsite settings page renders multisite_scope_banner (site)');
$assert(false !== strpos($sub_html, '全网锁定') && false !== strpos($sub_html, '子站自定义') && false !== strpos($sub_html, '继承全网'), 'Subsite settings page renders 全网锁定, 子站自定义, and 继承全网 provenance badges');
restore_current_blog();

// Network Admin views render scope banner, hide-subsite-menu row, and inline network_lock_toggle controls
$GLOBALS['wpc_gs']['is_network'] = true;
$net_settings = new \WPComments\WPComments_Network_Settings();
ob_start();
$net_settings->render_network_settings_page();
$net_page_html = (string) ob_get_clean();
$assert(false !== strpos($net_page_html, 'data-wenpai-ms-scope="network"'), 'Network settings page renders multisite_scope_banner (network)');
$assert(false !== strpos($net_page_html, 'data-wenpai-ms-hide-menu="1"'), 'Network settings page renders network_hide_subsite_menu_row');

$net_tab_ref = new ReflectionMethod($net_settings, 'render_tab_content');
$net_tab_ref->setAccessible(true);
ob_start();
$net_tab_ref->invoke($net_settings, 'basic');
$net_basic_html = (string) ob_get_clean();
$assert(false !== strpos($net_basic_html, 'data-wenpai-ms-lock-key="wpcomments_enable_validation"'), 'Network basic tab renders inline network_lock_toggle controls');

// Subsite menu hide policy
\WPComments\WPComments_Multisite_Store::set_subsite_menu_hidden(true);
$assert(true === \WPComments\WPComments_Multisite_Store::is_subsite_menu_hidden(), 'is_subsite_menu_hidden returns true after enabling');
$GLOBALS['wpc_gs']['is_network'] = false;
$GLOBALS['wpc_gs']['caps']['manage_network_options'] = false;
$assert(true === \WPComments\WPComments_Multisite_Store::should_hide_subsite_menu(), 'should_hide_subsite_menu is true for subsite admin');
$GLOBALS['wpc_gs']['options_pages'] = [];
\Wenpai_Admin_Menu::reset_for_tests();
$settings->add_admin_menu();
$assert(empty($GLOBALS['wpc_gs']['options_pages']), 'Subsite admin menu is hidden when hide-subsite-menu policy is ON');

$GLOBALS['wpc_gs']['caps']['manage_network_options'] = true;
$assert(false === \WPComments\WPComments_Multisite_Store::should_hide_subsite_menu(), 'Super Admin retains subsite menu visibility');
\WPComments\WPComments_Multisite_Store::set_subsite_menu_hidden(false);

// wp_delete_site cleanup hook
\WPComments\WPComments_Multisite_Store::reset_for_tests();
\WPComments\WPComments_Multisite_Store::register_cleanup_hook();
$GLOBALS['wpc_gs']['blog_options'][2]['wpcomments_enable_sticky_comments'] = 1;
$GLOBALS['wpc_gs']['blog_options'][2]['wpcomments_ms_store'] = ['wpcomments_enable_sticky_comments' => 1];
do_action('wp_delete_site', (object) ['blog_id' => 2]);
$assert(
    !isset($GLOBALS['wpc_gs']['blog_options'][2]['wpcomments_enable_sticky_comments'])
    && !isset($GLOBALS['wpc_gs']['blog_options'][2]['wpcomments_ms_store']),
    'wp_delete_site hook cleans deleted subsite options'
);

// === 3. DemoFixtures (DEMO-STD-2026-21) ===
$GLOBALS['wpc_gs']['is_multisite'] = false;
$GLOBALS['wpc_gs']['is_network']   = false;
$GLOBALS['wpc_gs']['blog_options'] = [
    1 => [
        'wpcomments_report_threshold' => 7,
        'wpcomments_enable_role_badge' => 0,
    ],
    2 => [],
];
$GLOBALS['wpc_gs']['site_options'] = [];

$GLOBALS['wpc_gs']['env_type'] = 'production';
$prod_err = \WPComments\Demo\DemoFixtures::seed('demo', false);
$assert(is_wp_error($prod_err) && 'wpcomments_demo_prod_blocked' === $prod_err->get_error_code(), 'DemoFixtures::seed refuses production without --allow-prod');
$prod_reset_err = \WPComments\Demo\DemoFixtures::reset(false);
$assert(is_wp_error($prod_reset_err) && 'wpcomments_demo_prod_blocked' === $prod_reset_err->get_error_code(), 'DemoFixtures::reset refuses production without --allow-prod');

$prod_ok = \WPComments\Demo\DemoFixtures::seed('demo', true);
$assert(!is_wp_error($prod_ok) && 'demo' === $prod_ok['state'] && true === $prod_ok['active'], 'DemoFixtures::seed succeeds in production when --allow-prod is true');
$GLOBALS['wpc_gs']['env_type'] = 'local';

$err_res = \WPComments\Demo\DemoFixtures::seed('error');
$assert(!is_wp_error($err_res) && 'error' === $err_res['state'] && null !== \WPComments\Demo\DemoFixtures::active_notice(), 'DemoFixtures::seed(error) activates controlled notice');
$snap_after_second = get_option(\WPComments\Demo\DemoFixtures::BACKUP_OPTION);
$assert(7 === ($snap_after_second['site']['wpcomments_report_threshold']['value'] ?? null), 'Second seed call is idempotent and preserves original pre-demo backup');

$GLOBALS['wpc_gs']['is_multisite'] = true;
$ms_res = \WPComments\Demo\DemoFixtures::seed('multisite');
$assert(!is_wp_error($ms_res) && 'multisite' === $ms_res['state'], 'DemoFixtures::seed(multisite) activates multisite fixture');
$assert(1 === ($GLOBALS['wpc_gs']['blog_options'][2]['wpcomments_enable_sticky_comments'] ?? null), 'Multisite fixture writes blog 2 override');

$reset_res = \WPComments\Demo\DemoFixtures::reset();
$assert(!is_wp_error($reset_res) && false === $reset_res['active'] && false === $reset_res['has_backup'], 'DemoFixtures::reset clears active status and backup');
$assert(7 === get_option('wpcomments_report_threshold') && 0 === get_option('wpcomments_enable_role_badge'), 'DemoFixtures::reset restores exact pre-demo option values');
$assert(!array_key_exists('wpcomments_frequently_replies', $GLOBALS['wpc_gs']['blog_options'][1]), 'DemoFixtures::reset deletes keys that did not exist before seeding');
$leftovers = array_filter(
    array_keys($GLOBALS['wpc_gs']['blog_options'][1]),
    static fn($k) => 0 === strpos((string) $k, '_wpcomments_demo_')
);
$assert([] === $leftovers, 'Zero _wpcomments_demo_* keys remain after DemoFixtures::reset');

// === 4. Declarative .tushuo/wpcomments.json & Packaging / Budget Invariants ===
$recipe_path = WPCOMMENTS_PATH . '.tushuo/wpcomments.json';
$assert(is_file($recipe_path), '.tushuo/wpcomments.json exists');
$recipe = json_decode((string) file_get_contents($recipe_path), true);
$assert(
    is_array($recipe)
    && 'tutorial' === ($recipe['preset'] ?? '')
    && 'options-general.php?page=wpcomments-settings&tab=basic' === ($recipe['wpAdminPath'] ?? '')
    && 4 === count($recipe['shots'] ?? []),
    '.tushuo/wpcomments.json defines portable wpAdminPath, tutorial preset, and 4 shots'
);
$distignore = (string) file_get_contents(WPCOMMENTS_PATH . '.distignore');
$assert(false !== strpos($distignore, '.tushuo'), '.distignore excludes .tushuo');

$GLOBALS['wpc_gs']['is_multisite'] = false;
ob_start();
$tab_ref->invoke($settings, 'basic');
$b_html = (string) ob_get_clean();
ob_start();
$tab_ref->invoke($settings, 'features');
$f_html = (string) ob_get_clean();
ob_start();
$tab_ref->invoke($settings, 'management');
$m_html = (string) ob_get_clean();

$assert(false !== strpos($b_html, 'id="wpcomments-basic-form"') && false !== strpos($b_html, 'id="wpcomments-wpcomments_enable_validation"'), 'Basic view contains tushuo selectors');
$assert(false !== strpos($f_html, 'id="wpcomments-features-form"') && false !== strpos($f_html, 'id="wpcomments-report-threshold"'), 'Features view contains tushuo selectors');
$assert(false !== strpos($m_html, 'id="wpcomments-management-form"') && false !== strpos($m_html, 'id="wpcomments-wpcomments_enable_frequently_replies"'), 'Management view contains tushuo selectors');
$assert(count(file(WPCOMMENTS_PATH . 'wpcomments.php')) <= 500, 'wpcomments.php <= 500 lines');
$assert(count(file(WPCOMMENTS_PATH . 'includes/class-wpcomments-suite-integration.php')) <= 500, 'class-wpcomments-suite-integration.php <= 500 lines');
$assert(count(file(WPCOMMENTS_PATH . 'includes/Demo/DemoFixtures.php')) <= 320, 'DemoFixtures.php <= 320 lines');

echo "WPComments Golden Template v0.16.2 unit tests: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
