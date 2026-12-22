<?php
/**
 * WPComments Network Settings Primary Tabs (Network, Basic, Features) Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Network_Tabs_Primary_Trait
{
    /**
     * Render a network toggle row.
     *
     * @param string $name     Option name.
     * @param string $title    Row title.
     * @param bool   $checked  Checked state.
     * @param string $tip      Tooltip explanation.
     * @param string $icon     Kit icon name.
     * @param bool   $disabled Whether disabled.
     * @param string $desc     Optional permanent description.
     * @return void
     */
    private function render_network_toggle_row(
        string $name,
        string $title,
        bool $checked,
        string $tip = '',
        string $icon = 'settings',
        bool $disabled = false,
        string $desc = ''
    ): void {
        $lock_toggle = class_exists(__NAMESPACE__ . '\\WPComments_Multisite_UI', false)
            ? WPComments_Multisite_UI::network_lock_toggle_html($name, $disabled)
            : '';
        $control_html = WPComments_Suite_Integration::switch_html(
            array(
                'id'       => 'wpcomments-net-' . sanitize_key($name),
                'name'     => $name,
                'checked'  => $checked,
                'disabled' => $disabled,
            )
        ) . ('' !== $lock_toggle ? ' ' . $lock_toggle : '');

        if (class_exists('Wenpai_Admin_UI', false)) {
            $args = array(
                'icon'         => $icon,
                'title'        => $title,
                'control_html' => $control_html,
            );
            if ('' !== $tip) {
                $args['tip'] = $tip;
            }
            if ('' !== $desc) {
                $args['desc'] = $desc;
            }
            \Wenpai_Admin_UI::row($args);
        }
    }

    /**
     * Render Network Governance tab.
     *
     * @return void
     */
    private function render_network_tab(): void
    {
        $network_enabled    = (bool) get_site_option('wpcomments_network_enabled', 1);
        $network_enforce    = (bool) get_site_option('wpcomments_network_enforce', 0);
        $controlled_options = get_site_option(
            'wpcomments_network_controlled_options',
            array(
                'wpcomments_disable_comments',
                'wpcomments_enable_validation',
                'wpcomments_enable_role_badge',
            )
        );
        if (!is_array($controlled_options)) {
            $controlled_options = array_filter(array_map('trim', explode(',', (string) $controlled_options)));
        }

        $all_options = array(
            'wpcomments_disable_comments'            => __('禁用评论功能', 'wpcomments'),
            'wpcomments_enable_validation'           => __('评论表单验证', 'wpcomments'),
            'wpcomments_enable_remove_website_field' => __('移除网站链接字段', 'wpcomments'),
            'wpcomments_enable_role_badge'           => __('用户角色徽章', 'wpcomments'),
            'wpcomments_enable_delete_pending'       => __('删除待审核评论', 'wpcomments'),
            'wpcomments_enable_frequently_replies'   => __('常用回复功能', 'wpcomments'),
            'wpcomments_enable_moderation_info'      => __('评论审核信息', 'wpcomments'),
            'wpcomments_enable_email_notification'   => __('邮件通知功能', 'wpcomments'),
            'wpcomments_enable_private_comments'     => __('私密评论功能', 'wpcomments'),
            'wpcomments_enable_comment_limiter'      => __('评论字符限制', 'wpcomments'),
            'wpcomments_enable_report_comments'      => __('评论举报系统', 'wpcomments'),
            'wpcomments_report_logged_in_only'       => __('仅登录用户可举报', 'wpcomments'),
            'wpcomments_report_min_interval'         => __('举报最小间隔（分钟）', 'wpcomments'),
            'wpcomments_report_retention_days'       => __('举报保留天数', 'wpcomments'),
            'wpcomments_report_privacy_notice'       => __('举报隐私提示', 'wpcomments'),
            'wpcomments_enable_sticky_comments'      => __('置顶评论功能', 'wpcomments'),
            'wpcomments_enable_gongan_beian'         => __('公安备案合规辅助', 'wpcomments'),
        );

        $option_groups = array(
            'basic'         => array(
                'title'   => __('基础设置', 'wpcomments'),
                'options' => array(
                    'wpcomments_disable_comments',
                    'wpcomments_enable_validation',
                    'wpcomments_enable_remove_website_field',
                    'wpcomments_enable_private_comments',
                    'wpcomments_enable_comment_limiter',
                ),
            ),
            'features'      => array(
                'title'   => __('功能增强', 'wpcomments'),
                'options' => array(
                    'wpcomments_enable_role_badge',
                    'wpcomments_enable_report_comments',
                    'wpcomments_report_logged_in_only',
                    'wpcomments_report_min_interval',
                    'wpcomments_report_retention_days',
                    'wpcomments_report_privacy_notice',
                ),
            ),
            'management'    => array(
                'title'   => __('管理工具', 'wpcomments'),
                'options' => array(
                    'wpcomments_enable_delete_pending',
                    'wpcomments_enable_frequently_replies',
                    'wpcomments_enable_moderation_info',
                    'wpcomments_enable_sticky_comments',
                    'wpcomments_enable_gongan_beian',
                ),
            ),
            'notifications' => array(
                'title'   => __('通知设置', 'wpcomments'),
                'options' => array(
                    'wpcomments_enable_email_notification',
                ),
            ),
        );
        ?>
        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=wpcomments_network_settings')); ?>" id="wpcomments-network-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_network_settings_nonce'); ?>
            <input type="hidden" name="tab" value="network">

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('网络控制模式', 'wpcomments'),
                        'icon'  => 'server',
                        'tight' => true,
                    )
                );
            }
            $this->render_network_toggle_row(
                'wpcomments_network_enabled',
                __('启用网络级管理', 'wpcomments'),
                $network_enabled,
                __('开启后，下方选中的受控选项在所有子站点强制继承网络设置，子站点本地设置被忽略。', 'wpcomments'),
                'server'
            );
            $this->render_network_toggle_row(
                'wpcomments_network_enforce',
                __('强制使用网络设置', 'wpcomments'),
                $network_enforce,
                __('开启后，子站点隐藏 WPComments 设置页面，所有评论设置完全由网络管理员统一维护。', 'wpcomments'),
                'shield-check',
                false,
                __('开启后将隐藏所有子站点的独立设置页。', 'wpcomments')
            );
            if (class_exists('Wenpai_Admin_UI', false) && method_exists('Wenpai_Admin_UI', 'network_hide_subsite_menu_row')) {
                \Wenpai_Admin_UI::network_hide_subsite_menu_row(
                    array(
                        'checked' => class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false) && WPComments_Multisite_Store::is_subsite_menu_hidden(),
                    )
                );
            }
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();

                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('受控选项清单', 'wpcomments'),
                        'icon'  => 'check',
                        'tip'   => __('勾选的项目将由网络级配置统一覆盖，未勾选的项目允许子站点管理员独立配置。', 'wpcomments'),
                    )
                );
            }
            ?>
            <div class="wenpai-grid-2 wpcomments-net-grid">
                <?php foreach ($option_groups as $group_data) : ?>
                    <fieldset class="wpcomments-net-group">
                        <legend class="wpcomments-net-group__title"><?php echo esc_html($group_data['title']); ?></legend>
                        <div class="wenpai-stack wenpai-stack--xs">
                            <?php foreach ($group_data['options'] as $option) : ?>
                                <label class="wpcomments-net-check">
                                    <input type="checkbox" name="wpcomments_network_controlled_options[]" value="<?php echo esc_attr($option); ?>"<?php checked(in_array($option, $controlled_options, true)); ?>>
                                    <span><?php echo esc_html($all_options[$option]); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>
            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_foot(
                    array(
                        'start'   => true,
                        'actions' => array(
                            array(
                                'label'   => __('全选', 'wpcomments'),
                                'variant' => 'secondary',
                                'type'    => 'button',
                                'attrs'   => array('id' => 'select-all-options'),
                            ),
                            array(
                                'label'   => __('取消全选', 'wpcomments'),
                                'variant' => 'secondary',
                                'type'    => 'button',
                                'attrs'   => array('id' => 'deselect-all-options'),
                            ),
                            array(
                                'label'   => __('恢复默认', 'wpcomments'),
                                'variant' => 'ghost',
                                'type'    => 'button',
                                'attrs'   => array('id' => 'reset-default-options'),
                            ),
                        ),
                    )
                );
                \Wenpai_Admin_UI::card_close();
            }
            $this->render_submit_bar(__('保存设置', 'wpcomments'));
            ?>
        </form>
        <?php
    }

    /**
     * Render Network Basic tab.
     *
     * @return void
     */
    private function render_basic_tab(): void
    {
        $allow_site_override         = (bool) get_site_option('wpcomments_allow_site_override', true);
        $disable_comments            = (bool) get_site_option('wpcomments_disable_comments', false);
        $enable_validation           = (bool) get_site_option('wpcomments_enable_validation', false);
        $enable_remove_website_field = (bool) get_site_option('wpcomments_enable_remove_website_field', false);
        $enable_private_comments     = (bool) get_site_option('wpcomments_enable_private_comments', false);
        $enable_comment_limiter      = (bool) get_site_option('wpcomments_enable_comment_limiter', false);
        ?>
        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=wpcomments_network_settings')); ?>" id="wpcomments-basic-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_network_settings_nonce'); ?>
            <input type="hidden" name="tab" value="basic">
            <input type="hidden" name="_wenpai_lock_scope" value="basic">

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('网络默认评论控制', 'wpcomments'),
                        'icon'  => 'settings',
                        'tight' => true,
                    )
                );
            }
            $this->render_network_toggle_row(
                'wpcomments_allow_site_override',
                __('允许子站点覆盖网络设置', 'wpcomments'),
                $allow_site_override,
                __('关闭后，所有子站点将完全沿用网络配置，无法修改本地评论设置。', 'wpcomments'),
                'server'
            );
            $this->render_network_toggle_row(
                'wpcomments_disable_comments',
                __('网络级别禁用评论功能', 'wpcomments'),
                $disable_comments,
                __('开启后将在受控范围内关闭整个网络的评论系统与相关接口。', 'wpcomments'),
                'shield-check',
                false,
                __('启用后将关闭前台评论与后台评论菜单。', 'wpcomments')
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_validation',
                __('评论表单前端验证', 'wpcomments'),
                $enable_validation,
                __('对评论表单必填项与邮箱格式进行提交前校验。', 'wpcomments'),
                'check',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_remove_website_field',
                __('移除网站链接字段', 'wpcomments'),
                $enable_remove_website_field,
                __('隐藏评论表单中的站点 URL 字段，减少垃圾外链。', 'wpcomments'),
                'link',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_private_comments',
                __('私密评论', 'wpcomments'),
                $enable_private_comments,
                __('允许访客将评论设为仅管理员可见。', 'wpcomments'),
                'eye',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_comment_limiter',
                __('评论字符限制', 'wpcomments'),
                $enable_comment_limiter,
                __('限制单条评论的最小与最大字符数。', 'wpcomments'),
                'equalizer',
                $disable_comments
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            $this->render_submit_bar(__('保存基础设置', 'wpcomments'));
            ?>
        </form>
        <?php
    }

    /**
     * Render Network Features tab.
     *
     * @return void
     */
    private function render_features_tab(): void
    {
        $disable_comments       = (bool) get_site_option('wpcomments_disable_comments', false);
        $enable_role_badge      = (bool) get_site_option('wpcomments_enable_role_badge', false);
        $enable_report_comments = (bool) get_site_option('wpcomments_enable_report_comments', false);
        $logged_in_only         = (bool) get_site_option('wpcomments_report_logged_in_only', 0);
        $min_interval           = (int) get_site_option('wpcomments_report_min_interval', 10);
        $retention_days         = (int) get_site_option('wpcomments_report_retention_days', 90);
        $privacy_notice         = (string) get_site_option(
            'wpcomments_report_privacy_notice',
            __('举报将记录必要信息用于防刷与审核，数据保留 {days} 天。', 'wpcomments')
        );
        ?>
        <form method="post" action="<?php echo esc_url(network_admin_url('edit.php?action=wpcomments_network_settings')); ?>" id="wpcomments-features-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_network_settings_nonce'); ?>
            <input type="hidden" name="tab" value="features">
            <input type="hidden" name="_wenpai_lock_scope" value="features">

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('互动与举报开关', 'wpcomments'),
                        'icon'  => 'sparkle',
                        'tight' => true,
                    )
                );
            }
            $this->render_network_toggle_row(
                'wpcomments_enable_role_badge',
                __('用户角色徽章', 'wpcomments'),
                $enable_role_badge,
                __('在评论者姓名旁显示其站点角色标识。', 'wpcomments'),
                'user',
                $disable_comments
            );
            $this->render_network_toggle_row(
                'wpcomments_enable_report_comments',
                __('评论举报系统', 'wpcomments'),
                $enable_report_comments,
                __('允许用户举报不当评论，达到阈值后自动转为待审核状态。', 'wpcomments'),
                'warn',
                $disable_comments
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();

                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('举报策略参数', 'wpcomments'),
                        'icon'  => 'shield-check',
                    )
                );
            }
            $field_row_html = WPComments_Suite_Integration::field_row_html(
                array(
                    'id'           => 'wpcomments-net-report-logged-in',
                    'label'        => __('仅登录用户可举报', 'wpcomments'),
                    'tip'          => __('开启后，未登录访客无法发起举报。', 'wpcomments'),
                    'type'         => 'toggle',
                    'control_html' => WPComments_Suite_Integration::switch_html(
                        array(
                            'id'       => 'wpcomments-net-report-logged-in',
                            'name'     => 'wpcomments_report_logged_in_only',
                            'checked'  => $logged_in_only,
                            'disabled' => $disable_comments,
                        )
                    ),
                )
            );
            echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
            $field_row_html = WPComments_Suite_Integration::field_row_html(
                array(
                    'id'           => 'wpcomments-net-report-interval',
                    'label'        => __('最小举报间隔（分钟）', 'wpcomments'),
                    'tip'          => __('同一主体针对同一评论的最小举报间隔，默认 10 分钟。', 'wpcomments'),
                    'type'         => 'number',
                    'control_html' => '<input type="number" id="wpcomments-net-report-interval" name="wpcomments_report_min_interval" value="' . esc_attr((string) $min_interval) . '" min="1" max="1440"' . disabled($disable_comments, true, false) . '>',
                )
            );
            echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
            $field_row_html = WPComments_Suite_Integration::field_row_html(
                array(
                    'id'           => 'wpcomments-net-report-retention',
                    'label'        => __('举报数据保留天数', 'wpcomments'),
                    'tip'          => __('超过设定天数的举报记录将由每日任务自动清理。', 'wpcomments'),
                    'type'         => 'number',
                    'control_html' => '<input type="number" id="wpcomments-net-report-retention" name="wpcomments_report_retention_days" value="' . esc_attr((string) $retention_days) . '" min="1" max="3650"' . disabled($disable_comments, true, false) . '>',
                )
            );
            echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
            $field_row_html = WPComments_Suite_Integration::field_row_html(
                array(
                    'id'           => 'wpcomments-net-report-privacy',
                    'label'        => __('举报隐私提示文案', 'wpcomments'),
                    'tip'          => __('用于前台举报按钮的悬浮提示与无障碍描述。', 'wpcomments'),
                    'desc'         => __('支持 {days} 变量，展示时自动替换为保留天数。', 'wpcomments'),
                    'control_html' => '<input type="text" id="wpcomments-net-report-privacy" name="wpcomments_report_privacy_notice" value="' . esc_attr($privacy_notice) . '"' . disabled($disable_comments, true, false) . '>',
                )
            );
            echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            $this->render_submit_bar(__('保存功能设置', 'wpcomments'));
            ?>
        </form>
        <?php
    }

}
