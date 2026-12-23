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

require_once __DIR__ . '/settings/trait-settings-persistence.php';
require_once __DIR__ . '/settings/trait-settings-page-shell.php';
require_once __DIR__ . '/settings/trait-settings-tabs-core.php';
require_once __DIR__ . '/settings/trait-settings-tabs-extra.php';

/**
 * WPComments Site Settings Page (wenpai-admin-ui 4.0 Shell).
 */
class WPComments_Settings
{
    use WPComments_Settings_Persistence_Trait;
    use WPComments_Settings_Page_Shell_Trait;
    use WPComments_Settings_Tabs_Core_Trait;
    use WPComments_Settings_Tabs_Extra_Trait;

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

        if (function_exists('did_action') && did_action('init')) {
            $this->init_tabs();
        } else {
            add_action('init', array($this, 'init_tabs'), 5);
        }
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
    public function init_tabs(): void
    {
        if (!empty($this->tabs)) {
            return;
        }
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
        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false) && WPComments_Multisite_Store::should_hide_subsite_menu()) {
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
                    'label_text'      => __('将此评论设为私密（仅站点管理员可见）', 'wpcomments'),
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
            $this->group_management,
            'wpcomments_wpcy_suite_sync',
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array($this, 'sanitize_wpcy_gated_checkbox'),
                'default'           => false,
            )
        );
        register_setting(
            $this->group_management,
            'wpcomments_ai_moderation',
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array($this, 'sanitize_wpmind_gated_checkbox'),
                'default'           => false,
            )
        );

        register_setting(
            $this->group_notifications,
            'wpcomments_enable_email_notification',
            array(
                'type'              => 'boolean',
                'sanitize_callback' => array($this, 'sanitize_checkbox'),
                'default'           => false,
            )
        );

        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false)) {
            foreach (array_keys(WPComments_Multisite_Store::defaults()) as $opt_key) {
                add_filter('pre_update_option_' . $opt_key, array(__CLASS__, 'preserve_locked_option'), 10, 3);
            }
        }
    }

    /**
     * Block subsite overwrites of network-locked option keys on options.php saves.
     *
     * @param mixed  $value     Submitted new value.
     * @param mixed  $old_value Previous stored value.
     * @param string $option    Option key.
     * @return mixed
     */
    public static function preserve_locked_option($value, $old_value, string $option)
    {
        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false)) {
            return WPComments_Multisite_Store::enforce_subsite_save($value, $old_value, $option);
        }
        return $value;
    }


    /**
     * Read network-controlled option names in multisite.
     *
     * @return string[]
     */
    private function get_network_controlled_options(): array
    {
        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false)) {
            return WPComments_Multisite_Store::get_locked_keys();
        }
        return array();
    }

    private function is_option_network_locked(string $option_name): bool
    {
        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false)) {
            return WPComments_Multisite_Store::is_key_locked($option_name);
        }
        return false;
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
