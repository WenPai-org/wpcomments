<?php
/**
 * Secondary Comments admin page Wenpai_Admin_Shell helpers for WPComments.
 *
 * @package WPComments
 * @since   2.0.2
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Secondary_Shell_Trait
{
    /**
     * Resolve brand mark HTML respecting white-label overrides.
     *
     * @param array<string, mixed> $display Resolved display metadata.
     * @return string
     */
    public static function brand_mark_html(array $display): string
    {
        $whitelabel = !empty($display['whitelabel']);
        if ($whitelabel && !empty($display['hide_logo'])) {
            return '';
        }
        if ($whitelabel && !empty($display['logo_url']) && is_string($display['logo_url'])) {
            return '<img src="' . esc_url($display['logo_url']) . '" alt="' . esc_attr((string) $display['brand']) . '" width="22" height="22">';
        }
        return class_exists('Wenpai_Admin_Icons', false) ? \Wenpai_Admin_Icons::svg('feedback') : '';
    }

    /**
     * Enqueue full wenpai-admin-ui kit assets on secondary WPComments admin pages.
     *
     * @return void
     */
    public static function enqueue_secondary_page_assets(): void
    {
        if (function_exists('wenpai_admin_ui_boot')) {
            wenpai_admin_ui_boot();
        }
        if (class_exists('Wenpai_Admin_Loader', false)) {
            \Wenpai_Admin_Loader::enqueue(array('full' => true));
        }
    }

    /**
     * Open Wenpai_Admin_Shell for a secondary Comments submenu page.
     *
     * @param string $title  Page heading title.
     * @param string $lede   Optional short subtitle (<= 24 chars).
     * @param string $tab_id Active tab slug.
     * @return void
     */
    public static function open_secondary_shell(string $title, string $lede = '', string $tab_id = 'management'): void
    {
        self::enqueue_secondary_page_assets();
        $display    = self::display();
        $whitelabel = !empty($display['whitelabel']);
        $kit_icon   = static function (string $name): string {
            return class_exists('Wenpai_Admin_Icons', false) ? \Wenpai_Admin_Icons::svg($name) : '';
        };
        $shell_args = array(
            'slug'           => 'wpcomments',
            'name'           => $display['brand'],
            'mark_html'      => self::brand_mark_html($display),
            'home_url'       => self::settings_url(array('tab' => 'basic')),
            'current'        => $tab_id,
            'row_icon_style' => 'bare',
            'whitelabel'     => $whitelabel,
            'tabs'           => array(
                array(
                    'id'        => 'settings',
                    'label'     => __('返回设置', 'wpcomments'),
                    'url'       => self::settings_url(array('tab' => 'management')),
                    'icon_html' => $kit_icon('settings'),
                ),
                array(
                    'id'        => $tab_id,
                    'label'     => $title,
                    'url'       => '',
                    'icon_html' => $kit_icon('tools'),
                ),
            ),
            'help_url'       => self::settings_url(array('tab' => 'help')),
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
            \Wenpai_Admin_Shell::page_head($title, $lede);
        } else {
            echo '<div class="wenpai-app"><main class="wenpai-main wenpai-wrap">';
        }
        echo '<div class="wenpai-stack">';
    }

    /**
     * Close Wenpai_Admin_Shell for a secondary Comments submenu page.
     *
     * @return void
     */
    public static function close_secondary_shell(): void
    {
        echo '</div>';
        $display    = self::display();
        $whitelabel = !empty($display['whitelabel']);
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
}
