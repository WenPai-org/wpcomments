<?php
/**
 * WPComments Network Settings Secondary Tabs (Management, Notifications, Tools) Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Network_Tabs_Secondary_Trait
{
    /**
     * Render Network Management tab.
     *
     * @return void
     */
    private function render_management_tab(): void
    {
        $disable_comments           = (bool) get_site_option('wpcomments_disable_comments', false);
        $enable_delete_pending      = (bool) get_site_option('wpcomments_enable_delete_pending', false);
        $enable_frequently_replies  = (bool) get_site_option('wpcomments_enable_frequently_replies', false);
        $enable_moderation_info     = (bool) get_site_option('wpcomments_enable_moderation_info', false);
        $enable_sticky_comments     = (bool) get_site_option('wpcomments_enable_sticky_comments', false);
        $enable_gongan_beian        = (bool) get_site_option('wpcomments_enable_gongan_beian', false);
        ?>
        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=wpcomments_network_settings')); ?>" id="wpcomments-management-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_network_settings_nonce'); ?>
            <input type="hidden" name="tab" value="management">
            <input type="hidden" name="_wenpai_lock_scope" value="management">

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('网络审核与运营模块', 'wpcomments'),
                        'icon'  => 'tools',
                        'tight' => true,
                    )
                );
            }
            $this->render_network_toggle_row(
                'wpcomments_enable_delete_pending',
                __('批量清理待审核评论', 'wpcomments'),
                $enable_delete_pending,
                __('允许各站点管理员批量删除所有待审核状态的评论。', 'wpcomments'),
                'tools',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_frequently_replies',
                __('常用回复模板', 'wpcomments'),
                $enable_frequently_replies,
                __('允许各站点在「评论 → 常用回复」维护并快速插入预设回复模板。', 'wpcomments'),
                'feedback',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_moderation_info',
                __('评论审核修订信息', 'wpcomments'),
                $enable_moderation_info,
                __('在后台评论列表显示修订记录与审核进度信息。', 'wpcomments'),
                'info',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_sticky_comments',
                __('置顶评论', 'wpcomments'),
                $enable_sticky_comments,
                __('允许管理员将重要评论固定展示在评论列表顶部。', 'wpcomments'),
                'sparkle',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_gongan_beian',
                __('公安备案合规辅助', 'wpcomments'),
                $enable_gongan_beian,
                __('在后台评论列表显示来源 IP、端口与精确时间，并在评论写入时记录源端口。', 'wpcomments'),
                'shield-check',
                $disable_comments
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            $this->render_submit_bar(__('保存管理设置', 'wpcomments'));
            ?>
        </form>
        <?php
    }

    /**
     * Render Network Notifications tab.
     *
     * @return void
     */
    private function render_notifications_tab(): void
    {
        $disable_comments          = (bool) get_site_option('wpcomments_disable_comments', false);
        $enable_email_notification = (bool) get_site_option('wpcomments_enable_email_notification', false);
        ?>
        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=wpcomments_network_settings')); ?>" id="wpcomments-notifications-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_network_settings_nonce'); ?>
            <input type="hidden" name="tab" value="notifications">
            <input type="hidden" name="_wenpai_lock_scope" value="notifications">

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('网络邮件通知', 'wpcomments'),
                        'icon'  => 'feedback',
                        'tight' => true,
                    )
                );
            }
            $this->render_network_toggle_row(
                'wpcomments_enable_email_notification',
                __('启用评论邮件通知', 'wpcomments'),
                $enable_email_notification,
                __('开启后，网络内受控站点将启用评论邮件提醒与回复订阅能力。', 'wpcomments'),
                'feedback',
                $disable_comments
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            $this->render_submit_bar(__('保存通知设置', 'wpcomments'));
            ?>
        </form>
        <?php
    }

    /**
     * Render Network Overview / Tools tab with real site stats.
     *
     * @return void
     */
    private function render_tools_tab(): void
    {
        if (!class_exists('Wenpai_Admin_UI', false)) {
            return;
        }

        $blog_count     = function_exists('get_blog_count') ? absint(get_blog_count()) : 1;
        $comment_counts = wp_count_comments();
        $total_comments = is_object($comment_counts) && isset($comment_counts->total_comments) ? absint($comment_counts->total_comments) : 0;
        $pending        = is_object($comment_counts) && isset($comment_counts->moderated) ? absint($comment_counts->moderated) : 0;

        $controlled = get_site_option('wpcomments_network_controlled_options', array());
        if (!is_array($controlled)) {
            $controlled = array_filter(array_map('trim', explode(',', (string) $controlled)));
        }

        echo '<div class="wenpai-stack">';

        \Wenpai_Admin_UI::card_open(
            array(
                'title' => __('网络统计', 'wpcomments'),
                'icon'  => 'overview',
            )
        );
        \Wenpai_Admin_UI::statbar(
            array(
                'items' => array(
                    array(
                        'label' => __('网络站点总数', 'wpcomments'),
                        'value' => (string) $blog_count,
                    ),
                    array(
                        'label' => __('当前站点评论数', 'wpcomments'),
                        'value' => (string) $total_comments,
                    ),
                    array(
                        'label' => __('当前站点待审核', 'wpcomments'),
                        'value' => (string) $pending,
                    ),
                    array(
                        'label' => __('网络受控选项', 'wpcomments'),
                        'value' => (string) count($controlled),
                    ),
                ),
            )
        );
        \Wenpai_Admin_UI::card_close();

        \Wenpai_Admin_UI::card_open(
            array(
                'title' => __('网络治理状态', 'wpcomments'),
                'icon'  => 'info',
            )
        );
        \Wenpai_Admin_UI::status_list(
            array(
                'compact' => true,
                'items'   => array(
                    array(
                        'label' => __('网络级管理', 'wpcomments'),
                        'value' => (bool) get_site_option('wpcomments_network_enabled', 1) ? __('已开启', 'wpcomments') : __('已关闭', 'wpcomments'),
                        'tone'  => (bool) get_site_option('wpcomments_network_enabled', 1) ? 'ok' : '',
                    ),
                    array(
                        'label' => __('强制锁定子站点', 'wpcomments'),
                        'value' => (bool) get_site_option('wpcomments_network_enforce', 0) ? __('已强制', 'wpcomments') : __('允许按项覆盖', 'wpcomments'),
                    ),
                    array(
                        'label' => __('全网禁用评论', 'wpcomments'),
                        'value' => (bool) get_site_option('wpcomments_disable_comments', false) ? __('已禁用', 'wpcomments') : __('未禁用', 'wpcomments'),
                        'tone'  => (bool) get_site_option('wpcomments_disable_comments', false) ? 'warn' : 'ok',
                    ),
                    array(
                        'label' => __('插件版本', 'wpcomments'),
                        'value' => WPCOMMENTS_VERSION,
                    ),
                ),
            )
        );
        \Wenpai_Admin_UI::card_close();

        echo '</div>';
    }

    /**
     * Render submit action row.
     *
     * @param string $label Submit label.
     * @return void
     */
    private function render_submit_bar(string $label): void
    {
        if (class_exists('Wenpai_Admin_UI', false)) {
            echo '<div class="wenpai-row">';
            \Wenpai_Admin_UI::button(
                array(
                    'label'   => $label,
                    'variant' => 'primary',
                    'type'    => 'submit',
                )
            );
            echo '</div>';
            return;
        }
        echo '<p class="submit"><button type="submit" class="button button-primary">' . esc_html($label) . '</button></p>';
    }

}
