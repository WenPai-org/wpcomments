<?php
/**
 * 离线单元测试：验证 wenpai-admin-ui v0.15.0 后台壳渲染、菜单注册、
 * 帮助页与生态联动钩子（wenpai_site_diagnostics / wenpai_admin_ui_site_diagnostics / wpcy_service_status）。
 *
 * @package WPComments
 */

declare(strict_types=1);

define('ABSPATH', dirname(__DIR__) . '/');
define('WPCOMMENTS_VERSION', '2.0.1');
define('WPCOMMENTS_IS_NETWORK', false);
define('WPCOMMENTS_PATH', dirname(__DIR__) . '/');
define('WPCOMMENTS_URL', 'https://example.test/wp-content/plugins/wpcomments/');
define('WPCOMMENTS_PLUGIN_FILE', dirname(__DIR__) . '/wpcomments.php');

$GLOBALS['wpcomments_ui_test'] = array(
    'options'       => array(),
    'site_options'  => array(),
    'multisite'     => false,
    'filters'       => array(),
    'actions'       => array(),
    'options_pages' => array(),
    'submenu_pages' => array(),
    'pending_count' => 0,
);

function add_filter(string $hook, $callback, int $priority = 10, int $args = 1): bool
{
    $GLOBALS['wpcomments_ui_test']['filters'][$hook][] = $callback;
    return true;
}

function add_action(string $hook, $callback, int $priority = 10, int $args = 1): bool
{
    $GLOBALS['wpcomments_ui_test']['actions'][$hook][] = $callback;
    return true;
}

function apply_filters(string $hook, $value, ...$args)
{
    foreach ($GLOBALS['wpcomments_ui_test']['filters'][$hook] ?? array() as $cb) {
        $value = call_user_func_array($cb, array_merge(array($value), $args));
    }
    return $value;
}

function is_multisite(): bool
{
    return (bool) $GLOBALS['wpcomments_ui_test']['multisite'];
}

function is_network_admin(): bool
{
    return false;
}

function get_option(string $key, $default = false)
{
    return $GLOBALS['wpcomments_ui_test']['options'][$key] ?? $default;
}

function get_site_option(string $key, $default = false)
{
    return $GLOBALS['wpcomments_ui_test']['site_options'][$key] ?? $default;
}

function current_user_can(string $cap): bool
{
    return true;
}

function sanitize_key(string $key): string
{
    return preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
}

function sanitize_html_class(string $class): string
{
    return preg_replace('/[^A-Za-z0-9_-]/', '', $class);
}

function sanitize_text_field(string $str): string
{
    return trim(strip_tags($str));
}

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_url(string $url): string
{
    return htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
}

function esc_url_raw(string $url): string
{
    return $url;
}

function esc_textarea(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function __(string $text, string $domain = 'default'): string
{
    unset($domain);
    return $text;
}

function esc_html__(string $text, string $domain = 'default'): string
{
    return esc_html(__($text, $domain));
}

function esc_html_e(string $text, string $domain = 'default'): void
{
    echo esc_html(__($text, $domain));
}

function wp_kses(string $str, $allowed): string
{
    unset($allowed);
    return $str;
}

function wp_kses_allowed_html(string $context = 'post'): array
{
    unset($context);
    return array();
}

function wp_parse_args($args, array $defaults = array()): array
{
    if (is_array($args)) {
        return array_merge($defaults, $args);
    }
    return $defaults;
}

function checked($checked, $current = true, bool $display = true): string
{
    $res = ((string) $checked === (string) $current) ? " checked='checked'" : '';
    if ($display) {
        echo $res;
    }
    return $res;
}

function disabled($disabled, $current = true, bool $display = true): string
{
    $res = ((string) $disabled === (string) $current) ? " disabled='disabled'" : '';
    if ($display) {
        echo $res;
    }
    return $res;
}

function absint($val): int
{
    return abs((int) $val);
}

function wp_strip_all_tags(string $text): string
{
    return strip_tags($text);
}

function admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/' . ltrim($path, '/');
}

