<?php
/**
 * WPComments Settings Class
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WPComments Site Settings Page (wenpai-admin-ui 4.0 Shell).
 */
class WPComments_Settings
{
    /**
     * Settings tabs metadata.
     *
     * @var array<string, array{title: string, description: string, icon: string}>
     */
    private $tabs = array();

    /**
     * Legacy aggregate option group.
     *
     * @var string
     */
    private $option_group = 'wpcomments_settings';

    /**
     * Per-tab option groups.
     *
     * @var string
     */
    private $group_basic = 'wpcomments_settings_basic';

    /**
     * @var string
     */
    private $group_features = 'wpcomments_settings_features';

    /**
     * @var string
     */
    private $group_management = 'wpcomments_settings_management';

    /**
     * @var string
     */
    private $group_notifications = 'wpcomments_settings_notifications';

    /**
     * Settings page slug.
     *
     * @var string
     */
    private $page_slug = 'wpcomments-settings';

    /**
     * Constructor.
     */
    public function __construct()
    {
        // 多站点网络强制接管时，隐藏子站点设置页，避免误操作。
        if (is_multisite() && (bool) get_site_option('wpcomments_network_enforce', 0)) {
            return;
        }

        $this->init_tabs();
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_init', array($this, 'handle_form_submission'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('update_option_wpcomments_enable_role_badge', array($this, 'handle_setting_update'));
        add_action('update_option_wpcomments_enable_delete_pending', array($this, 'handle_setting_update'));
        add_action('update_option_wpcomments_enable_validation', array($this, 'handle_setting_update'));
        add_action('update_option_wpcomments_enable_gongan_beian', array($this, 'handle_setting_update'));
    }

    /**
     * Initialize top-bar tabs.
     *
     * @return void
     */
    private function init_tabs(): void
    {
        $this->tabs = array(
            'basic'         => array(
                'title'       => __('基础设置', 'wpcomments'),
                'description' => __('控制站点评论开关、表单校验、私密评论与字数限制。', 'wpcomments'),
                'icon'        => 'settings',
            ),
            'features'      => array(
                'title'       => __('功能增强', 'wpcomments'),
                'description' => __('配置评论者角色徽章与不当评论举报规则。', 'wpcomments'),
                'icon'        => 'sparkle',
            ),
            'management'    => array(
                'title'       => __('管理工具', 'wpcomments'),
                'description' => __('按需开启常用回复、待审清理、审核信息、置顶评论与合规辅助。', 'wpcomments'),
                'icon'        => 'tools',
            ),
            'notifications' => array(
                'title'       => __('通知设置', 'wpcomments'),
                'description' => __('管理新评论管理员提醒、评论回复订阅与发件信息。', 'wpcomments'),
                'icon'        => 'feedback',
            ),
            'advanced'      => array(
                'title'       => __('高级设置', 'wpcomments'),
                'description' => __('查看当前运行状态与卸载数据清理策略。', 'wpcomments'),
                'icon'        => 'equalizer',
            ),
        );
    }

