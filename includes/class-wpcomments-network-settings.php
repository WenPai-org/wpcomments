<?php
/**
 * WPComments Network Settings Class (Multisite).
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/settings/trait-network-tabs-primary.php';
require_once __DIR__ . '/settings/trait-network-tabs-secondary.php';
require_once __DIR__ . '/settings/trait-network-persistence.php';

/**
 * Multisite Network Settings Page (wenpai-admin-ui 4.0 Shell).
 */
class WPComments_Network_Settings
{
    use WPComments_Network_Tabs_Primary_Trait;
    use WPComments_Network_Tabs_Secondary_Trait;
    use WPComments_Network_Persistence_Trait;

    /**
     * Network settings page slug.
     *
     * @var string
     */
    private $page_slug = 'wpcomments-network-settings';

    /**
     * Tabs metadata.
     *
     * @var array<string, array{title: string, description: string, icon: string}>
     */
    private $tabs = array();

    /**
     * Constructor.
     */
    public function __construct()
    {
        if (function_exists('did_action') && did_action('init')) {
            $this->init_tabs();
        } else {
            add_action('init', array($this, 'init_tabs'), 5);
        }
        add_action('network_admin_menu', array($this, 'add_network_admin_menu'));
        add_action('network_admin_edit_wpcomments_network_settings', array($this, 'save_network_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Initialize network settings tabs.
     *
     * @return void
     */
    public function init_tabs(): void
    {
        if (!empty($this->tabs)) {
            return;
        }
        $this->tabs = array(
            'network'       => array(
                'title'       => __('网络管理', 'wpcomments'),
                'description' => __('统一管理多站点网络的评论控制范围与锁定策略。', 'wpcomments'),
                'icon'        => 'server',
            ),
            'basic'         => array(
                'title'       => __('基础设置', 'wpcomments'),
                'description' => __('配置网络默认评论开关与表单验证选项。', 'wpcomments'),
                'icon'        => 'settings',
            ),
            'features'      => array(
                'title'       => __('功能增强', 'wpcomments'),
                'description' => __('配置网络级用户角色徽章与评论举报策略。', 'wpcomments'),
                'icon'        => 'sparkle',
            ),
            'management'    => array(
                'title'       => __('管理工具', 'wpcomments'),
                'description' => __('配置网络级常用回复、待审清理与合规辅助。', 'wpcomments'),
                'icon'        => 'tools',
            ),
            'notifications' => array(
                'title'       => __('通知设置', 'wpcomments'),
                'description' => __('配置网络级评论邮件通知开关。', 'wpcomments'),
                'icon'        => 'feedback',
            ),
            'tools'         => array(
                'title'       => __('网络概览', 'wpcomments'),
                'description' => __('查看当前多站点网络规模与受控选项概览。', 'wpcomments'),
                'icon'        => 'overview',
            ),
        );
    }

    /**
     * Register network admin menu via Wenpai_Admin_Menu.
     *
     * @return void
     */
    public function add_network_admin_menu(): void
    {
        $display = WPComments_Suite_Integration::display();
        /* translators: %s: plugin brand name */
        $title = sprintf(__('%s网络设置', 'wpcomments'), $display['brand']);

        if (class_exists('Wenpai_Admin_Menu', false)) {
            \Wenpai_Admin_Menu::register(
                array(
                    'network'    => true,
                    'slug'       => $this->page_slug,
                    'label'      => $display['menu_label'],
                    'title'      => $title,
                    'capability' => 'manage_network_options',
                    'render'     => array($this, 'render_network_settings_page'),
                )
            );
            return;
        }

        add_submenu_page(
            'settings.php',
            $title,
            $display['menu_label'],
            'manage_network_options',
            $this->page_slug,
            array($this, 'render_network_settings_page')
        );
    }

    /**
     * Render network settings page inside Wenpai_Admin_Shell.
     *
     * @return void
     */
    public function render_network_settings_page(): void
    {
        if (!current_user_can('manage_network_options')) {
            wp_die(esc_html__('您没有足够权限访问此页面。', 'wpcomments'));
        }

        $active_tab = sanitize_key((string) filter_input(INPUT_GET, 'tab', FILTER_UNSAFE_RAW));
        if (empty($this->tabs)) {
            $this->init_tabs();
        }
        if ('' === $active_tab || !isset($this->tabs[$active_tab])) {
            $active_tab = 'network';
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
                'url'       => WPComments_Suite_Integration::network_settings_url(array('tab' => $tab_id)),
                'icon_html' => $kit_icon($tab_info['icon']),
            );
        }

        $shell_args = array(
            'slug'           => 'wpcomments',
            'name'           => $display['brand'],
            'mark_html'      => WPComments_Suite_Integration::brand_mark_html($display),
            'home_url'       => WPComments_Suite_Integration::network_settings_url(array('tab' => 'network')),
            'current'        => $active_tab,
            'row_icon_style' => 'bare',
            'whitelabel'     => $whitelabel,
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
            \Wenpai_Admin_Shell::page_head(
                $this->tabs[$active_tab]['title'],
                $this->tabs[$active_tab]['description']
            );
        } else {
            echo '<div class="wenpai-app"><main class="wenpai-main wenpai-wrap">';
            echo '<h1>' . esc_html($this->tabs[$active_tab]['title']) . '</h1>';
        }

        $updated = sanitize_key((string) filter_input(INPUT_GET, 'settings-updated', FILTER_UNSAFE_RAW));
        if (('true' === $updated || '1' === $updated) && class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::notice(
                array(
                    'level' => 'ok',
                    'text'  => __('网络设置已保存。', 'wpcomments'),
                    'fade'  => true,
                )
            );
        }

        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_UI', false)) {
            WPComments_Multisite_UI::render_scope_banner(true, array(), $active_tab);
        }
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
     * Dispatch network tab content.
     *
     * @param string $tab Tab key.
     * @return void
     */
    private function render_tab_content(string $tab): void
    {
        switch ($tab) {
            case 'network':
                $this->render_network_tab();
                break;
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
            case 'tools':
                $this->render_tools_tab();
                break;
        }
    }


    /**
     * Enqueue wenpai-admin-ui kit and WPComments admin assets on network settings page.
     *
     * @param string $hook Current admin screen hook suffix.
     * @return void
     */
    public function enqueue_admin_assets(string $hook): void
    {
        $page = sanitize_key((string) filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW));
        if (
            'settings_page_' . $this->page_slug !== $hook
            && 'settings_page_' . $this->page_slug . '-network' !== $hook
            && $page !== $this->page_slug
        ) {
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
     * Resolve effective setting value across single-site and multisite installations.
     *
     * @param string $setting_name Option key.
     * @param mixed  $default      Default value.
     * @return mixed
     */
    public static function get_effective_setting($setting_name, $default = false)
    {
        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false)) {
            return WPComments_Multisite_Store::read_effective_option((string) $setting_name, $default);
        }
        if (!is_multisite()) {
            return get_option($setting_name, $default);
        }

        $network_enabled = (bool) get_site_option('wpcomments_network_enabled', 1);
        $network_enforce = (bool) get_site_option('wpcomments_network_enforce', 0);
        $allow_override  = (bool) get_site_option('wpcomments_allow_site_override', true);

        $controlled_options = get_site_option('wpcomments_network_controlled_options', array());
        if (!is_array($controlled_options)) {
            $controlled_options = explode(',', (string) $controlled_options);
        }

        if ($network_enforce || !$allow_override) {
            return get_site_option($setting_name, $default);
        }

        if ($network_enabled && in_array($setting_name, $controlled_options, true)) {
            return get_site_option($setting_name, $default);
        }

        return get_option($setting_name, $default);
    }
}
