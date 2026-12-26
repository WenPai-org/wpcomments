<?php
/**
 * WPComments Settings Page Shell & Notices Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Settings_Page_Shell_Trait
{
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
        if (empty($this->tabs)) {
            $this->init_tabs();
        }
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
            'mark_html'      => WPComments_Suite_Integration::brand_mark_html($display),
            'home_url'       => WPComments_Suite_Integration::settings_url(array('tab' => 'basic')),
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

        if (class_exists(__NAMESPACE__ . '\\Demo\\DemoFixtures', false)) {
            $demo_notice = \WPComments\Demo\DemoFixtures::active_notice();
            if (is_array($demo_notice)) {
                \Wenpai_Admin_UI::notice($demo_notice);
            }
        }

        if ('help' === $active_tab) {
            return;
        }

        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_UI', false)) {
            $tab_keys = WPComments_Multisite_Store::TAB_KEY_GROUPS[$active_tab] ?? array();
            WPComments_Multisite_UI::render_scope_banner(false, $tab_keys, $active_tab);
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

        $badge_html   = class_exists(__NAMESPACE__ . '\\WPComments_Multisite_UI', false)
            ? WPComments_Multisite_UI::provenance_badge_html($option_name)
            : '';
        $control_html = $badge_html . $extra_html . WPComments_Suite_Integration::switch_html(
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

}