function network_admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/network/' . ltrim($path, '/');
}

function add_query_arg($args, string $url = ''): string
{
    $sep = false === strpos($url, '?') ? '?' : '&';
    return $url . $sep . http_build_query((array) $args);
}

function add_options_page(string $page_title, string $menu_title, string $cap, string $slug, $cb): string
{
    $GLOBALS['wpcomments_ui_test']['options_pages'][$slug] = compact('page_title', 'menu_title', 'cap', 'slug', 'cb');
    return 'settings_page_' . $slug;
}

function add_submenu_page(string $parent, string $page_title, string $menu_title, string $cap, string $slug, $cb): string
{
    $GLOBALS['wpcomments_ui_test']['submenu_pages'][$slug] = compact('parent', 'page_title', 'menu_title', 'cap', 'slug', 'cb');
    return $parent . '_page_' . $slug;
}

function settings_fields(string $group): void
{
    echo '<input type="hidden" name="option_page" value="' . esc_attr($group) . '">';
}

function wp_referer_field(bool $display = true): string
{
    $html = '<input type="hidden" name="_wp_http_referer" value="/wp-admin/options-general.php?page=wpcomments-settings">';
    if ($display) {
        echo $html;
    }
    return $html;
}

function wp_nonce_field($action = -1, string $name = '_wpnonce', bool $referer = true, bool $display = true): string
{
    unset($referer);
    $html = '<input type="hidden" name="' . esc_attr($name) . '" value="test-nonce-' . esc_attr((string) $action) . '">';
    if ($display) {
        echo $html;
    }
    return $html;
}

function get_settings_errors(string $setting = ''): array
{
    unset($setting);
    return array();
}

function get_bloginfo(string $show = ''): string
{
    return 'version' === $show ? '7.2' : 'Test Site';
}

function wp_count_comments(): stdClass
{
    return (object) array(
        'moderated'      => $GLOBALS['wpcomments_ui_test']['pending_count'],
        'total_comments' => 12,
    );
}

function get_blog_count(): int
{
    return 3;
}

function plugin_basename(string $file): string
{
    return 'wpcomments/' . basename($file);
}

// Load vendored wenpai-admin-ui v0.15.0 kit and boot it.
require_once WPCOMMENTS_PATH . 'lib/wenpai-admin-ui/php/load.php';
wenpai_admin_ui_boot();
wenpai_admin_ui_complete();

require_once WPCOMMENTS_PATH . 'lib/wenpai-admin-ui/core/load.php';
if (function_exists('wenpai_plugin_core_boot')) { wenpai_plugin_core_boot(); }
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-multisite-store.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-multisite-ui.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-telemetry.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-suite-integration.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-network-settings.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-settings.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-email-notification.php';

$failed = 0;
$assert = static function (bool $cond, string $label) use (&$failed): void {
    if ($cond) {
        echo "ok  {$label}\n";
    } else {
        ++$failed;
        fwrite(STDERR, "FAIL {$label}\n");
    }
};

// 1. Kit version and classes loaded.
$info = wenpai_admin_ui_info();
$expected_kit_ver = trim((string) file_get_contents(WPCOMMENTS_PATH . 'lib/wenpai-admin-ui/VERSION'));
$assert($expected_kit_ver === $info['version'], 'vendored wenpai-admin-ui boots at v' . $expected_kit_ver);
$assert(class_exists('Wenpai_Admin_Shell', false) && class_exists('Wenpai_Admin_Menu', false) && class_exists('Wenpai_Admin_UI', false), 'kit core classes loaded');

// 2. Ecosystem hooks registration.
\WPComments\WPComments_Suite_Integration::init();
$assert(!empty($GLOBALS['wpcomments_ui_test']['filters']['wenpai_site_diagnostics']), 'registers wenpai_site_diagnostics filter');
$assert(!empty($GLOBALS['wpcomments_ui_test']['filters']['wenpai_admin_ui_site_diagnostics']), 'registers wenpai_admin_ui_site_diagnostics filter');
$assert(!empty($GLOBALS['wpcomments_ui_test']['filters']['wpcy_service_status']), 'registers wpcy_service_status filter');