    /**
     * Register admin menu via Wenpai_Admin_Menu (supports WPCY suite grouping).
     *
     * @return void
     */
    public function add_admin_menu(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $display = WPComments_Suite_Integration::display();

        if (class_exists('Wenpai_Admin_Menu', false)) {
            \Wenpai_Admin_Menu::register(
                array(
                    'slug'       => $this->page_slug,
                    'label'      => $display['menu_label'],
                    'title'      => $display['brand'],
                    'capability' => 'manage_options',
                    'render'     => array($this, 'render_settings_page'),
                )
            );
            return;
        }

        add_options_page(
            $display['brand'],
            $display['menu_label'],
            'manage_options',
            $this->page_slug,
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register WordPress Settings API options (keys preserved verbatim).
     *
     * @return void
     */
    public function register_settings(): void
    {
        $settings_basic = array(
            'wpcomments_disable_comments',
            'wpcomments_enable_validation',
            'wpcomments_enable_remove_website_field',
            'wpcomments_enable_private_comments',
            'wpcomments_enable_comment_limiter',
        );
        foreach ($settings_basic as $setting) {
            register_setting(
                $this->group_basic,
                $setting,
                array(
                    'type'              => 'boolean',
                    'sanitize_callback' => array($this, 'sanitize_checkbox'),
                    'default'           => false,
                )
            );
        }

        register_setting(
            $this->group_basic,
            'wpcomments_private_comment_options',
            array(
                'type'              => 'array',
                'sanitize_callback' => array($this, 'sanitize_private_comment_options'),
                'default'           => array(
                    'default_checked' => false,
                    'label_text'      => __('Keep this comment private (visible to site owners only)', 'wpcomments'),
                ),
            )
        );
        register_setting(
            $this->group_basic,
            'wpcomments_comment_limiter_options',
            array(
                'type'              => 'array',
                'sanitize_callback' => array($this, 'sanitize_limiter_options'),
                'default'           => array(
                    'maximum_characters'   => 1000,
                    'maximum_message'      => __('Your comment exceeds the maximum limit allowed. Please try to reduce it.', 'wpcomments'),
                    'minimum_characters'   => 20,
                    'minimum_message'      => __('Your comment is below the minimum allowed limit. Please try to be more expressive.', 'wpcomments'),
                    'enable_admin_feature' => 'no',
                ),
            )
        );

        $settings_features = array(
            'wpcomments_enable_role_badge',
            'wpcomments_enable_report_comments',
        );
        foreach ($settings_features as $setting) {
            register_setting(
                $this->group_features,
                $setting,
                array(
                    'type'              => 'boolean',
                    'sanitize_callback' => array($this, 'sanitize_checkbox'),
                    'default'           => false,
                )
            );
        }
        register_setting(
            $this->group_features,
            'wpcomments_report_threshold',
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
                'default'           => 3,
            )
        );
        register_setting(
            $this->group_features,
            'wpcomments_report_privacy_notice',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => __('举报将记录必要信息用于防刷与审核，数据保留 {days} 天。', 'wpcomments'),
            )
        );
        register_setting(
            $this->group_features,
            'wpcomments_report_logged_in_only',
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array($this, 'sanitize_checkbox'),
                'default'           => false,
            )
        );
        register_setting(
            $this->group_features,
            'wpcomments_report_min_interval',
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
                'default'           => 10,
            )
        );
        register_setting(
            $this->group_features,
            'wpcomments_report_retention_days',
            array(
                'type'              => 'integer',
                'sanitize_callback' => 'absint',
                'default'           => 90,
            )
        );

        $settings_management = array(
            'wpcomments_enable_delete_pending',
            'wpcomments_enable_frequently_replies',
            'wpcomments_enable_moderation_info',
            'wpcomments_enable_sticky_comments',
            'wpcomments_enable_gongan_beian',
        );
        foreach ($settings_management as $setting) {
            register_setting(
                $this->group_management,
                $setting,
                array(
                    'type'              => 'boolean',
                    'sanitize_callback' => array($this, 'sanitize_checkbox'),
                    'default'           => false,
                )
            );
        }

        register_setting(
            $this->group_notifications,
            'wpcomments_enable_email_notification',
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array($this, 'sanitize_checkbox'),
                'default'           => false,
            )
        );
    }

    /**
     * Sanitize checkbox option.
     *
     * @param mixed $value Submitted value.
     * @return int
     */
    public function sanitize_checkbox($value): int
    {
        return !empty($value) ? 1 : 0;
    }

    /**
     * Sanitize private comment options.
     *
     * @param mixed $options Raw options array.
     * @return array<string, mixed>
     */
    public function sanitize_private_comment_options($options): array
    {
        $options = is_array($options) ? $options : array();
        return array(
            'default_checked' => !empty($options['default_checked']) ? 1 : 0,
            'label_text'      => sanitize_text_field($options['label_text'] ?? ''),
        );
    }

    /**
     * Sanitize character limiter options.
     *
     * @param mixed $options Raw options array.
     * @return array<string, mixed>
     */
    public function sanitize_limiter_options($options): array
    {
        $options   = is_array($options) ? $options : array();
        $sanitized = array(
            'maximum_characters'   => absint($options['maximum_characters'] ?? 1000),
            'minimum_characters'   => absint($options['minimum_characters'] ?? 20),
            'maximum_message'      => sanitize_text_field($options['maximum_message'] ?? ''),
            'minimum_message'      => sanitize_text_field($options['minimum_message'] ?? ''),
            'enable_admin_feature' => in_array($options['enable_admin_feature'] ?? 'no', array('yes', 'no'), true) ? $options['enable_admin_feature'] : 'no',
        );

        if ($sanitized['maximum_characters'] <= $sanitized['minimum_characters']) {
            add_settings_error(
                'wpcomments_settings',
                'invalid_limiter_values',
                __('最大字符数必须大于最小字符数。', 'wpcomments')
            );
            $prev = get_option('wpcomments_comment_limiter_options', array());
            return is_array($prev) ? $prev : $sanitized;
        }

        return $sanitized;
    }

    /**
     * Handle POST submissions for non-options.php tabs.
     *
     * @return void
     */
    public function handle_form_submission(): void
    {
        // WordPress Settings API (options.php) 提交时交由核心处理。
        if (isset($_POST['option_page']) && in_array(
            sanitize_key(wp_unslash((string) $_POST['option_page'])),
            array(
                $this->group_basic,
                $this->group_features,
                $this->group_management,
                $this->group_notifications,
                $this->option_group,
            ),
            true
        )) {
            return;
        }

        if (
            !isset($_POST['wpcomments_basic_nonce'])
            && !isset($_POST['wpcomments_features_nonce'])
            && !isset($_POST['wpcomments_management_nonce'])
            && !isset($_POST['wpcomments_notifications_nonce'])
            && !isset($_POST['wpcomments_email_nonce'])
            && !isset($_POST['wpcomments_advanced_nonce'])
        ) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('您没有足够权限访问此页面。', 'wpcomments'));
        }

        $tab = 'basic';
        if (isset($_POST['wpcomments_basic_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_basic_nonce'])), 'wpcomments_basic_action')) {
            $tab = 'basic';
        } elseif (isset($_POST['wpcomments_features_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_features_nonce'])), 'wpcomments_features_action')) {
            $tab = 'features';
        } elseif (isset($_POST['wpcomments_management_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_management_nonce'])), 'wpcomments_management_nonce')) {
            $tab = 'management';
        } elseif (isset($_POST['wpcomments_notifications_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_notifications_nonce'])), 'wpcomments_notifications_nonce')) {
            $tab = 'notifications';
        } elseif (isset($_POST['wpcomments_email_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_email_nonce'])), 'wpcomments_email_settings')) {
            $tab = 'notifications';
        } elseif (isset($_POST['wpcomments_advanced_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_advanced_nonce'])), 'wpcomments_advanced_nonce')) {
            $tab = 'advanced';
        } else {
            wp_die(esc_html__('安全校验未通过，请刷新页面后重试。', 'wpcomments'));
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitized inside per-tab handlers below.
        $request = wp_unslash($_POST);

        switch ($tab) {
            case 'basic':
                $this->save_basic_settings($request);
                break;
            case 'features':
                $this->save_features_settings($request);
                break;
            case 'management':
                $this->save_management_settings($request);
                break;
            case 'notifications':
                $this->save_notifications_settings($request);
                break;
            case 'advanced':
                $this->save_advanced_settings($request);
                break;
        }

        wp_safe_redirect(
            WPComments_Suite_Integration::settings_url(
                array(
                    'tab'              => $tab,
                    'settings-updated' => 'true',
                )
            )
        );
        exit;
    }

    /**
     * Save basic tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_basic_settings(array $request): void
    {
        $bool_keys = array(
            'wpcomments_disable_comments',
            'wpcomments_enable_validation',
            'wpcomments_enable_remove_website_field',
            'wpcomments_enable_private_comments',
            'wpcomments_enable_comment_limiter',
        );
        foreach ($bool_keys as $key) {
            if (!$this->is_option_network_locked($key)) {
                update_option($key, !empty($request[$key]) ? 1 : 0);
            }
        }

        if (isset($request['wpcomments_private_comment_options']) && is_array($request['wpcomments_private_comment_options'])) {
            update_option(
                'wpcomments_private_comment_options',
                $this->sanitize_private_comment_options($request['wpcomments_private_comment_options'])
            );
        }

        if (isset($request['wpcomments_comment_limiter_options']) && is_array($request['wpcomments_comment_limiter_options'])) {
            update_option(
                'wpcomments_comment_limiter_options',
                $this->sanitize_limiter_options($request['wpcomments_comment_limiter_options'])
            );
        }
    }

    /**
     * Save features tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_features_settings(array $request): void
    {
        if (!$this->is_option_network_locked('wpcomments_enable_role_badge')) {
            update_option('wpcomments_enable_role_badge', !empty($request['wpcomments_enable_role_badge']) ? 1 : 0);
        }
        if (!$this->is_option_network_locked('wpcomments_enable_report_comments')) {
            update_option('wpcomments_enable_report_comments', !empty($request['wpcomments_enable_report_comments']) ? 1 : 0);
        }

        if (isset($request['wpcomments_report_threshold'])) {
            $threshold = absint($request['wpcomments_report_threshold']);
            update_option('wpcomments_report_threshold', $threshold < 1 ? 3 : min(50, $threshold));
        }
        if (!$this->is_option_network_locked('wpcomments_report_logged_in_only')) {
            update_option('wpcomments_report_logged_in_only', !empty($request['wpcomments_report_logged_in_only']) ? 1 : 0);
        }
        if (!$this->is_option_network_locked('wpcomments_report_min_interval') && isset($request['wpcomments_report_min_interval'])) {
            update_option('wpcomments_report_min_interval', min(1440, absint($request['wpcomments_report_min_interval'])));
        }
        if (!$this->is_option_network_locked('wpcomments_report_retention_days') && isset($request['wpcomments_report_retention_days'])) {
            update_option('wpcomments_report_retention_days', max(1, min(3650, absint($request['wpcomments_report_retention_days']))));
        }
        if (!$this->is_option_network_locked('wpcomments_report_privacy_notice') && isset($request['wpcomments_report_privacy_notice'])) {
            update_option('wpcomments_report_privacy_notice', sanitize_text_field((string) $request['wpcomments_report_privacy_notice']));
        }
    }

    /**
     * Save management tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_management_settings(array $request): void
    {
        $keys = array(
            'wpcomments_enable_delete_pending',
            'wpcomments_enable_frequently_replies',
            'wpcomments_enable_moderation_info',
            'wpcomments_enable_sticky_comments',
            'wpcomments_enable_gongan_beian',
        );
        foreach ($keys as $key) {
            if (!$this->is_option_network_locked($key)) {
                update_option($key, !empty($request[$key]) ? 1 : 0);
            }
        }
    }

    /**
     * Save notifications tab settings (master switch + email notification detail options).
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_notifications_settings(array $request): void
    {
        if (array_key_exists('wpcomments_enable_email_notification', $request) && !$this->is_option_network_locked('wpcomments_enable_email_notification')) {
            update_option('wpcomments_enable_email_notification', !empty($request['wpcomments_enable_email_notification']) ? 1 : 0);
        }

        if (isset($request['wpcomments_email_nonce'])) {
            $email_settings = array(
                'wpcomments_email_admin_notification' => !empty($request['wpcomments_email_admin_notification']) ? 1 : 0,
                'wpcomments_email_admin_email'        => isset($request['wpcomments_email_admin_email']) ? sanitize_email((string) $request['wpcomments_email_admin_email']) : '',
                'wpcomments_email_default_subscribe'  => !empty($request['wpcomments_email_default_subscribe']) ? 1 : 0,
                'wpcomments_email_gdpr_enabled'       => !empty($request['wpcomments_email_gdpr_enabled']) ? 1 : 0,
                'wpcomments_email_privacy_url'        => isset($request['wpcomments_email_privacy_url']) ? esc_url_raw((string) $request['wpcomments_email_privacy_url']) : '',
                'wpcomments_email_from_email'         => isset($request['wpcomments_email_from_email']) ? sanitize_email((string) $request['wpcomments_email_from_email']) : '',
                'wpcomments_email_from_name'          => isset($request['wpcomments_email_from_name']) ? sanitize_text_field((string) $request['wpcomments_email_from_name']) : '',
                'wpcomments_email_subject_type'       => isset($request['wpcomments_email_subject_type']) && 'custom' === sanitize_key((string) $request['wpcomments_email_subject_type']) ? 'custom' : 'default',
                'wpcomments_email_custom_subject'     => isset($request['wpcomments_email_custom_subject']) ? sanitize_text_field((string) $request['wpcomments_email_custom_subject']) : '',
            );
            foreach ($email_settings as $key => $value) {
                update_option($key, $value);
            }
        }
    }

    /**
     * Save advanced tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_advanced_settings(array $request): void
    {
        if (is_multisite()) {
            return;
        }
        update_option('wpcomments_delete_data_on_uninstall', !empty($request['wpcomments_delete_data_on_uninstall']) ? 1 : 0);
    }

    /**
     * Render settings page inside Wenpai_Admin_Shell (kit v0.15.0).
     *
     * @return void
     */
    public function render_settings_page(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('您没有足够权限访问此页面。', 'wpcomments'));
        }

        $active_tab = sanitize_key((string) filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW));
        if ('' === $active_tab || (!isset($this->tabs[$active_tab]) && 'help' !== $active_tab)) {
            $active_tab = 'basic';
        }

        $display    = WPComments_Suite_Integration::display();
        $whitelabel = !empty($display['whitelabel']);
        $kit_icon   = static function (string $name): string {
            return class_exists('Wenpai_Admin_Icons', false) ? \Wenpai_Admin_Icons::svg($name) : '';
        };

        $shell_tabs = array();
        foreach ($this->tabs as $tab_id => $tab_info) {
            $shell_tabs[] = array(
                'id'        => $tab_id,
                'label'     => $tab_info['title'],
                'url'       => WPComments_Suite_Integration::settings_url(array('tab' => $tab_id)),
                'icon_html' => $kit_icon($tab_info['icon']),
            );
        }

        $shell_args = array(
            'slug'           => 'wpcomments',
            'name'           => $display['brand'],
            'mark_html'      => $kit_icon('feedback'),
            'home_url'       => WPComments_Suite_Integration::settings_url(array('tab' => 'basic')),
            'current'        => $active_tab,
            'row_icon_style' => 'bare',
            'tabs'           => $shell_tabs,
            'help_url'       => WPComments_Suite_Integration::settings_url(array('tab' => 'help')),
            'help_label'     => __('帮助', 'wpcomments'),
            'help_icon_html' => $kit_icon('help'),
            'new_tab_label'  => __('（在新标签页打开）', 'wpcomments'),
        );

        if ('' !== $display['feedback_url']) {
            $shell_args['feedback_url']       = $display['feedback_url'];
            $shell_args['feedback_label']     = __('反馈', 'wpcomments');
            $shell_args['feedback_icon_html'] = $kit_icon('feedback');
        }

        if (class_exists('Wenpai_Admin_Shell', false)) {
            \Wenpai_Admin_Shell::open($shell_args);
        } else {
            echo '<div class="wenpai-app"><main class="wenpai-main wenpai-wrap">';
        }

        $this->render_page_header($active_tab);
        $this->render_page_notices($active_tab);
        $this->render_tab_content($active_tab);

        if (class_exists('Wenpai_Admin_Shell', false)) {
            \Wenpai_Admin_Shell::close(
                array(
                    'version'       => $whitelabel
                        ? $display['brand'] . ' ' . WPCOMMENTS_VERSION
                        : $display['plugin_name'] . ' ' . WPCOMMENTS_VERSION,
                    'doc_url'       => $display['docs_url'],
                    'doc_label'     => __('使用文档', 'wpcomments'),
                    'new_tab_label' => __('（在新标签页打开）', 'wpcomments'),
                    'whitelabel'    => $whitelabel,
                )
            );
        } else {
            echo '</main></div>';
        }
    }

    /**
     * Render page head for active tab.
     *
     * @param string $active_tab Active tab slug.
     * @return void
     */
    private function render_page_header(string $active_tab): void
    {
        if ('help' === $active_tab) {
            $title = __('帮助与支持', 'wpcomments');
            $lede  = '';
            $aside = class_exists('Wenpai_Admin_UI', false)
                ? \Wenpai_Admin_UI::button_html(
                    array(
                        'label'   => __('返回设置', 'wpcomments'),
                        'href'    => WPComments_Suite_Integration::settings_url(array('tab' => 'basic')),
                        'variant' => 'secondary',
                    )
                )
                : '';
        } else {
            $title = $this->tabs[$active_tab]['title'] ?? __('基础设置', 'wpcomments');
            $lede  = $this->tabs[$active_tab]['description'] ?? '';
            $aside = '';
        }

        if (class_exists('Wenpai_Admin_Shell', false)) {
            \Wenpai_Admin_Shell::page_head($title, $lede, $aside);
            return;
        }

        echo '<div class="wenpai-page-head"><div><h1 class="wenpai-h1">' . esc_html($title) . '</h1>';
        if ('' !== $lede) {
            echo '<p class="wenpai-lede">' . esc_html($lede) . '</p>';
        }
        echo '</div></div>';
    }

    /**
     * Render save notices, validation errors, disabled-comments banner, and multisite lock notice.
     *
     * @param string $active_tab Active tab slug.
     * @return void
     */
    private function render_page_notices(string $active_tab): void
    {
        if (!class_exists('Wenpai_Admin_UI', false)) {
            return;
        }

        $updated = sanitize_key((string) filter_input(INPUT_GET, 'settings-updated', FILTER_UNSAFE_RAW));
        if ('true' === $updated || '1' === $updated) {
            \Wenpai_Admin_UI::notice(
                array(
                    'level' => 'ok',
                    'text'  => __('设置已保存。', 'wpcomments'),
                    'fade'  => true,
                )
            );
        }

        if (function_exists('get_settings_errors')) {
            foreach (get_settings_errors('wpcomments_settings') as $err) {
                if (!empty($err['message'])) {
                    \Wenpai_Admin_UI::notice(
                        array(
                            'level' => 'error' === ($err['type'] ?? '') ? 'bad' : 'info',
                            'text'  => wp_strip_all_tags((string) $err['message']),
                        )
                    );
                }
            }
        }

        if ('help' === $active_tab) {
            return;
        }

        $comments_disabled = (bool) WPComments_Suite_Integration::effective_setting('wpcomments_disable_comments', false);
        if ($comments_disabled) {
            \Wenpai_Admin_UI::notice(
                array(
                    'level' => 'warn',
                    'text'  => __('当前已完全禁用本站评论系统，其余评论增强模块暂不生效。如需恢复，请在「基础设置」关闭禁用开关。', 'wpcomments'),
                )
            );
        }

        if (is_multisite() && (bool) get_site_option('wpcomments_network_enabled', 1)) {
            $controlled = $this->get_network_controlled_options();
            if (!empty($controlled)) {
                \Wenpai_Admin_UI::notice(
                    array(
                        'level' => 'info',
                        'text'  => sprintf(
                            /* translators: %d: number of network-locked options */
                            __('多站点网络管理员已锁定 %d 项评论配置，对应开关在当前站点为只读状态。', 'wpcomments'),
                            count($controlled)
                        ),
                    )
                );
            }
        }
    }

    /**
     * Dispatch active tab renderer.
     *
     * @param string $tab_key Active tab id.
     * @return void
     */
    private function render_tab_content(string $tab_key): void
    {
        switch ($tab_key) {
            case 'basic':
                $this->render_basic_tab();
                break;
            case 'features':
                $this->render_features_tab();
                break;
            case 'management':
                $this->render_management_tab();
                break;
            case 'notifications':
                $this->render_notifications_tab();
                break;
            case 'advanced':
                $this->render_advanced_tab();
                break;
            case 'help':
                $this->render_help_tab();
                break;
        }
    }

    /**
     * Render a toggle row using Wenpai_Admin_UI::row() + Wenpai_Admin_Settings::switch_html().
     *
     * @param string $option_name Option key.
     * @param string $title       Row title.
     * @param string $tip         On-demand tooltip explanation (D-51).
     * @param string $icon        Kit icon name.
     * @param string $desc        Optional permanent description (only for warnings/locks/links).
     * @param string $extra_html  Optional extra action HTML beside the switch.
     * @return void
     */
    private function render_toggle_row(
        string $option_name,
        string $title,
        string $tip = '',
        string $icon = 'settings',
        string $desc = '',
        string $extra_html = ''
    ): void {
        $locked  = $this->is_option_network_locked($option_name);
        $checked = (bool) WPComments_Suite_Integration::effective_setting($option_name, get_option($option_name, false));

        if ($locked) {
            $lock_note = __('由多站点网络管理员统一控制', 'wpcomments');
            $desc      = '' !== $desc ? $desc . ' · ' . $lock_note : $lock_note;
        }

        $control_html = $extra_html . WPComments_Suite_Integration::switch_html(
            array(
                'id'       => 'wpcomments-' . sanitize_key($option_name),
                'name'     => $option_name,
                'checked'  => $checked,
                'disabled' => $locked,
            )
        );

        if (class_exists('Wenpai_Admin_UI', false)) {
            $row_args = array(
                'icon'         => $icon,
                'title'        => $title,
                'control_html' => $control_html,
            );
            if ('' !== $tip) {
                $row_args['tip'] = $tip;
            }
            if ('' !== $desc) {
                $row_args['desc'] = $desc;
            }
            \Wenpai_Admin_UI::row($row_args);
            return;
        }

        echo '<div class="wpcomments-fallback-row"><label>' . esc_html($title) . '</label>' . $control_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in switch_html().
    }

    /**
     * Render Basic tab.
     *
     * @return void
     */
    private function render_basic_tab(): void
    {
        $comments_disabled = (bool) WPComments_Suite_Integration::effective_setting('wpcomments_disable_comments', false);
        $private_enabled   = !$comments_disabled && (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_private_comments', false);
        $limiter_enabled   = !$comments_disabled && (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_comment_limiter', false);

        $private_options = get_option('wpcomments_private_comment_options', array());
        if (!is_array($private_options)) {
            $private_options = array();
        }
        $limiter_options = get_option('wpcomments_comment_limiter_options', array());
        if (!is_array($limiter_options)) {
            $limiter_options = array();
        }
        ?>
        <form method="post" action="options.php" id="wpcomments-basic-form" class="wenpai-stack">
            <?php settings_fields($this->group_basic); ?>
            <?php wp_referer_field(); ?>

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('核心开关', 'wpcomments'),
                        'icon'  => 'settings',
                        'tight' => true,
                    )
                );
            }
            $this->render_toggle_row(
                'wpcomments_disable_comments',
                __('完全禁用评论功能', 'wpcomments'),
                __('同时隐藏前台评论区、后台评论菜单，并关闭评论 REST API 与 XML-RPC 写入接口。', 'wpcomments'),
                'shield-check',
                __('开启后将关闭全站评论入口，已有评论数据不会被删除。', 'wpcomments')
            );
            $this->render_toggle_row(
                'wpcomments_enable_validation',
                __('评论表单前端验证', 'wpcomments'),
                __('提交前校验必填项与邮箱格式，并拦截包含外链的垃圾提交。', 'wpcomments'),
                'check'
            );
            $this->render_toggle_row(
                'wpcomments_enable_remove_website_field',
                __('移除网站链接字段', 'wpcomments'),
                __('隐藏默认评论表单中的「站点」URL 输入框，减少垃圾外链。', 'wpcomments'),
                'link'
            );
            $this->render_toggle_row(
                'wpcomments_enable_private_comments',
                __('私密评论', 'wpcomments'),
                __('访客可勾选将评论设为私密，仅站点管理员与编辑可见，不对公开访客展示。', 'wpcomments'),
                'eye'
            );
            $this->render_toggle_row(
                'wpcomments_enable_comment_limiter',
                __('评论字符限制', 'wpcomments'),
                __('约束单条评论的最少与最多字符数，避免无意义灌水或超长刷屏。', 'wpcomments'),
                'equalizer'
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            ?>

            <div id="wpcomments-private-options-card"<?php echo $private_enabled ? '' : ' hidden'; ?>>
                <?php
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_open(
                        array(
                            'title' => __('私密评论参数', 'wpcomments'),
                            'icon'  => 'eye',
                        )
                    );
                }
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-private-default-checked',
                        'label'        => __('默认勾选私密选项', 'wpcomments'),
                        'tip'          => __('开启后，评论表单中的私密评论复选框默认处于勾选状态。', 'wpcomments'),
                        'type'         => 'toggle',
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'      => 'wpcomments-private-default-checked',
                                'name'    => 'wpcomments_private_comment_options[default_checked]',
                                'checked' => !empty($private_options['default_checked']),
                            )
                        ),
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-private-label-text',
                        'label'        => __('复选框标签文案', 'wpcomments'),
                        'tip'          => __('显示在前台评论表单私密复选框旁的提示文案。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-private-label-text" name="wpcomments_private_comment_options[label_text]" value="' . esc_attr((string) ($private_options['label_text'] ?? __('Keep this comment private (visible to site owners only)', 'wpcomments'))) . '">',
                    )
                );
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_close();
                }
                ?>
            </div>

            <div id="wpcomments-limiter-options-card"<?php echo $limiter_enabled ? '' : ' hidden'; ?>>
                <?php
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_open(
                        array(
                            'title' => __('字符限制参数', 'wpcomments'),
                            'icon'  => 'equalizer',
                        )
                    );
                }
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-limiter-min',
                        'label'        => __('最小字符数', 'wpcomments'),
                        'tip'          => __('单条评论允许提交的最少字符数（范围 1 至 500）。', 'wpcomments'),
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-limiter-min" name="wpcomments_comment_limiter_options[minimum_characters]" value="' . esc_attr((string) ($limiter_options['minimum_characters'] ?? 20)) . '" min="1" max="500">',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-limiter-max',
                        'label'        => __('最大字符数', 'wpcomments'),
                        'tip'          => __('单条评论允许提交的最多字符数（范围 50 至 5000，须大于最小值）。', 'wpcomments'),
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-limiter-max" name="wpcomments_comment_limiter_options[maximum_characters]" value="' . esc_attr((string) ($limiter_options['maximum_characters'] ?? 1000)) . '" min="50" max="5000">',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-limiter-min-msg',
                        'label'        => __('字数不足提示', 'wpcomments'),
                        'tip'          => __('评论字数低于最小字符数时展示给访客的提示文案。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-limiter-min-msg" name="wpcomments_comment_limiter_options[minimum_message]" value="' . esc_attr((string) ($limiter_options['minimum_message'] ?? __('Your comment is below the minimum allowed limit. Please try to be more expressive.', 'wpcomments'))) . '">',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-limiter-max-msg',
                        'label'        => __('字数超限提示', 'wpcomments'),
                        'tip'          => __('评论字数超过最大字符数时展示给访客的提示文案。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-limiter-max-msg" name="wpcomments_comment_limiter_options[maximum_message]" value="' . esc_attr((string) ($limiter_options['maximum_message'] ?? __('Your comment exceeds the maximum limit allowed. Please try to reduce it.', 'wpcomments'))) . '">',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-limiter-admin-exempt',
                        'label'        => __('管理员豁免限制', 'wpcomments'),
                        'tip'          => __('开启后，站点管理员发表回复时不受字符数上下限约束。', 'wpcomments'),
                        'type'         => 'toggle',
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'        => 'wpcomments-limiter-admin-exempt',
                                'name'      => 'wpcomments_comment_limiter_options[enable_admin_feature]',
                                'checked'   => 'yes' === ($limiter_options['enable_admin_feature'] ?? 'no'),
                                'value'     => 'yes',
                                'off_value' => 'no',
                            )
                        ),
                    )
                );
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_close();
                }
                ?>
            </div>

            <?php $this->render_form_submit_bar(); ?>
        </form>
        <?php
    }

    /**
     * Render Features tab.
     *
     * @return void
     */
    private function render_features_tab(): void
    {
        $report_enabled = (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_report_comments', false);

        $val_threshold    = absint(get_option('wpcomments_report_threshold', 3));
        $val_privacy      = (string) WPComments_Suite_Integration::effective_setting(
            'wpcomments_report_privacy_notice',
            get_option('wpcomments_report_privacy_notice', __('举报将记录必要信息用于防刷与审核，数据保留 {days} 天。', 'wpcomments'))
        );
        $val_logged_in    = (bool) WPComments_Suite_Integration::effective_setting('wpcomments_report_logged_in_only', get_option('wpcomments_report_logged_in_only', 0));
        $val_min_interval = (int) WPComments_Suite_Integration::effective_setting('wpcomments_report_min_interval', get_option('wpcomments_report_min_interval', 10));
        $val_retention    = (int) WPComments_Suite_Integration::effective_setting('wpcomments_report_retention_days', get_option('wpcomments_report_retention_days', 90));

        $locked_logged_in    = $this->is_option_network_locked('wpcomments_report_logged_in_only');
        $locked_min_interval = $this->is_option_network_locked('wpcomments_report_min_interval');
        $locked_retention    = $this->is_option_network_locked('wpcomments_report_retention_days');
        $locked_privacy      = $this->is_option_network_locked('wpcomments_report_privacy_notice');

        $reports_btn = ($report_enabled && class_exists('Wenpai_Admin_UI', false))
            ? \Wenpai_Admin_UI::button_html(
                array(
                    'label'   => __('查看举报记录', 'wpcomments'),
                    'href'    => admin_url('edit-comments.php?page=wpcomments-reports'),
                    'variant' => 'ghost',
                    'size'    => 'sm',
                )
            )
            : '';
        ?>
        <form method="post" action="" id="wpcomments-features-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_features_action', 'wpcomments_features_nonce'); ?>

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('互动与治理功能', 'wpcomments'),
                        'icon'  => 'sparkle',
                        'tight' => true,
                    )
                );
            }
            $this->render_toggle_row(
                'wpcomments_enable_role_badge',
                __('用户角色徽章', 'wpcomments'),
                __('在评论者姓名旁显示其站点角色标识（如管理员、编辑、作者等）。', 'wpcomments'),
                'user'
            );
            $this->render_toggle_row(
                'wpcomments_enable_report_comments',
                __('评论举报系统', 'wpcomments'),
                __('允许访客举报不当评论，达到阈值后自动转为待审核状态，并支持在评论菜单下集中处理。', 'wpcomments'),
                'warn',
                '',
                $reports_btn
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            ?>

            <div id="wpcomments-report-options-card"<?php echo $report_enabled ? '' : ' hidden'; ?>>
                <?php
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_open(
                        array(
                            'title' => __('举报策略参数', 'wpcomments'),
                            'icon'  => 'shield-check',
                        )
                    );
                }
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-report-threshold',
                        'label'        => __('自动转审阈值', 'wpcomments'),
                        'tip'          => __('同一评论累计被举报达到此次数后，自动移入待审核列表。', 'wpcomments'),
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-report-threshold" name="wpcomments_report_threshold" value="' . esc_attr((string) $val_threshold) . '" min="1" max="50">',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-report-logged-in',
                        'label'        => __('仅登录用户可举报', 'wpcomments'),
                        'tip'          => __('开启后，未登录访客无法提交评论举报，降低恶意刷举报风险。', 'wpcomments'),
                        'desc'         => $locked_logged_in ? __('由多站点网络管理员统一控制', 'wpcomments') : '',
                        'type'         => 'toggle',
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'       => 'wpcomments-report-logged-in',
                                'name'     => 'wpcomments_report_logged_in_only',
                                'checked'  => $val_logged_in,
                                'disabled' => $locked_logged_in,
                            )
                        ),
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-report-min-interval',
                        'label'        => __('最小举报间隔（分钟）', 'wpcomments'),
                        'tip'          => __('同一登录用户或来源 IP 连续举报之间的最短冷却时间，默认 10 分钟。', 'wpcomments'),
                        'desc'         => $locked_min_interval ? __('由多站点网络管理员统一控制', 'wpcomments') : '',
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-report-min-interval" name="wpcomments_report_min_interval" value="' . esc_attr((string) $val_min_interval) . '" min="1" max="1440"' . disabled($locked_min_interval, true, false) . '>',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-report-retention',
                        'label'        => __('举报数据保留天数', 'wpcomments'),
                        'tip'          => __('超过设定天数的历史举报记录会由每日计划任务自动清理。', 'wpcomments'),
                        'desc'         => $locked_retention ? __('由多站点网络管理员统一控制', 'wpcomments') : '',
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-report-retention" name="wpcomments_report_retention_days" value="' . esc_attr((string) $val_retention) . '" min="1" max="3650"' . disabled($locked_retention, true, false) . '>',
                    )
                );
                echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    array(
                        'id'           => 'wpcomments-report-privacy',
                        'label'        => __('举报隐私提示文案', 'wpcomments'),
                        'tip'          => __('用于前台「举报」按钮的悬浮提示与无障碍朗读说明。', 'wpcomments'),
                        'desc'         => $locked_privacy
                            ? __('由多站点网络管理员统一控制', 'wpcomments')
                            : __('支持 {days} 变量，展示时自动替换为保留天数。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-report-privacy" name="wpcomments_report_privacy_notice" value="' . esc_attr($val_privacy) . '"' . disabled($locked_privacy, true, false) . '>',
                    )
                );
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_close();
                }
                ?>
            </div>

            <?php $this->render_form_submit_bar(); ?>
        </form>
        <?php
    }

    /**
     * Render Management tab.
     *
     * Note: Frequently Replies keeps its own dedicated submenu under Comments (`edit-comments.php?page=wpcomments-frequently-replies`).
     *
     * @return void
     */
    private function render_management_tab(): void
    {
        $freq_enabled   = (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_frequently_replies', false);
        $delete_enabled = (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_delete_pending', false);

        $freq_btn = ($freq_enabled && class_exists('Wenpai_Admin_UI', false))
            ? \Wenpai_Admin_UI::button_html(
                array(
                    'label'   => __('管理常用回复', 'wpcomments'),
                    'href'    => admin_url('edit-comments.php?page=wpcomments-frequently-replies'),
                    'variant' => 'ghost',
                    'size'    => 'sm',
                )
            )
            : '';

        $delete_btn = ($delete_enabled && class_exists('Wenpai_Admin_UI', false))
            ? \Wenpai_Admin_UI::button_html(
                array(
                    'label'   => __('打开清理工具', 'wpcomments'),
                    'href'    => admin_url('edit-comments.php?page=wpcomments-delete-pending'),
                    'variant' => 'ghost',
                    'size'    => 'sm',
                )
            )
            : '';
        ?>
        <form method="post" action="" id="wpcomments-management-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_management_nonce', 'wpcomments_management_nonce'); ?>

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('审核与运营模块', 'wpcomments'),
                        'icon'  => 'tools',
                        'tight' => true,
                    )
                );
            }
            $this->render_toggle_row(
                'wpcomments_enable_frequently_replies',
                __('常用回复模板', 'wpcomments'),
                __('在「评论 → 常用回复」独立页面维护快捷短语，回复评论时可一键插入预设内容。', 'wpcomments'),
                'feedback',
                $freq_enabled ? __('独立管理页位于后台「评论 → 常用回复」菜单下。', 'wpcomments') : '',
                $freq_btn
            );
            $this->render_toggle_row(
                'wpcomments_enable_delete_pending',
                __('批量清理待审核评论', 'wpcomments'),
                __('开启后在「评论 → 删除待审核评论」提供一键清空待审核评论工具。', 'wpcomments'),
                'tools',
                '',
                $delete_btn
            );
            $this->render_toggle_row(
                'wpcomments_enable_moderation_info',
                __('评论审核修订信息', 'wpcomments'),
                __('在后台评论列表展示最后编辑时间与审核修订记录，便于团队协作核查。', 'wpcomments'),
                'info'
            );
            $this->render_toggle_row(
                'wpcomments_enable_sticky_comments',
                __('置顶评论', 'wpcomments'),
                __('允许管理员将重要评论置顶展示在文章评论列表最上方。', 'wpcomments'),
                'sparkle'
            );
            $this->render_toggle_row(
                'wpcomments_enable_gongan_beian',
                __('公安备案合规辅助', 'wpcomments'),
                __('在后台评论列表显示来源 IP、端口与精确提交时间，并在评论写入时记录源端口。', 'wpcomments'),
                'shield-check'
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            ?>

            <?php $this->render_form_submit_bar(); ?>
        </form>
        <?php
    }

    /**
     * Render Notifications tab.
     *
     * @return void
     */
    private function render_notifications_tab(): void
    {
        if (!class_exists(__NAMESPACE__ . '\\WPComments_Email_Notification')) {
            $file = WPCOMMENTS_PATH . 'includes/class-wpcomments-email-notification.php';
            if (is_readable($file)) {
                require_once $file;
            }
        }

        if (!class_exists(__NAMESPACE__ . '\\WPComments_Email_Notification')) {
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::notice(
                    array(
                        'level' => 'bad',
                        'text'  => __('邮件通知模块文件缺失，请重新安装插件。', 'wpcomments'),
                    )
                );
            }
            return;
        }

        $notification = new WPComments_Email_Notification();
        $notification->output_admin_settings_page(
            array(
                'show_enable_toggle' => true,
                'enable_checked'     => (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_email_notification', false),
                'enable_locked'      => $this->is_option_network_locked('wpcomments_enable_email_notification'),
            )
        );
    }

    /**
     * Render Advanced tab.
     *
     * @return void
     */
    private function render_advanced_tab(): void
    {
        $summary = WPComments_Suite_Integration::runtime_summary();

        $mode_label = $summary['comments_disabled']
            ? __('已全站禁用评论', 'wpcomments')
            : __('模块化治理模式', 'wpcomments');

        $modules_value = sprintf(
            /* translators: 1: enabled count, 2: total count */
            __('%1$d / %2$d 个', 'wpcomments'),
            $summary['enabled_count'],
            $summary['total_count']
        );
        ?>
        <form method="post" action="" id="wpcomments-advanced-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_advanced_nonce', 'wpcomments_advanced_nonce'); ?>

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('运行状态', 'wpcomments'),
                        'icon'  => 'info',
                    )
                );
                \Wenpai_Admin_UI::status_list(
                    array(
                        'compact' => true,
                        'items'   => array(
                            array(
                                'label' => __('插件版本', 'wpcomments'),
                                'value' => WPCOMMENTS_VERSION,
                            ),
                            array(
                                'label' => __('当前模式', 'wpcomments'),
                                'value' => $mode_label,
                                'tone'  => $summary['comments_disabled'] ? 'warn' : 'ok',
                            ),
                            array(
                                'label' => __('已启用模块', 'wpcomments'),
                                'value' => $modules_value,
                            ),
                            array(
                                'label' => __('多站点网络激活', 'wpcomments'),
                                'value' => $this->is_network_activated() ? __('是', 'wpcomments') : __('否', 'wpcomments'),
                            ),
                        ),
                    )
                );
                \Wenpai_Admin_UI::card_close();

                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('卸载数据策略', 'wpcomments'),
                        'icon'  => 'shield-check',
                        'tight' => true,
                    )
                );
                if (is_multisite()) {
                    \Wenpai_Admin_UI::row(
                        array(
                            'icon'  => 'info',
                            'title' => __('多站点卸载保护', 'wpcomments'),
                            'desc'  => __('多站点卸载默认保留所有站点数据。仅可由运维人员在备份后通过 WPCOMMENTS_DELETE_DATA_ON_UNINSTALL 常量显式开启清理。', 'wpcomments'),
                        )
                    );
                } else {
                    \Wenpai_Admin_UI::row(
                        array(
                            'icon'         => 'warn',
                            'title'        => __('卸载时清理插件数据', 'wpcomments'),
                            'desc'         => __('默认保留历史数据。开启后，删除插件将一并移除插件设置、举报表与评论扩展元数据，操作不可撤销，请先备份。', 'wpcomments'),
                            'control_html' => WPComments_Suite_Integration::switch_html(
                                array(
                                    'id'      => 'wpcomments-delete-data-on-uninstall',
                                    'name'    => 'wpcomments_delete_data_on_uninstall',
                                    'checked' => (bool) get_option('wpcomments_delete_data_on_uninstall', false),
                                )
                            ),
                        )
                    );
                }
                \Wenpai_Admin_UI::card_close();
            }

            if (!is_multisite()) {
                $this->render_form_submit_bar();
            }
            ?>
        </form>
        <?php
    }

    /**
     * Render Help tab using Wenpai_Admin_UI::help_page() (kit v0.15.0 + D-54).
     *
     * @return void
     */
    private function render_help_tab(): void
    {
        if (!class_exists('Wenpai_Admin_UI', false)) {
            return;
        }

        $display    = WPComments_Suite_Integration::display();
        $whitelabel = !empty($display['whitelabel']);
        $summary    = WPComments_Suite_Integration::runtime_summary();

        $quick_links = array(
            array(
                'icon'  => 'settings',
                'title' => __('基础与模块设置', 'wpcomments'),
                'desc'  => __('按需开关评论表单验证、字符限制与治理功能', 'wpcomments'),
                'href'  => WPComments_Suite_Integration::settings_url(array('tab' => 'basic')),
            ),
        );

        if ('' !== $display['docs_url']) {
            $quick_links[] = array(
                'icon'     => 'info',
                'title'    => __('使用文档', 'wpcomments'),
                'desc'     => __('查看模块说明、多站点治理与常见问题指引', 'wpcomments'),
                'href'     => $display['docs_url'],
                'target'   => '_blank',
                'official' => true,
            );
        }

        if ('' !== $display['feedback_url']) {
            $quick_links[] = array(
                'icon'     => 'feedback',
                'title'    => __('问题反馈', 'wpcomments'),
                'desc'     => __('提交使用异常或新功能建议', 'wpcomments'),
                'href'     => $display['feedback_url'],
                'target'   => '_blank',
                'official' => true,
            );
        }

        $groups = array(
            array(
                'title' => __('基础配置与模块启用', 'wpcomments'),
                'icon'  => 'settings',
                'open'  => true,
                'steps' => array(
                    array(
                        'title' => __('开启「完全禁用评论功能」会删除已有评论吗？', 'wpcomments'),
                        'body'  => __('不会。该开关仅关闭前台评论表单、后台评论菜单以及 REST API 与 XML-RPC 写入接口，数据库中的历史评论保持原样。', 'wpcomments'),
                    ),
                    array(
                        'title' => __('每个评论功能都需要全部开启吗？', 'wpcomments'),
                        'body'  => __('不需要。所有模块均默认按需启用，未勾选的模块不会加载对应脚本或前台样式，减少站点开销。', 'wpcomments'),
                    ),
                    array(
                        'title' => __('如何为评论启用回复邮件通知？', 'wpcomments'),
                        'body'  => __('进入「通知设置」标签页，开启「启用邮件通知」并配置管理员邮箱与发件人信息；已订阅列表可在「评论 → 评论订阅」中查看。', 'wpcomments'),
                    ),
                ),
            ),
            array(
                'title' => __('常用回复、举报与置顶', 'wpcomments'),
                'icon'  => 'feedback',
                'open'  => false,
                'steps' => array(
                    array(
                        'title' => __('在哪里添加和管理常用回复模板？', 'wpcomments'),
                        'body'  => __('在「管理工具」开启「常用回复模板」后，进入 WordPress 左侧菜单「评论 → 常用回复」独立页面创建和排序模板，审核评论时即可一键插入。', 'wpcomments'),
                    ),
                    array(
                        'title' => __('评论被举报达到阈值后会发生什么？', 'wpcomments'),
                        'body'  => __('系统会自动将该评论状态调整为「待审核」，并保留防刷记录，管理员可在「评论 → 评论举报」页面集中复核处理。', 'wpcomments'),
                    ),
                ),
            ),
            array(
                'title' => __('多站点与数据安全', 'wpcomments'),
                'icon'  => 'shield-check',
                'open'  => false,
                'steps' => array(
                    array(
                        'title' => __('多站点环境下子站点为什么部分开关不可修改？', 'wpcomments'),
                        'body'  => __('当网络管理员在「网络管理 → 设置 → 文派评论」中锁定了指定选项时，子站点对应开关将展示为只读状态并以网络配置为准。', 'wpcomments'),
                    ),
                    array(
                        'title' => __('停用或卸载插件时会丢失评论配置吗？', 'wpcomments'),
                        'body'  => __('停用插件不会清理任何数据；卸载插件默认也保留数据，仅当你在「高级设置」主动开启卸载清理选项时才会移除插件表与配置。', 'wpcomments'),
                    ),
                ),
            ),
        );

        $wp_version    = (string) get_bloginfo('version');
        $product_label = $whitelabel ? $display['brand'] : $display['plugin_name'];
        $modules_text  = $summary['comments_disabled']
            ? __('已全站禁用评论', 'wpcomments')
            : sprintf(
                /* translators: 1: enabled count, 2: total count */
                __('%1$d / %2$d 个', 'wpcomments'),
                $summary['enabled_count'],
                $summary['total_count']
            );

        $copy_lines = array(
            sprintf('%s: %s', $product_label, WPCOMMENTS_VERSION),
            sprintf('WordPress: %s', $wp_version),
            sprintf('PHP: %s', PHP_VERSION),
            sprintf('Mode: %s', $summary['comments_disabled'] ? 'disabled' : 'enhanced'),
            sprintf('Modules: %d/%d', $summary['enabled_count'], $summary['total_count']),
            sprintf('Multisite: %s', is_multisite() ? 'yes' : 'no'),
        );

        \Wenpai_Admin_UI::help_page(
            array(
                'slug'        => 'wpcomments',
                'whitelabel'  => $whitelabel,
                'quick_links' => $quick_links,
                'groups'      => $groups,
                'diagnostics' => array(
                    'title'     => __('环境与支持信息', 'wpcomments'),
                    'meta'      => sprintf('%1$s %2$s · PHP %3$s', $product_label, WPCOMMENTS_VERSION, PHP_VERSION),
                    'items'     => array(
                        array(
                            'label' => __('当前版本', 'wpcomments'),
                            'value' => WPCOMMENTS_VERSION,
                        ),
                        array(
                            'label' => __('WordPress / PHP', 'wpcomments'),
                            'value' => sprintf('WordPress %1$s · PHP %2$s', $wp_version, PHP_VERSION),
                        ),
                        array(
                            'label' => __('已启用模块', 'wpcomments'),
                            'value' => $modules_text,
                        ),
                        array(
                            'label' => __('多站点环境', 'wpcomments'),
                            'value' => is_multisite() ? __('是', 'wpcomments') : __('否', 'wpcomments'),
                        ),
                    ),
                    'copy_text' => implode("\n", $copy_lines),
                    'note'      => __('提交支持工单时可复制附带，不含敏感信息。', 'wpcomments'),
                ),
            )
        );
    }

    /**
     * Render a consistent card-foot submit action row.
     *
     * @param string $label Submit button label.
     * @return void
     */
    private function render_form_submit_bar(string $label = ''): void
    {
        $btn_label = '' !== $label ? $label : __('保存设置', 'wpcomments');
        if (class_exists('Wenpai_Admin_UI', false)) {
            echo '<div class="wenpai-row">';
            \Wenpai_Admin_UI::button(
                array(
                    'label'   => $btn_label,
                    'variant' => 'primary',
                    'type'    => 'submit',
                )
            );
            echo '</div>';
            return;
        }
        echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html($btn_label) . '</button></p>';
    }

    /**
     * Read network-controlled option names in multisite.
     *
     * @return string[]
     */
    private function get_network_controlled_options(): array
    {
        if (!is_multisite()) {
            return array();
        }
        $raw = get_site_option('wpcomments_network_controlled_options', array());
        if (!is_array($raw)) {
            $raw = array_filter(array_map('trim', explode(',', (string) $raw)));
        }
        return array_values(array_map('strval', $raw));
    }

    /**
     * Check whether an option is locked by multisite network settings.
     *
     * @param string $option_name Option name.
     * @return bool
     */
    private function is_option_network_locked(string $option_name): bool
    {
        if (!is_multisite()) {
            return false;
        }

        $network_enabled = (bool) get_site_option('wpcomments_network_enabled', 1);
        $network_enforce = (bool) get_site_option('wpcomments_network_enforce', 0);
        $allow_override  = (bool) get_site_option('wpcomments_allow_site_override', true);

        if ($network_enforce || !$allow_override) {
            return true;
        }

        return $network_enabled && in_array($option_name, $this->get_network_controlled_options(), true);
    }

    /**
     * Return whether WordPress network-activated the plugin.
     *
     * @return bool
     */
    private function is_network_activated(): bool
    {
        return (bool) WPCOMMENTS_IS_NETWORK;
    }

    /**
     * Enqueue wenpai-admin-ui kit and lightweight WPComments admin scripts/styles.
     *
     * @param string $hook Current admin screen hook suffix.
     * @return void
     */
    public function enqueue_admin_assets(string $hook): void
    {
        $page        = sanitize_key((string) filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW));
        $target_hook = class_exists('Wenpai_Admin_Menu', false)
            ? \Wenpai_Admin_Menu::hook($this->page_slug)
            : 'settings_page_' . $this->page_slug;

        if ($hook !== $target_hook && $page !== $this->page_slug) {
            return;
        }

        if (class_exists('Wenpai_Admin_Loader', false)) {
            \Wenpai_Admin_Loader::enqueue(
                array(
                    'body' => 'wpcomments-admin',
                    'full' => true,
                )
            );
        }

        wp_enqueue_style(
            'wpcomments-admin',
            WPCOMMENTS_URL . 'assets/css/admin.css',
            class_exists('Wenpai_Admin_Loader', false) ? array(\Wenpai_Admin_Loader::STYLE_HANDLE) : array(),
            WPCOMMENTS_VERSION
        );

        wp_enqueue_script(
            'wpcomments-admin',
            WPCOMMENTS_URL . 'assets/js/admin.js',
            array(),
            WPCOMMENTS_VERSION,
            true
        );
    }

    /**
     * Schedule feature re-initialization after option update.
     *
     * @param mixed $old_value Previous value.
     * @param mixed $value     New value.
     * @param mixed $option    Option name.
     * @return void
     */
    public function handle_setting_update($old_value, $value = null, $option = null): void
    {
        unset($old_value, $value, $option);

        if (wp_doing_ajax() || wp_doing_cron()) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        add_action(
            'shutdown',
            static function (): void {
                if (!wp_next_scheduled('wpcomments_reinit_features')) {
                    wp_schedule_single_event(time() + 1, 'wpcomments_reinit_features');
                }
            }
        );
    }
}
