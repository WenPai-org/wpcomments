<?php
/**
 * WenPai ecosystem integration hooks and shared UI helpers for WPComments.
 *
 * @package WPComments
 * @since   2.1.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Integrates WPComments with WenPai Leaf (WPCY) display, service status, and site diagnostics.
 */
final class WPComments_Suite_Integration
{
    /**
     * Settings page slug.
     *
     * @var string
     */
    public const SETTINGS_SLUG = 'wpcomments-settings';

    /**
     * Network settings page slug.
     *
     * @var string
     */
    public const NETWORK_SETTINGS_SLUG = 'wpcomments-network-settings';

    /**
     * Whether hooks have been registered.
     *
     * @var bool
     */
    private static $initialized = false;

    /**
     * Register suite hooks idempotently.
     *
     * @return void
     */
    public static function init(): void
    {
        if (self::$initialized || !function_exists('add_filter')) {
            return;
        }

        // Standard kit v0.15.0 diagnostics hook (D-54) plus compatibility alias.
        add_filter('wenpai_site_diagnostics', array(__CLASS__, 'filter_site_diagnostics'));
        add_filter('wenpai_admin_ui_site_diagnostics', array(__CLASS__, 'filter_site_diagnostics'));
        add_filter('wpcy_service_status', array(__CLASS__, 'filter_service_status'), 10, 2);

        if (function_exists('add_action')) {
            add_action('admin_init', array(__CLASS__, 'register_plugin_links'), 5);
        }

        self::$initialized = true;
    }

    /**
     * Reset initialization flag for tests.
     *
     * @internal
     * @return void
     */
    public static function reset_for_tests(): void
    {
        self::$initialized = false;
    }

    /**
     * Register standardized WordPress Plugins list links via Wenpai_Admin_Shell.
     *
     * @return void
     */
    public static function register_plugin_links(): void
    {
        if (!defined('WPCOMMENTS_PLUGIN_FILE') || !class_exists('Wenpai_Admin_Shell', false)) {
            return;
        }

        $display = self::display();

        \Wenpai_Admin_Shell::register_plugin_links(
            WPCOMMENTS_PLUGIN_FILE,
            array(
                'slug'         => 'wpcomments',
                'menu_slug'    => self::SETTINGS_SLUG,
                'homepage_url' => $display['homepage_url'],
                'docs_url'     => $display['docs_url'],
                'support_url'  => $display['feedback_url'],
            )
        );
    }

    /**
     * Resolve brand display settings through `wenpai_plugin_display`.
     *
     * @return array{
     *     brand: string,
     *     plugin_name: string,
     *     menu_label: string,
     *     homepage_url: string,
     *     docs_url: string,
     *     feedback_url: string,
     *     whitelabel: bool
     * }
     */
    public static function display(): array
    {
        $defaults = array(
            'brand'        => __('文派评论', 'wpcomments'),
            'plugin_name'  => 'WPComments',
            'menu_label'   => __('文派评论', 'wpcomments'),
            'homepage_url' => 'https://wpcy.com/wpcomments',
            'docs_url'     => 'https://wpcy.com/document',
            'feedback_url' => 'https://wpcy.com/support',
            'whitelabel'   => false,
        );

        $filtered = function_exists('apply_filters')
            ? apply_filters('wenpai_plugin_display', $defaults, 'wpcomments') // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
            : $defaults;

        if (!is_array($filtered)) {
            $filtered = $defaults;
        }

        $merged = array_merge($defaults, $filtered);

        $brand       = is_string($merged['brand']) && '' !== trim($merged['brand']) ? trim($merged['brand']) : $defaults['brand'];
        $plugin_name = is_string($merged['plugin_name']) && '' !== trim($merged['plugin_name']) ? trim($merged['plugin_name']) : $defaults['plugin_name'];
        $menu_label  = is_string($merged['menu_label']) && '' !== trim($merged['menu_label']) ? trim($merged['menu_label']) : $brand;

        $constant_wl = (defined('WPCY_WHITELABEL') && (bool) constant('WPCY_WHITELABEL'))
            || (defined('WPCY_WHITELABEL_HIDE_LINKS') && (bool) constant('WPCY_WHITELABEL_HIDE_LINKS'));
        $brand_diff  = $brand !== $defaults['brand'];
        $whitelabel  = !empty($merged['whitelabel']) || !empty($merged['hide_links']) || $brand_diff || $constant_wl;

        $homepage_url = is_string($merged['homepage_url']) ? trim($merged['homepage_url']) : '';
        $docs_url     = is_string($merged['docs_url']) ? trim($merged['docs_url']) : '';
        $feedback_url = is_string($merged['feedback_url']) ? trim($merged['feedback_url']) : '';

        if ($whitelabel) {
            if ($homepage_url === $defaults['homepage_url']) {
                $homepage_url = '';
            }
            if ($docs_url === $defaults['docs_url']) {
                $docs_url = '';
            }
            if ($feedback_url === $defaults['feedback_url']) {
                $feedback_url = '';
            }
        }

        return array(
            'brand'        => $brand,
            'plugin_name'  => $plugin_name,
            'menu_label'   => $menu_label,
            'homepage_url' => $homepage_url,
            'docs_url'     => $docs_url,
            'feedback_url' => $feedback_url,
            'whitelabel'   => $whitelabel,
        );
    }