// 3. Menu registration: standalone vs WPCY grouped.
$settings = new \WPComments\WPComments_Settings();
$settings->add_admin_menu();
$assert(isset($GLOBALS['wpcomments_ui_test']['options_pages']['wpcomments-settings']), 'standalone menu registers under Settings');
$standalone_url = \WPComments\WPComments_Suite_Integration::settings_url();
$assert(false !== strpos($standalone_url, 'options-general.php?page=wpcomments-settings'), 'standalone canonical URL points to options-general.php');

// 4. wpcy_service_status (noise key) across 3 states.
$GLOBALS['wpcomments_ui_test']['options'] = array();
$status_idle = apply_filters('wpcy_service_status', array(), array());
$assert(isset($status_idle['noise']) && 'warn' === $status_idle['noise']['state'], 'wpcy_service_status[noise] warns when 0 modules enabled');
$assert(false !== strpos($status_idle['noise']['action_url'], 'page=wpcomments-settings'), 'wpcy_service_status[noise] includes direct settings URL');

$GLOBALS['wpcomments_ui_test']['options'] = array(
    'wpcomments_enable_validation'         => 1,
    'wpcomments_enable_frequently_replies' => 1,
    'wpcomments_enable_sticky_comments'    => 1,
);
$GLOBALS['wpcomments_ui_test']['pending_count'] = 4;
$status_active = apply_filters('wpcy_service_status', array(), array());
$assert('ok' === $status_active['noise']['state'] && false !== strpos($status_active['noise']['summary'], '3/12') && false !== strpos($status_active['noise']['summary'], '4 条待审核'), 'wpcy_service_status[noise] reports active modules and pending count');

$diag = apply_filters('wenpai_site_diagnostics', array());
$assert(isset($diag['wpcomments']) && '2.0.1' === $diag['wpcomments']['version'] && false !== strpos($diag['wpcomments']['summary'], '3/12'), 'wenpai_site_diagnostics reports WPComments version and module summary');

$diag_alias = apply_filters('wenpai_admin_ui_site_diagnostics', array());
$assert(isset($diag_alias['wpcomments']) && $diag_alias['wpcomments']['version'] === $diag['wpcomments']['version'], 'wenpai_admin_ui_site_diagnostics alias matches wenpai_site_diagnostics');

$GLOBALS['wpcomments_ui_test']['options'] = array('wpcomments_disable_comments' => 1);
$status_disabled = apply_filters('wpcy_service_status', array(), array());
$assert('ok' === $status_disabled['noise']['state'] && '已禁用评论' === $status_disabled['noise']['pill'], 'wpcy_service_status[noise] reports disabled-comments governance state');

// 5. Render settings page tabs via Wenpai_Admin_Shell (row_icon_style=bare, zero form-table, zero inline style).
$GLOBALS['wpcomments_ui_test']['options'] = array('wpcomments_enable_frequently_replies' => 1);
ob_start();
$settings->render_settings_page();
$html_basic = (string) ob_get_clean();
$assert(false !== strpos($html_basic, 'wenpai-app--bare-icons'), 'settings page uses row_icon_style => bare');
$assert(false !== strpos($html_basic, 'data-wenpai-product="wpcomments"'), 'settings page declares data-wenpai-product="wpcomments"');
$assert(false !== strpos($html_basic, 'wenpai-tip__btn'), 'settings page moves descriptions into Wenpai_Admin_UI::tip()');
$assert(false === strpos($html_basic, 'form-table'), 'settings page contains zero form-table');
$assert(false === strpos($html_basic, 'style="'), 'settings page contains zero inline style attributes');

