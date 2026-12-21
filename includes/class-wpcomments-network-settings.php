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

/**
 * Multisite Network Settings Page (wenpai-admin-ui 4.0 Shell).
 */
class WPComments_Network_Settings
{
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
        $this->init_tabs();
        add_action('network_admin_menu', array($this, 'add_network_admin_menu'));
        add_action('network_admin_edit_wpcomments_network_settings', array($this, 'save_network_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }

    /**
     * Initialize network settings tabs.
     *
     * @return void
     */
    private function init_tabs(): void
    {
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
                'description' => __('配置网络级常用回复、待审清理、置顶评论与合规辅助开关。', 'wpcomments'),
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
            'mark_html'      => $kit_icon('feedback'),
            'home_url'       => WPComments_Suite_Integration::network_settings_url(array('tab' => 'network')),
            'current'        => $active_tab,
            'row_icon_style' => 'bare',
            'tabs'           => $shell_tabs,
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
        $control_html = WPComments_Suite_Integration::switch_html(
            array(
                'id'       => 'wpcomments-net-' . sanitize_key($name),
                'name'     => $name,
                'checked'  => $checked,
                'disabled' => $disabled,
            )
        );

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
            echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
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
            echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                array(
                    'id'           => 'wpcomments-net-report-interval',
                    'label'        => __('最小举报间隔（分钟）', 'wpcomments'),
                    'tip'          => __('同一主体针对同一评论的最小举报间隔，默认 10 分钟。', 'wpcomments'),
                    'type'         => 'number',
                    'control_html' => '<input type="number" id="wpcomments-net-report-interval" name="wpcomments_report_min_interval" value="' . esc_attr((string) $min_interval) . '" min="1" max="1440"' . disabled($disable_comments, true, false) . '>',
                )
            );
            echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                array(
                    'id'           => 'wpcomments-net-report-retention',
                    'label'        => __('举报数据保留天数', 'wpcomments'),
                    'tip'          => __('超过设定天数的举报记录将由每日任务自动清理。', 'wpcomments'),
                    'type'         => 'number',
                    'control_html' => '<input type="number" id="wpcomments-net-report-retention" name="wpcomments_report_retention_days" value="' . esc_attr((string) $retention_days) . '" min="1" max="3650"' . disabled($disable_comments, true, false) . '>',
                )
            );
            echo WPComments_Suite_Integration::field_row_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                array(
                    'id'           => 'wpcomments-net-report-privacy',
                    'label'        => __('举报隐私提示文案', 'wpcomments'),
                    'tip'          => __('用于前台举报按钮的悬浮提示与无障碍描述。', 'wpcomments'),
                    'desc'         => __('支持 {days} 变量，展示时自动替换为保留天数。', 'wpcomments'),
                    'control_html' => '<input type="text" id="wpcomments-net-report-privacy" name="wpcomments_report_privacy_notice" value="' . esc_attr($privacy_notice) . '"' . disabled($disable_comments, true, false) . '>',
                )
            );
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_close();
            }
            $this->render_submit_bar(__('保存功能设置', 'wpcomments'));
            ?>
        </form>
        <?php
    }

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

    /**
     * Save network settings POST submission (all option keys preserved verbatim).
     *
     * @return void
     */
    public function save_network_settings(): void
    {
        if (!isset($_POST['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['_wpnonce'])), 'wpcomments_network_settings_nonce')) {
            wp_die(esc_html__('安全验证失败', 'wpcomments'));
        }

        if (!current_user_can('manage_network_options')) {
            wp_die(esc_html__('权限不足', 'wpcomments'));
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per key below.
        $request = wp_unslash($_POST);
        $tab     = isset($request['tab']) ? sanitize_key((string) $request['tab']) : 'network';

        switch ($tab) {
            case 'network':
                $network_enabled = !empty($request['wpcomments_network_enabled']);
                $network_enforce = !empty($request['wpcomments_network_enforce']);
                $allowed_options = array(
                    'wpcomments_disable_comments',
                    'wpcomments_enable_validation',
                    'wpcomments_enable_remove_website_field',
                    'wpcomments_enable_private_comments',
                    'wpcomments_enable_comment_limiter',
                    'wpcomments_enable_role_badge',
                    'wpcomments_enable_report_comments',
                    'wpcomments_report_logged_in_only',
                    'wpcomments_report_min_interval',
                    'wpcomments_report_retention_days',
                    'wpcomments_report_privacy_notice',
                    'wpcomments_enable_delete_pending',
                    'wpcomments_enable_frequently_replies',
                    'wpcomments_enable_moderation_info',
                    'wpcomments_enable_sticky_comments',
                    'wpcomments_enable_gongan_beian',
                    'wpcomments_enable_email_notification',
                );
                $controlled_options = isset($request['wpcomments_network_controlled_options'])
                    ? array_values(
                        array_intersect(
                            $allowed_options,
                            array_map('sanitize_key', (array) $request['wpcomments_network_controlled_options'])
                        )
                    )
                    : array();

                update_site_option('wpcomments_network_enabled', $network_enabled);
                update_site_option('wpcomments_network_enforce', $network_enforce);
                update_site_option('wpcomments_network_controlled_options', $controlled_options);
                break;

            case 'basic':
                $disable_comments    = !empty($request['wpcomments_disable_comments']);
                $allow_site_override = !empty($request['wpcomments_allow_site_override']);

                update_site_option('wpcomments_disable_comments', $disable_comments);
                update_site_option('wpcomments_allow_site_override', $allow_site_override);

                $current_validation     = (bool) get_site_option('wpcomments_enable_validation', false);
                $current_remove_website = (bool) get_site_option('wpcomments_enable_remove_website_field', false);
                $current_private        = (bool) get_site_option('wpcomments_enable_private_comments', false);
                $current_limiter        = (bool) get_site_option('wpcomments_enable_comment_limiter', false);

                $enable_validation           = array_key_exists('wpcomments_enable_validation', $request) ? !empty($request['wpcomments_enable_validation']) : $current_validation;
                $enable_remove_website_field = array_key_exists('wpcomments_enable_remove_website_field', $request) ? !empty($request['wpcomments_enable_remove_website_field']) : $current_remove_website;
                $enable_private_comments     = array_key_exists('wpcomments_enable_private_comments', $request) ? !empty($request['wpcomments_enable_private_comments']) : $current_private;
                $enable_comment_limiter      = array_key_exists('wpcomments_enable_comment_limiter', $request) ? !empty($request['wpcomments_enable_comment_limiter']) : $current_limiter;

                if ($disable_comments) {
                    $enable_validation           = $current_validation;
                    $enable_remove_website_field = $current_remove_website;
                    $enable_private_comments     = $current_private;
                    $enable_comment_limiter      = $current_limiter;
                }

                update_site_option('wpcomments_enable_validation', $enable_validation);
                update_site_option('wpcomments_enable_remove_website_field', $enable_remove_website_field);
                update_site_option('wpcomments_enable_private_comments', $enable_private_comments);
                update_site_option('wpcomments_enable_comment_limiter', $enable_comment_limiter);
                break;

            case 'features':
                $enable_role_badge      = !empty($request['wpcomments_enable_role_badge']);
                $enable_report_comments = !empty($request['wpcomments_enable_report_comments']);
                $report_logged_in_only  = !empty($request['wpcomments_report_logged_in_only']);
                $report_min_interval    = isset($request['wpcomments_report_min_interval']) ? min(1440, absint($request['wpcomments_report_min_interval'])) : 10;
                $report_retention_days  = isset($request['wpcomments_report_retention_days']) ? max(1, min(3650, absint($request['wpcomments_report_retention_days']))) : 90;

                update_site_option('wpcomments_enable_role_badge', $enable_role_badge);
                update_site_option('wpcomments_enable_report_comments', $enable_report_comments);
                update_site_option('wpcomments_report_logged_in_only', $report_logged_in_only);
                update_site_option('wpcomments_report_min_interval', $report_min_interval);
                update_site_option('wpcomments_report_retention_days', $report_retention_days);
                if (isset($request['wpcomments_report_privacy_notice'])) {
                    update_site_option('wpcomments_report_privacy_notice', sanitize_text_field((string) $request['wpcomments_report_privacy_notice']));
                }
                break;

            case 'management':
                update_site_option('wpcomments_enable_delete_pending', !empty($request['wpcomments_enable_delete_pending']));
                update_site_option('wpcomments_enable_frequently_replies', !empty($request['wpcomments_enable_frequently_replies']));
                update_site_option('wpcomments_enable_moderation_info', !empty($request['wpcomments_enable_moderation_info']));
                update_site_option('wpcomments_enable_sticky_comments', !empty($request['wpcomments_enable_sticky_comments']));
                update_site_option('wpcomments_enable_gongan_beian', !empty($request['wpcomments_enable_gongan_beian']));
                break;

            case 'notifications':
                update_site_option('wpcomments_enable_email_notification', !empty($request['wpcomments_enable_email_notification']));
                break;
        }

        wp_safe_redirect(
            WPComments_Suite_Integration::network_settings_url(
                array(
                    'settings-updated' => 'true',
                    'tab'              => $tab,
                )
            )
        );
        exit;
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
