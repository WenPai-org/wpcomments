<?php
/**
 * WPComments Settings Core Tabs (Basic & Features) Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Settings_Tabs_Core_Trait
{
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
                $field_row_html = WPComments_Suite_Integration::field_row_html(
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
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-private-label-text',
                        'label'        => __('复选框标签文案', 'wpcomments'),
                        'tip'          => __('显示在前台评论表单私密复选框旁的提示文案。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-private-label-text" name="wpcomments_private_comment_options[label_text]" value="' . esc_attr((string) ($private_options['label_text'] ?? __('Keep this comment private (visible to site owners only)', 'wpcomments'))) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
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
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-limiter-min',
                        'label'        => __('最小字符数', 'wpcomments'),
                        'tip'          => __('单条评论允许提交的最少字符数（范围 1 至 500）。', 'wpcomments'),
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-limiter-min" name="wpcomments_comment_limiter_options[minimum_characters]" value="' . esc_attr((string) ($limiter_options['minimum_characters'] ?? 20)) . '" min="1" max="500">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-limiter-max',
                        'label'        => __('最大字符数', 'wpcomments'),
                        'tip'          => __('单条评论允许提交的最多字符数（范围 50 至 5000，须大于最小值）。', 'wpcomments'),
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-limiter-max" name="wpcomments_comment_limiter_options[maximum_characters]" value="' . esc_attr((string) ($limiter_options['maximum_characters'] ?? 1000)) . '" min="50" max="5000">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-limiter-min-msg',
                        'label'        => __('字数不足提示', 'wpcomments'),
                        'tip'          => __('评论字数低于最小字符数时展示给访客的提示文案。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-limiter-min-msg" name="wpcomments_comment_limiter_options[minimum_message]" value="' . esc_attr((string) ($limiter_options['minimum_message'] ?? __('Your comment is below the minimum allowed limit. Please try to be more expressive.', 'wpcomments'))) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-limiter-max-msg',
                        'label'        => __('字数超限提示', 'wpcomments'),
                        'tip'          => __('评论字数超过最大字符数时展示给访客的提示文案。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments-limiter-max-msg" name="wpcomments_comment_limiter_options[maximum_message]" value="' . esc_attr((string) ($limiter_options['maximum_message'] ?? __('Your comment exceeds the maximum limit allowed. Please try to reduce it.', 'wpcomments'))) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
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
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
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
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-report-threshold',
                        'label'        => __('自动转审阈值', 'wpcomments'),
                        'tip'          => __('同一评论累计被举报达到此次数后，自动移入待审核列表。', 'wpcomments'),
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-report-threshold" name="wpcomments_report_threshold" value="' . esc_attr((string) $val_threshold) . '" min="1" max="50">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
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
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-report-min-interval',
                        'label'        => __('最小举报间隔（分钟）', 'wpcomments'),
                        'tip'          => __('同一登录用户或来源 IP 连续举报之间的最短冷却时间，默认 10 分钟。', 'wpcomments'),
                        'desc'         => $locked_min_interval ? __('由多站点网络管理员统一控制', 'wpcomments') : '',
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-report-min-interval" name="wpcomments_report_min_interval" value="' . esc_attr((string) $val_min_interval) . '" min="1" max="1440"' . disabled($locked_min_interval, true, false) . '>',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-report-retention',
                        'label'        => __('举报数据保留天数', 'wpcomments'),
                        'tip'          => __('超过设定天数的历史举报记录会由每日计划任务自动清理。', 'wpcomments'),
                        'desc'         => $locked_retention ? __('由多站点网络管理员统一控制', 'wpcomments') : '',
                        'type'         => 'number',
                        'control_html' => '<input type="number" id="wpcomments-report-retention" name="wpcomments_report_retention_days" value="' . esc_attr((string) $val_retention) . '" min="1" max="3650"' . disabled($locked_retention, true, false) . '>',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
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
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_close();
                }
                ?>
            </div>

            <?php $this->render_form_submit_bar(); ?>
        </form>
        <?php
    }

}