// 6. Render all site settings tabs + all network settings tabs cleanly (zero form-table, zero inline style).
$site_tabs = array('basic', 'features', 'management', 'notifications', 'advanced', 'help');
$tab_ref   = new ReflectionMethod($settings, 'render_tab_content');
$tab_ref->setAccessible(true);
foreach ($site_tabs as $tab_name) {
    ob_start();
    $tab_ref->invoke($settings, $tab_name);
    $tab_html = (string) ob_get_clean();
    $assert('' !== trim($tab_html), "site tab '{$tab_name}' renders non-empty markup");
    $assert(false === strpos($tab_html, 'form-table'), "site tab '{$tab_name}' has zero form-table");
    $assert(false === strpos($tab_html, 'style="'), "site tab '{$tab_name}' has zero inline style");
    if ('help' === $tab_name) {
        $assert(false !== strpos($tab_html, 'wenpai-help-page') && false !== strpos($tab_html, 'wenpai-disclosure'), 'help tab renders via Wenpai_Admin_UI::help_page()');
        $assert(
            false !== strpos($tab_html, 'id="wpcy-synergy"')
                && false !== strpos($tab_html, '文派叶子')
                && false !== strpos($tab_html, '文派头像')
                && false !== strpos($tab_html, '为评论表单提供验证码与垃圾评论拦截防护'),
            'help tab renders affiliated_plugins card for wp-china-yes, wpavatar, wpcaptcha'
        );
        $saved_filters = $GLOBALS['wpcomments_ui_test']['filters']['wenpai_plugin_display'] ?? null;
        add_filter(
            'wenpai_plugin_display',
            static function ($disp) {
                $disp['whitelabel'] = true;
                return $disp;
            },
            99
        );
        ob_start();
        $tab_ref->invoke($settings, 'help');
        $wl_help_html = (string) ob_get_clean();
        if (null === $saved_filters) {
            unset($GLOBALS['wpcomments_ui_test']['filters']['wenpai_plugin_display']);
        } else {
            $GLOBALS['wpcomments_ui_test']['filters']['wenpai_plugin_display'] = $saved_filters;
        }
        $assert(false === strpos($wl_help_html, 'id="wpcy-synergy"'), 'help tab hides affiliated_plugins under white-label');
    }
}

$net_settings = new \WPComments\WPComments_Network_Settings();
$net_tabs     = array('network', 'basic', 'features', 'management', 'notifications', 'tools');
$net_ref      = new ReflectionMethod($net_settings, 'render_tab_content');
$net_ref->setAccessible(true);
foreach ($net_tabs as $tab_name) {
    ob_start();
    $net_ref->invoke($net_settings, $tab_name);
    $net_html = (string) ob_get_clean();
    $assert('' !== trim($net_html), "network tab '{$tab_name}' renders non-empty markup");
    $assert(false === strpos($net_html, 'form-table'), "network tab '{$tab_name}' has zero form-table");
    $assert(false === strpos($net_html, 'style="'), "network tab '{$tab_name}' has zero inline style");
}

// 7. WPCY suite grouping compatibility.
\Wenpai_Admin_Menu::reset_for_tests();
add_filter(
    'wenpai_admin_ui_suite_parent_slug',
    static function ($parent, $slug): string {
        return 'wpcomments-settings' === $slug ? 'wpcy' : (string) $parent;
    },
    10,
    2
);
$settings->add_admin_menu();
$grouped_url = \WPComments\WPComments_Suite_Integration::settings_url();
$assert(isset($GLOBALS['wpcomments_ui_test']['submenu_pages']['wpcomments-settings']) && 'wpcy' === $GLOBALS['wpcomments_ui_test']['submenu_pages']['wpcomments-settings']['parent'], 'Wenpai_Admin_Menu groups wpcomments-settings under wpcy when suite filter is active');
$assert(false !== strpos($grouped_url, 'admin.php?page=wpcomments-settings'), 'grouped canonical URL switches to admin.php?page=wpcomments-settings');

