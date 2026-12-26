<?php
/**
 * WPComments Settings Extra Tabs (Management, Notifications, Advanced, Help) Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Settings_Tabs_Extra_Trait
{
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

                $display       = WPComments_Suite_Integration::display();
                $whitelabel    = !empty($display['whitelabel']);
                $wpcy_active   = self::is_required_plugin_active('wp-china-yes');
                $wpmind_active = self::is_required_plugin_active('wpmind');
                $wpcy_sync_on  = !empty(get_option('wpcomments_wpcy_suite_sync', 0));
                $ai_mod_on     = !empty(get_option('wpcomments_ai_moderation', 0));

                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('生态协同与 AI 智能复核', 'wpcomments'),
                        'icon'  => 'sparkle',
                        'tile'  => false,
                        'tight' => true,
                    )
                );

                \Wenpai_Admin_UI::row(
                    array(
                        'icon'         => 'plug',
                        'title'        => __('套件白标与诊断汇总', 'wpcomments'),
                        'tip'          => __('隐藏官方外链、收纳至统一文派菜单，并将评论拦截与举报状态汇总至全站诊断。', 'wpcomments'),
                        'class'        => $wpcy_active ? '' : 'is-disabled',
                        'attrs'        => array(
                            'data-wenpai-requires-plugin' => 'wp-china-yes',
                            'data-wenpai-plugin-locked'   => $wpcy_active ? '0' : '1',
                        ),
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'       => 'wpcomments-wpcy-suite-sync',
                                'name'     => 'wpcomments_wpcy_suite_sync',
                                'checked'  => $wpcy_sync_on,
                                'disabled' => !$wpcy_active,
                            )
                        ),
                    )
                );
                \Wenpai_Admin_UI::unlock_gate(
                    array(
                        'requires_plugin' => 'wp-china-yes',
                        'active'          => $wpcy_active,
                        'feature_desc'    => $wpcy_active
                            ? __('已联动文派叶子，白标与诊断同步已就绪。', 'wpcomments')
                            : __('启用文派叶子，隐藏官方链并汇总评论状态。', 'wpcomments'),
                        'manage_label'    => __('打开设置', 'wpcomments'),
                        'inline'          => true,
                        'whitelabel'      => $whitelabel,
                    )
                );

                \Wenpai_Admin_UI::row(
                    array(
                        'icon'         => 'sparkle',
                        'title'        => __('AI 垃圾评论复核与回复草稿', 'wpcomments'),
                        'tip'          => __('复用站内统一模型路由，自动复核疑似垃圾评论并辅助生成常用回复草稿。', 'wpcomments'),
                        'class'        => $wpmind_active ? '' : 'is-disabled',
                        'attrs'        => array(
                            'data-wenpai-requires-plugin' => 'wpmind',
                            'data-wenpai-plugin-locked'   => $wpmind_active ? '0' : '1',
                        ),
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'       => 'wpcomments-ai-moderation',
                                'name'     => 'wpcomments_ai_moderation',
                                'checked'  => $ai_mod_on,
                                'disabled' => !$wpmind_active,
                            )
                        ),
                    )
                );
                \Wenpai_Admin_UI::unlock_gate(
                    array(
                        'requires_plugin' => 'wpmind',
                        'active'          => $wpmind_active,
                        'feature_desc'    => $wpmind_active
                            ? __('已联动文派心思统一模型路由。', 'wpcomments')
                            : __('启用文派心思，复用模型路由执行语义复核。', 'wpcomments'),
                        'manage_label'    => __('打开设置', 'wpcomments'),
                        'inline'          => true,
                        'whitelabel'      => $whitelabel,
                    )
                );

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
                        'body'  => __('当网络管理员在「网络管理 → 设置 → 文派品注」中锁定了指定选项时，子站点对应开关将展示为只读状态并以网络配置为准。', 'wpcomments'),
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
                'slug'             => 'wpcomments',
                'whitelabel'       => $whitelabel,
                'quick_links'      => $quick_links,
                'telemetry_opt_in' => class_exists(__NAMESPACE__ . '\\WPComments_Telemetry', false)
                    ? WPComments_Telemetry::help_page_config($display)
                    : array(),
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

        \Wenpai_Admin_UI::affiliated_plugins(
            array(
                'current_slug'    => 'wpcomments',
                'title'           => __('生态协同插件', 'wpcomments'),
                'only'            => array('wp-china-yes', 'wpavatar', 'wpcaptcha', 'wpmind'),
                'show_all_drawer' => false,
                'show_partners'   => false,
                'whitelabel'      => $whitelabel,
                'attrs'           => array('id' => 'wpcy-synergy'),
                'synergies'       => array(
                    'wp-china-yes' => __('统一管理站点加速、更新源与诊断信息', 'wpcomments'),
                    'wpavatar'     => __('加速评论区用户头像加载并提供本地缓存兜底', 'wpcomments'),
                    'wpcaptcha'    => __('为评论表单提供验证码与垃圾评论拦截防护', 'wpcomments'),
                    'wpmind'       => __('提供 AI 智能垃圾评论复核与常用回复草稿辅助', 'wpcomments'),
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

}