    /**
     * Build canonical URL for the WPComments site settings page.
     *
     * Uses `Wenpai_Admin_Menu::url()` so links stay valid whether standalone under
     * Settings or grouped under WenPai Leaf's top-level menu.
     *
     * @param array<string, string> $args Extra query args.
     * @return string
     */
    public static function settings_url(array $args = array()): string
    {
        if (class_exists('Wenpai_Admin_Menu', false) && function_exists('admin_url') && function_exists('add_query_arg')) {
            return (string) \Wenpai_Admin_Menu::url(self::SETTINGS_SLUG, $args);
        }

        $query = array_merge(array('page' => self::SETTINGS_SLUG), $args);
        if (function_exists('admin_url') && function_exists('add_query_arg')) {
            return (string) add_query_arg($query, admin_url('options-general.php'));
        }

        return 'options-general.php?' . http_build_query($query);
    }

    /**
     * Build canonical URL for the WPComments network settings page.
     *
     * @param array<string, string> $args Extra query args.
     * @return string
     */
    public static function network_settings_url(array $args = array()): string
    {
        $query = array_merge(array('page' => self::NETWORK_SETTINGS_SLUG), $args);
        if (function_exists('network_admin_url') && function_exists('add_query_arg')) {
            return (string) add_query_arg($query, network_admin_url('settings.php'));
        }

        return 'settings.php?' . http_build_query($query);
    }

    /**
     * Map of WPComments modular feature option keys to short display labels.
     *
     * @return array<string, string>
     */
    public static function module_catalog(): array
    {
        return array(
            'wpcomments_enable_validation'           => __('表单验证', 'wpcomments'),
            'wpcomments_enable_remove_website_field' => __('移除网址字段', 'wpcomments'),
            'wpcomments_enable_private_comments'     => __('私密评论', 'wpcomments'),
            'wpcomments_enable_comment_limiter'      => __('字符限制', 'wpcomments'),
            'wpcomments_enable_role_badge'           => __('角色徽章', 'wpcomments'),
            'wpcomments_enable_report_comments'      => __('评论举报', 'wpcomments'),
            'wpcomments_enable_delete_pending'       => __('清理待审', 'wpcomments'),
            'wpcomments_enable_frequently_replies'   => __('常用回复', 'wpcomments'),
            'wpcomments_enable_moderation_info'      => __('审核信息', 'wpcomments'),
            'wpcomments_enable_sticky_comments'      => __('置顶评论', 'wpcomments'),
            'wpcomments_enable_gongan_beian'         => __('公安备案辅助', 'wpcomments'),
            'wpcomments_enable_email_notification'   => __('邮件通知', 'wpcomments'),
        );
    }

    /**
     * Read effective setting value respecting multisite network governance.
     *
     * @param string $option  Option name.
     * @param mixed  $default Default value.
     * @return mixed
     */
    public static function effective_setting(string $option, $default = false)
    {
        if (class_exists(__NAMESPACE__ . '\\WPComments_Network_Settings')) {
            return WPComments_Network_Settings::get_effective_setting($option, $default);
        }

        return function_exists('get_option') ? get_option($option, $default) : $default;
    }