// 8. Wave-7 S2 dual unlock_gate() (wp-china-yes + wpmind), server-side guards, embed slimming, and Chinese private label default.
if (!function_exists('update_option')) {
    function update_option(string $name, $value): bool {
        $GLOBALS['wpcomments_ui_test']['options'][$name] = $value;
        return true;
    }
}
if (!defined('WPCOMMENTS_URL')) {
    define('WPCOMMENTS_URL', 'https://example.test/wp-content/plugins/wpcomments/');
}
if (!function_exists('plugins_url')) {
    function plugins_url(string $path = '', string $plugin = ''): string {
        return 'https://example.test/wp-content/plugins/wpcomments/' . ltrim($path, '/');
    }
}
if (!function_exists('esc_attr__')) {
    function esc_attr__(string $text, string $domain = 'default'): string {
        return esc_attr($text);
    }
}
if (!function_exists('esc_html__')) {
    function esc_html__(string $text, string $domain = 'default'): string {
        return esc_html($text);
    }
}
if (!function_exists('wp_register_style')) {
    function wp_register_style(string $handle, string $src = '', array $deps = array(), $ver = false): bool {
        $GLOBALS['wpcomments_ui_test']['styles'][$handle] = array('src' => $src, 'deps' => $deps, 'enqueued' => false);
        return true;
    }
}
if (!function_exists('wp_enqueue_style')) {
    function wp_enqueue_style(string $handle, string $src = '', array $deps = array(), $ver = false): void {
        if (!isset($GLOBALS['wpcomments_ui_test']['styles'][$handle])) {
            $GLOBALS['wpcomments_ui_test']['styles'][$handle] = array('src' => $src, 'deps' => $deps, 'enqueued' => false);
        }
        $GLOBALS['wpcomments_ui_test']['styles'][$handle]['enqueued'] = true;
    }
}
if (!function_exists('wp_register_script')) {
    function wp_register_script(string $handle, string $src = '', array $deps = array(), $ver = false, bool $footer = false): bool {
        $GLOBALS['wpcomments_ui_test']['scripts'][$handle] = array('src' => $src, 'deps' => $deps, 'enqueued' => false);
        return true;
    }
}
if (!function_exists('wp_enqueue_script')) {
    function wp_enqueue_script(string $handle, string $src = '', array $deps = array(), $ver = false, bool $footer = false): void {
        if (!isset($GLOBALS['wpcomments_ui_test']['scripts'][$handle])) {
            $GLOBALS['wpcomments_ui_test']['scripts'][$handle] = array('src' => $src, 'deps' => $deps, 'enqueued' => false);
        }
        $GLOBALS['wpcomments_ui_test']['scripts'][$handle]['enqueued'] = true;
    }
}
if (!function_exists('wp_localize_script')) {
    function wp_localize_script(string $handle, string $obj, array $data): bool {
        return true;
    }
}
if (!function_exists('get_admin_url')) {
    function get_admin_url($blog_id = null, string $path = ''): string {
        return 'https://example.test/wp-admin/' . ltrim($path, '/');
    }
}

// 8.1 Help tab affiliated_plugins includes wpmind.
ob_start();
$tab_ref->invoke($settings, 'help');
$help_s2_html = (string) ob_get_clean();
$assert(false !== strpos($help_s2_html, '文派心思'), 'help tab affiliated_plugins includes wpmind');

// 8.2 Private comment default label is localized Chinese (not hardcoded English).
unset($GLOBALS['wpcomments_ui_test']['options']['wpcomments_private_comment_options']);
ob_start();
$tab_ref->invoke($settings, 'basic');
$basic_i18n_html = (string) ob_get_clean();
$assert(false !== strpos($basic_i18n_html, '将此评论设为私密（仅站点管理员可见）'), 'basic tab uses Chinese default label for private comments');
$assert(false === strpos($basic_i18n_html, 'Keep this comment private (visible to site owners only)'), 'basic tab no longer defaults to hardcoded English private comment label');

// 8.3 Locked state: both wp-china-yes and wpmind gates are locked and controls disabled.
unset(
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wp-china-yes_active'],
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wp_china_yes_active'],
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wpmind_active']
);
add_filter('wenpai_is_wp_china_yes_active', static function () { return false; });
add_filter('wenpai_is_wpmind_active', static function () { return false; });
update_option('wpcomments_wpcy_suite_sync', 0);
update_option('wpcomments_ai_moderation', 0);

ob_start();
$tab_ref->invoke($settings, 'management');
$mgmt_locked = (string) ob_get_clean();
$assert(false !== strpos($mgmt_locked, 'data-wenpai-unlock-gate="wp-china-yes"'), 'management tab renders wp-china-yes unlock_gate');
$assert(false !== strpos($mgmt_locked, 'data-wenpai-unlock-gate="wpmind"'), 'management tab renders wpmind unlock_gate');
$assert(2 <= substr_count($mgmt_locked, 'data-wenpai-unlock-state="locked"'), 'management tab renders both unlock gates in locked state');
$assert(1 === preg_match('/id="wpcomments-wpcy-suite-sync"[^>]*disabled/', $mgmt_locked), 'management tab disables wpcomments_wpcy_suite_sync switch when locked');
$assert(1 === preg_match('/id="wpcomments-ai-moderation"[^>]*disabled/', $mgmt_locked), 'management tab disables wpcomments_ai_moderation switch when locked');

// 8.4 Server-side guard: forged POST & direct sanitize reject gated mutations and preserve old values while keeping free toggles writable.
$save_mgmt_ref = new ReflectionMethod($settings, 'save_management_settings');
$save_mgmt_ref->setAccessible(true);
$save_mgmt_ref->invoke(
    $settings,
    array(
        'wpcomments_enable_frequently_replies' => '1',
        'wpcomments_wpcy_suite_sync'           => '1',
        'wpcomments_ai_moderation'             => '1',
    )
);
$assert(1 === (int) get_option('wpcomments_enable_frequently_replies', 0), 'free frequently_replies toggle stays writable when S2 gates are locked');
$assert(0 === (int) get_option('wpcomments_wpcy_suite_sync', 0), 'server-side guard rejects forged wpcomments_wpcy_suite_sync=1 when locked');
$assert(0 === (int) get_option('wpcomments_ai_moderation', 0), 'server-side guard rejects forged wpcomments_ai_moderation=1 when locked');
$assert(0 === $settings->sanitize_wpcy_gated_checkbox('1'), 'sanitize_wpcy_gated_checkbox rejects 1 when locked');
$assert(0 === $settings->sanitize_wpmind_gated_checkbox('1'), 'sanitize_wpmind_gated_checkbox rejects 1 when locked');

// Preserve pre-existing true value when locked.
update_option('wpcomments_ai_moderation', 1);
$save_mgmt_ref->invoke($settings, array('wpcomments_ai_moderation' => '0'));
$assert(1 === (int) get_option('wpcomments_ai_moderation', 0), 'server-side guard preserves pre-existing wpcomments_ai_moderation=1 when locked');

// 8.5 Unlocked state: active filters unlock both gates, enable controls, and allow saving.
unset(
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wp_china_yes_active'],
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wpmind_active']
);
add_filter('wenpai_is_wp_china_yes_active', static function () { return true; });
add_filter('wenpai_is_wpmind_active', static function () { return true; });
ob_start();
$tab_ref->invoke($settings, 'management');
$mgmt_unlocked = (string) ob_get_clean();
$assert(2 <= substr_count($mgmt_unlocked, 'data-wenpai-unlock-state="unlocked"'), 'management tab switches both unlock gates to unlocked when active');
$assert(false !== strpos($mgmt_unlocked, '已联动'), 'management tab displays 已联动 pill when active');
$assert(0 === preg_match('/id="wpcomments-wpcy-suite-sync"[^>]*disabled/', $mgmt_unlocked), 'management tab enables wpcomments_wpcy_suite_sync switch when active');
$assert(0 === preg_match('/id="wpcomments-ai-moderation"[^>]*disabled/', $mgmt_unlocked), 'management tab enables wpcomments_ai_moderation switch when active');