    /**
     * Summarize active WPComments mode and enabled modules.
     *
     * @return array{
     *     comments_disabled: bool,
     *     enabled_count: int,
     *     total_count: int,
     *     enabled_labels: string[],
     *     pending_count: int
     * }
     */
    public static function runtime_summary(): array
    {
        $comments_disabled = (bool) self::effective_setting('wpcomments_disable_comments', false);
        $catalog           = self::module_catalog();
        $enabled_labels    = array();

        foreach ($catalog as $option => $label) {
            if ((bool) self::effective_setting($option, false)) {
                $enabled_labels[] = $label;
            }
        }

        $pending_count = 0;
        if (!$comments_disabled && function_exists('wp_count_comments')) {
            $counts = wp_count_comments();
            if (is_object($counts) && isset($counts->moderated)) {
                $pending_count = absint($counts->moderated);
            }
        }

        return array(
            'comments_disabled' => $comments_disabled,
            'enabled_count'     => count($enabled_labels),
            'total_count'       => count($catalog),
            'enabled_labels'    => $enabled_labels,
            'pending_count'     => $pending_count,
        );
    }

    /**
     * Filter `wenpai_site_diagnostics` / `wenpai_admin_ui_site_diagnostics`:
     * report WPComments version and enabled module status to WenPai Leaf Help page (D-54).
     *
     * @param mixed $entries Existing diagnostic entries.
     * @return array<string|int, mixed>
     */
    public static function filter_site_diagnostics($entries): array
    {
        if (!is_array($entries)) {
            $entries = array();
        }

        $display = self::display();
        $summary = self::runtime_summary();

        if ($summary['comments_disabled']) {
            $status_text = __('已全站禁用评论', 'wpcomments');
        } elseif ($summary['enabled_count'] > 0) {
            $preview = array_slice($summary['enabled_labels'], 0, 3);
            $suffix  = $summary['enabled_count'] > 3 ? __('等', 'wpcomments') : '';
            $status_text = sprintf(
                /* translators: 1: enabled module count, 2: total module count, 3: sample module names, 4: optional suffix */
                __('%1$d/%2$d 模块启用（%3$s%4$s）', 'wpcomments'),
                $summary['enabled_count'],
                $summary['total_count'],
                implode('、', $preview),
                $suffix
            );
        } else {
            $status_text = sprintf(
                /* translators: %d: total module count */
                __('0/%d 模块启用', 'wpcomments'),
                $summary['total_count']
            );
        }

        $entries['wpcomments'] = array(
            'slug'        => 'wpcomments',
            'label'       => $display['brand'],
            'plugin_name' => $display['plugin_name'],
            'version'     => defined('WPCOMMENTS_VERSION') ? (string) WPCOMMENTS_VERSION : '',
            'summary'     => $status_text,
        );

        return $entries;
    }

    /**
     * Filter `wpcy_service_status`: populate `$status['noise']` for WPCY Services tab.
     *
     * @param mixed $status   Existing service status map.
     * @param mixed $settings Optional WPCY settings snapshot.
     * @return array<string, array<string, string>>
     */
    public static function filter_service_status($status, $settings = array()): array
    {
        unset($settings);
        if (!is_array($status)) {
            $status = array();
        }

        $summary     = self::runtime_summary();
        $manage_url  = self::settings_url(array('tab' => 'basic'));

        if ($summary['comments_disabled']) {
            $entry = array(
                'summary'      => __('已全站关闭评论系统与相关接口', 'wpcomments'),
                'pill'         => __('已禁用评论', 'wpcomments'),
                'state'        => 'ok',
                'action_label' => __('管理设置', 'wpcomments'),
                'action_url'   => $manage_url,
            );
        } elseif ($summary['enabled_count'] > 0) {
            $text = sprintf(
                /* translators: 1: enabled module count, 2: total module count */
                __('已启用 %1$d/%2$d 个治理模块', 'wpcomments'),
                $summary['enabled_count'],
                $summary['total_count']
            );
            if ($summary['pending_count'] > 0) {
                $text .= sprintf(
                    /* translators: %d: pending comments count */
                    __(' · %d 条待审核', 'wpcomments'),
                    $summary['pending_count']
                );
            }
            $entry = array(
                'summary'      => $text,
                'pill'         => __('运行中', 'wpcomments'),
                'state'        => 'ok',
                'action_label' => __('进入设置', 'wpcomments'),
                'action_url'   => $manage_url,
            );
        } else {
            $entry = array(
                'summary'      => __('评论系统正常运行，尚未开启增强模块', 'wpcomments'),
                'pill'         => __('待配置', 'wpcomments'),
                'state'        => 'warn',
                'action_label' => __('配置模块', 'wpcomments'),
                'action_url'   => $manage_url,
            );
        }

        $status['noise'] = $entry;
        return $status;
    }