$save_mgmt_ref->invoke(
    $settings,
    array(
        'wpcomments_wpcy_suite_sync' => '1',
        'wpcomments_ai_moderation'   => '1',
    )
);
$assert(1 === (int) get_option('wpcomments_wpcy_suite_sync', 0), 'unlocked save persists wpcomments_wpcy_suite_sync=1');
$assert(1 === (int) get_option('wpcomments_ai_moderation', 0), 'unlocked save persists wpcomments_ai_moderation=1');

// 8.6 White-label hides wpcy.com and wenpai.org links inside unlock gates.
unset(
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wp_china_yes_active'],
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wpmind_active']
);
add_filter('wenpai_is_wp_china_yes_active', static function () { return false; });
add_filter('wenpai_is_wpmind_active', static function () { return false; });
$saved_wl = $GLOBALS['wpcomments_ui_test']['filters']['wenpai_plugin_display'] ?? null;
add_filter(
    'wenpai_plugin_display',
    static function ($disp) {
        $disp['whitelabel'] = true;
        $disp['hide_links'] = true;
        return $disp;
    },
    99
);
ob_start();
$tab_ref->invoke($settings, 'management');
$mgmt_wl = (string) ob_get_clean();
$assert(false === strpos($mgmt_wl, 'wpcy.com') && false === strpos($mgmt_wl, 'wenpai.org'), 'management tab unlock gates hide wpcy.com and wenpai.org under white-label');
if (null === $saved_wl) {
    unset($GLOBALS['wpcomments_ui_test']['filters']['wenpai_plugin_display']);
} else {
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_plugin_display'] = $saved_wl;
}
unset(
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wp_china_yes_active'],
    $GLOBALS['wpcomments_ui_test']['filters']['wenpai_is_wpmind_active']
);

// 8.7 Out-of-shell slimming: edit-comments.php loads only wenpai-admin-ui-embed, never full wenpai-admin-ui CSS/JS.
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-frequently-replies.php';
require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-moderation-info.php';
$GLOBALS['wpcomments_ui_test']['styles']  = array();
$GLOBALS['wpcomments_ui_test']['scripts'] = array();
$fr = new \WPComments\WPComments_Frequently_Replies();
$fr->enqueue_assets('edit-comments.php');
$assert(!empty($GLOBALS['wpcomments_ui_test']['styles'][\Wenpai_Admin_Loader::EMBED_HANDLE]['enqueued']), 'frequently-replies enqueues wenpai-admin-ui-embed on edit-comments.php');
$assert(empty($GLOBALS['wpcomments_ui_test']['styles'][\Wenpai_Admin_Loader::STYLE_HANDLE]['enqueued']), 'frequently-replies never enqueues full wenpai-admin-ui CSS on edit-comments.php');
$assert(empty($GLOBALS['wpcomments_ui_test']['scripts'][\Wenpai_Admin_Loader::SCRIPT_HANDLE]['enqueued']), 'frequently-replies never enqueues full wenpai-admin-ui JS on edit-comments.php');
$assert(in_array(\Wenpai_Admin_Loader::EMBED_HANDLE, $GLOBALS['wpcomments_ui_test']['styles']['wpcomments-modern-replies-modal']['deps'] ?? array(), true), 'modern-replies-modal depends on wenpai-admin-ui-embed');

$GLOBALS['wpcomments_ui_test']['styles']  = array();
$GLOBALS['wpcomments_ui_test']['scripts'] = array();
$mi = \WPComments\WPComments_Moderation_Info::get_instance();
$mi->enqueue_embed_assets('comment.php');
$assert(!empty($GLOBALS['wpcomments_ui_test']['styles'][\Wenpai_Admin_Loader::EMBED_HANDLE]['enqueued']), 'moderation-info enqueues wenpai-admin-ui-embed on comment.php');
$assert(empty($GLOBALS['wpcomments_ui_test']['styles'][\Wenpai_Admin_Loader::STYLE_HANDLE]['enqueued']), 'moderation-info never enqueues full wenpai-admin-ui CSS on comment.php');

if ($failed > 0) {
    fwrite(STDERR, "\nFAILED: {$failed} assertion(s)\n");
    exit(1);
}
echo "\nALL PASSED\n";