    /**
     * Render a kit switch control, with a plain checkbox fallback if kit is absent.
     *
     * @param array<string, mixed> $args Switch args compatible with Wenpai_Admin_Settings::switch_html().
     * @return string
     */
    public static function switch_html(array $args): string
    {
        $disabled = !empty($args['disabled']);
        $id       = isset($args['id']) ? (string) $args['id'] : '';
        $name     = isset($args['name']) ? (string) $args['name'] : '';
        $checked  = !empty($args['checked']);
        $value    = isset($args['value']) ? (string) $args['value'] : '1';
        $off_val  = isset($args['off_value']) ? (string) $args['off_value'] : '0';

        // Do not emit hidden off_value when network-locked/disabled so locked fields are not clobbered.
        if (class_exists('Wenpai_Admin_Settings', false)) {
            $sw_args = array(
                'id'        => $id,
                'name'      => $disabled ? '' : $name,
                'checked'   => $checked,
                'disabled'  => $disabled,
                'value'     => $value,
                'off_value' => $off_val,
                'on'        => isset($args['on']) ? (string) $args['on'] : '',
                'off'       => isset($args['off']) ? (string) $args['off'] : '',
            );
            $html = \Wenpai_Admin_Settings::switch_html($sw_args);
            if ($disabled) {
                $html = str_replace('<input type="checkbox"', '<input type="checkbox" data-network-locked="1"', $html);
            }
            return $html;
        }

        $out = '';
        if (!$disabled && '' !== $name) {
            $out .= '<input type="hidden" name="' . esc_attr($name) . '" value="' . esc_attr($off_val) . '">';
        }
        $out .= '<input type="checkbox" id="' . esc_attr($id) . '"'
            . (!$disabled && '' !== $name ? ' name="' . esc_attr($name) . '"' : '')
            . ' value="' . esc_attr($value) . '"'
            . checked($checked, true, false)
            . disabled($disabled, true, false)
            . ($disabled ? ' data-network-locked="1"' : '')
            . '>';
        return $out;
    }

    /**
     * Render a kit two-column field row (.wenpai-field.field.wenpai-field--row) without form-table.
     *
     * @param array{
     *     id?: string,
     *     label: string,
     *     control_html: string,
     *     tip?: string,
     *     desc?: string,
     *     row_id?: string,
     *     hidden?: bool,
     *     type?: string
     * } $args Field row arguments.
     * @return string
     */
    public static function field_row_html(array $args): string
    {
        $fid      = isset($args['id']) ? (string) $args['id'] : '';
        $label    = isset($args['label']) ? (string) $args['label'] : '';
        $control  = isset($args['control_html']) ? (string) $args['control_html'] : '';
        $tip      = isset($args['tip']) ? (string) $args['tip'] : '';
        $desc     = isset($args['desc']) ? (string) $args['desc'] : '';
        $row_id   = isset($args['row_id']) ? (string) $args['row_id'] : '';
        $hidden   = !empty($args['hidden']);
        $type     = isset($args['type']) ? sanitize_key((string) $args['type']) : 'text';

        $tip_html = '';
        if ('' !== $tip && class_exists('Wenpai_Admin_UI', false)) {
            $tip_html = \Wenpai_Admin_UI::tip_html(
                array(
                    'text'  => $tip,
                    'label' => sprintf(
                        /* translators: %s: setting field label */
                        __('查看「%s」说明', 'wpcomments'),
                        $label
                    ),
                )
            );
        }

        $cls = 'wenpai-field wenpai-field--' . $type . ' field wenpai-field--row';
        if ('' === $desc) {
            $cls .= ' wenpai-field--center';
        }

        $attrs = '';
        if ('' !== $row_id) {
            $attrs .= ' id="' . esc_attr($row_id) . '"';
        }
        if ($hidden) {
            $attrs .= ' hidden';
        }

        $label_html = '' !== $fid
            ? '<label class="wenpai-field__label" for="' . esc_attr($fid) . '">' . esc_html($label) . '</label>'
            : '<span class="wenpai-field__label">' . esc_html($label) . '</span>';

        $desc_html = '' !== $desc
            ? '<p class="wenpai-field__desc">' . esc_html($desc) . '</p>'
            : '';

        return '<div class="' . esc_attr($cls) . '"' . $attrs . '>'
            . '<div class="field-label">' . $label_html . $tip_html . '</div>'
            . '<div class="field-ctl">' . $control . $desc_html . '</div>'
            . '</div>';
    }
}
