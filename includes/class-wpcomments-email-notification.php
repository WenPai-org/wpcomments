<?php
/**
 * Email notification functionality.
 *
 * @package WPComments
 * @since   1.0.0
 */

namespace WPComments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPComments_Email_Notification
 *
 * Handles email notification functionality for comments.
 */
class WPComments_Email_Notification {
    
    const VERSION = '1.0.0';

    /** @var bool */
    private static $hooks_registered = false;
    
    public function __construct() {
        if (self::$hooks_registered) {
            return;
        }
        self::$hooks_registered = true;
        add_action('wp_insert_comment', array($this, 'comment_notification'), 99, 2);
        add_action('wp_set_comment_status', array($this, 'comment_status_update'), 99, 2);
        add_filter('preprocess_comment', array($this, 'verify_comment_meta_data'));
        add_filter('comment_form_default_fields', array($this, 'comment_fields'));
        add_filter('comment_form_submit_field', array($this, 'comment_fields_logged_in'));
        add_action('comment_post', array($this, 'persist_subscription_opt_in'));
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_wpcomments_unsubscribe', array($this, 'ajax_unsubscribe'));
        add_action('wp_ajax_nopriv_wpcomments_unsubscribe', array($this, 'ajax_unsubscribe'));
    }
    
    public function init() {
        $request_uri = isset($_SERVER['REQUEST_URI'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']))
            : '';
        if (preg_match('/wpcomments\/unsubscribe/', $request_uri)) {
            $comment_id = (int) filter_input(INPUT_GET, 'comment', FILTER_SANITIZE_NUMBER_INT);
            $comment = get_comment($comment_id);

            if (!$comment) {
                echo 'Invalid request.';
                exit;
            }

            $user_key = sanitize_text_field((string) filter_input(INPUT_GET, 'key', FILTER_UNSAFE_RAW));
            $real_key = $this->secret_key($comment_id);

            if (!$user_key || !hash_equals($real_key, $user_key)) {
                echo 'Invalid request.';
                exit;
            }

            $uri = get_permalink((int) $comment->comment_post_ID);
            $this->persist_subscription_opt_out($comment_id);
            wp_safe_redirect($uri ?: home_url('/'));
            exit;
        }
    }
    
    public function add_admin_menu() {
        add_comments_page(
            __('评论订阅管理', 'wpcomments'),
            __('评论订阅', 'wpcomments'),
            'manage_options',
            'wpcomments_email_subscriptions',
            array($this, 'output_admin_subscriptions_page')
        );
    }
    
    public function output_admin_subscriptions_page() {
        if (!class_exists('WP_List_Table')) {
            require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
        }
        
        require_once WPCOMMENTS_PATH . 'includes/class-wpcomments-subscriptions-table.php';
        
        $subscriptions_table = new WPComments_Subscriptions_Table();
        $subscriptions_table->prepare_items();
        
        WPComments_Suite_Integration::open_secondary_shell(
            __('订阅列表', 'wpcomments'),
            __('查看和管理评论回复邮件订阅记录。', 'wpcomments'),
            'subscriptions'
        );
        if (class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::card_open(
                array(
                    'title' => __('评论订阅管理', 'wpcomments'),
                    'icon'  => 'feedback',
                )
            );
        }
        echo '<form method="post">';
        $subscriptions_table->display();
        echo '</form>';
        if (class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::card_close();
        }
        WPComments_Suite_Integration::close_secondary_shell();
    }
    
    public function output_admin_settings_page(array $args = array()) {
        $settings           = $this->get_all_settings();
        $show_enable_toggle = !empty($args['show_enable_toggle']);
        $enable_checked     = isset($args['enable_checked']) ? (bool) $args['enable_checked'] : (bool) WPComments_Suite_Integration::effective_setting('wpcomments_enable_email_notification', false);
        $enable_locked      = !empty($args['enable_locked']);
        $subscriptions_url  = admin_url('edit-comments.php?page=wpcomments_email_subscriptions');
        $subs_btn           = class_exists('Wenpai_Admin_UI', false)
            ? \Wenpai_Admin_UI::button_html(
                array(
                    'label'   => __('订阅列表', 'wpcomments'),
                    'href'    => $subscriptions_url,
                    'variant' => 'ghost',
                    'size'    => 'sm',
                )
            )
            : '';
        ?>
        <form method="post" action="" id="wpcomments-email-settings-form" class="wenpai-stack">
            <?php wp_nonce_field('wpcomments_email_settings', 'wpcomments_email_nonce'); ?>

            <?php if ($show_enable_toggle && class_exists('Wenpai_Admin_UI', false)) : ?>
                <?php
                \Wenpai_Admin_UI::card_open(
                    array(
                        'title' => __('邮件通知模块', 'wpcomments'),
                        'icon'  => 'feedback',
                        'tight' => true,
                    )
                );
                \Wenpai_Admin_UI::row(
                    array(
                        'icon'         => 'feedback',
                        'title'        => __('启用评论邮件通知', 'wpcomments'),
                        'tip'          => __('开启后，站点可向管理员推送新评论提醒，并允许评论者订阅后续回复通知。', 'wpcomments'),
                        'desc'         => $enable_locked ? __('由多站点网络管理员统一控制', 'wpcomments') : '',
                        'control_html' => $subs_btn . WPComments_Suite_Integration::switch_html(
                            array(
                                'id'       => 'wpcomments-wpcomments_enable_email_notification',
                                'name'     => 'wpcomments_enable_email_notification',
                                'checked'  => $enable_checked,
                                'disabled' => $enable_locked,
                            )
                        ),
                    )
                );
                \Wenpai_Admin_UI::card_close();
                ?>
            <?php endif; ?>

            <div id="wpcomments-email-options-card" class="wenpai-stack"<?php echo (!$show_enable_toggle || $enable_checked) ? '' : ' hidden'; ?>>
                <?php
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_open(
                        array(
                            'title' => __('通知与订阅规则', 'wpcomments'),
                            'icon'  => 'settings',
                        )
                    );
                }
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-email-admin-notification',
                        'label'        => __('管理员新评论提醒', 'wpcomments'),
                        'tip'          => __('有新评论提交时向指定管理员邮箱发送提醒邮件。', 'wpcomments'),
                        'type'         => 'toggle',
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'      => 'wpcomments-email-admin-notification',
                                'name'    => 'wpcomments_email_admin_notification',
                                'checked' => !empty($settings['admin_notification']),
                            )
                        ),
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments_email_admin_email',
                        'label'        => __('管理员接收邮箱', 'wpcomments'),
                        'desc'         => __('留空使用网站默认管理员邮箱。', 'wpcomments'),
                        'type'         => 'email',
                        'control_html' => '<input type="email" id="wpcomments_email_admin_email" name="wpcomments_email_admin_email" value="' . esc_attr((string) $settings['admin_email']) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-email-default-subscribe',
                        'label'        => __('默认勾选回复订阅', 'wpcomments'),
                        'tip'          => __('开启后，前台评论表单中的「有人回复时邮件通知我」复选框默认选中。', 'wpcomments'),
                        'type'         => 'toggle',
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'      => 'wpcomments-email-default-subscribe',
                                'name'    => 'wpcomments_email_default_subscribe',
                                'checked' => !empty($settings['default_subscribe']),
                            )
                        ),
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments-email-gdpr-enabled',
                        'label'        => __('合规协议同意复选框', 'wpcomments'),
                        'tip'          => __('开启后，提交评论前须勾选合规协议同意项（GDPR 合规辅助）。', 'wpcomments'),
                        'type'         => 'toggle',
                        'control_html' => WPComments_Suite_Integration::switch_html(
                            array(
                                'id'      => 'wpcomments-email-gdpr-enabled',
                                'name'    => 'wpcomments_email_gdpr_enabled',
                                'checked' => !empty($settings['gdpr_enabled']),
                            )
                        ),
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments_email_privacy_url',
                        'label'        => __('合规说明页面地址', 'wpcomments'),
                        'tip'          => __('合规协议同意复选框中展示的完整链接地址。', 'wpcomments'),
                        'type'         => 'url',
                        'control_html' => '<input type="url" id="wpcomments_email_privacy_url" name="wpcomments_email_privacy_url" value="' . esc_attr((string) $settings['privacy_url']) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_close();

                    \Wenpai_Admin_UI::card_open(
                        array(
                            'title' => __('发件人与邮件主题', 'wpcomments'),
                            'icon'  => 'info',
                        )
                    );
                }
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments_email_from_email',
                        'label'        => __('发件人邮箱', 'wpcomments'),
                        'desc'         => __('留空使用 WordPress 默认发件人邮箱。', 'wpcomments'),
                        'type'         => 'email',
                        'control_html' => '<input type="email" id="wpcomments_email_from_email" name="wpcomments_email_from_email" value="' . esc_attr((string) $settings['from_email']) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments_email_from_name',
                        'label'        => __('发件人名称', 'wpcomments'),
                        'desc'         => __('留空使用当前网站名称。', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments_email_from_name" name="wpcomments_email_from_name" value="' . esc_attr((string) $settings['from_name']) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().

                $subject_control = class_exists('Wenpai_Admin_UI', false)
                    ? \Wenpai_Admin_UI::seg_radio_html(
                        array(
                            'name'  => 'wpcomments_email_subject_type',
                            'value' => (string) $settings['subject_type'],
                            'items' => array(
                                'default' => __('默认格式', 'wpcomments'),
                                'custom'  => __('自定义主题', 'wpcomments'),
                            ),
                        )
                    )
                    : '<label><input type="radio" name="wpcomments_email_subject_type" value="default"' . checked('default', $settings['subject_type'], false) . '> ' . esc_html__('默认格式', 'wpcomments') . '</label>'
                        . ' <label><input type="radio" name="wpcomments_email_subject_type" value="custom"' . checked('custom', $settings['subject_type'], false) . '> ' . esc_html__('自定义主题', 'wpcomments') . '</label>';

                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'label'        => __('回复邮件主题模式', 'wpcomments'),
                        'tip'          => __('选择使用默认标题模板，或自定义评论回复提醒邮件主题。', 'wpcomments'),
                        'type'         => 'radio',
                        'control_html' => $subject_control,
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                $field_row_html = WPComments_Suite_Integration::field_row_html(
                    array(
                        'id'           => 'wpcomments_email_custom_subject',
                        'row_id'       => 'wpcomments-custom-subject-row',
                        'hidden'       => 'custom' !== $settings['subject_type'],
                        'label'        => __('自定义邮件主题', 'wpcomments'),
                        'desc'         => __('可用变量：{site_name}、{post_title}、{comment_author}', 'wpcomments'),
                        'control_html' => '<input type="text" id="wpcomments_email_custom_subject" name="wpcomments_email_custom_subject" value="' . esc_attr((string) $settings['custom_subject']) . '">',
                    )
                );
                echo $field_row_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::card_close();
                }
                ?>
            </div>

            <?php if (class_exists('Wenpai_Admin_UI', false)) : ?>
                <div class="wenpai-row">
                    <?php
                    \Wenpai_Admin_UI::button(
                        array(
                            'label'   => __('保存设置', 'wpcomments'),
                            'variant' => 'primary',
                            'type'    => 'submit',
                        )
                    );
                    ?>
                </div>
            <?php else : ?>
                <?php submit_button(__('保存设置', 'wpcomments')); ?>
            <?php endif; ?>
        </form>
        <?php
    }
    
    public function comment_notification($comment_id, $comment, $send_admin_notification = true) {
        if (!$comment instanceof \WP_Comment) {
            return;
        }

        $post = get_post((int) $comment->comment_post_ID);
        if (!$post) {
            return;
        }

        if ($send_admin_notification && in_array($comment->comment_approved, array('0', '1'), true)) {
            $this->send_admin_notification_email($comment, $post);
        }

        if ($comment->comment_approved !== '1') {
            return;
        }

        if ($comment->comment_parent == 0) {
            return;
        }

        $parent_comment = get_comment($comment->comment_parent);
        if (!$parent_comment) {
            return;
        }

        $subscription_status = get_comment_meta((int) $parent_comment->comment_ID, 'wpcomments_subscribe_to_comment', true);
        if ($subscription_status !== 'on') {
            return;
        }

        if ($parent_comment->comment_author_email === $comment->comment_author_email) {
            return;
        }

        $this->send_notification_email($parent_comment, $comment, $post);
    }
    
    public function comment_status_update($comment_id, $comment_status) {
        $comment = get_comment($comment_id);

        if ('approve' === $comment_status && $comment instanceof \WP_Comment) {
            // Admins were notified when the comment was created. Approval only
            // unlocks reply notifications and must not send a duplicate admin mail.
            $this->comment_notification($comment->comment_ID, $comment, false);
        }
    }
    
    public function comment_fields($fields) {
        // Logged-in forms receive these fields through comment_form_submit_field.
        if (is_user_logged_in()) {
            return $fields;
        }

        $label = apply_filters('wpcomments_email_checkbox_label', '有人回复时邮件通知我');
        $checked = $this->get_default_checked() ? 'checked' : '';

        $subscribe_html = '<p class="comment-form-comment-subscribe"><label for="wpcomments_subscribe_to_comment"><input id="wpcomments_subscribe_to_comment" name="wpcomments_subscribe_to_comment" type="checkbox" value="on" ' . $checked . '>' . wp_kses_post($label) . '</label></p>';

        $fields['wpcomments_subscribe_to_comment'] = apply_filters('wpcomments_comment_subscribe_html', $subscribe_html, $label, $this->get_default_checked());

        if ($this->get_display_gdpr_notice()) {
            $fields['wpcomments_gdpr'] = $this->render_gdpr_notice();
        }

        return $fields;
    }
    
    public function comment_fields_logged_in($submit_field) {
        $checkbox = '';

        // Some comment-form integrations apply the submit-field filter more than once.
        if (false !== strpos($submit_field, 'name="wpcomments_subscribe_to_comment"')) {
            return $submit_field;
        }

        if (is_user_logged_in()) {
            $label = apply_filters('wpcomments_email_checkbox_label', '有人回复时邮件通知我');
            $checked = $this->get_default_checked() ? 'checked' : '';

            $subscribe_html = '<p class="comment-form-comment-subscribe"><label for="wpcomments_subscribe_to_comment"><input id="wpcomments_subscribe_to_comment" name="wpcomments_subscribe_to_comment" type="checkbox" value="on" ' . $checked . '>' . wp_kses_post($label) . '</label></p>';

            $checkbox = apply_filters('wpcomments_comment_subscribe_html', $subscribe_html, $label, $this->get_default_checked());

            if ($this->get_display_gdpr_notice()) {
                $checkbox .= $this->render_gdpr_notice();
            }
        }

        return $checkbox . $submit_field;
    }
    
    public function persist_subscription_opt_in($comment_id) {
        $subscribed = 'on' === sanitize_key(comment_request_value('wpcomments_subscribe_to_comment'));
        if (!$subscribed) {
            delete_comment_meta($comment_id, 'wpcomments_subscribe_to_comment');
            return true;
        }
        if (!verify_comment_context_nonce()) {
            wp_die(esc_html__('Security check failed.', 'wpcomments'), '', array('response' => 403));
        }

        return update_comment_meta($comment_id, 'wpcomments_subscribe_to_comment', 'on');
    }
    
    public function persist_subscription_opt_out($comment_id) {
        return delete_comment_meta($comment_id, 'wpcomments_subscribe_to_comment');
    }
    
    public function verify_comment_meta_data($comment) {
        if ($this->get_display_gdpr_notice() && !is_admin()) {
            $accepted = '1' === sanitize_key(comment_request_value('wpcomments_gdpr'));
            if (!$accepted || !verify_comment_context_nonce()) {
                wp_die(esc_html__('错误：您必须同意条款才能发送评论。请点击浏览器的返回按钮，如果您同意条款请重新提交您的评论。', 'wpcomments'));
            }
        }
        return $comment;
    }
    
    private function send_notification_email($parent_comment, $reply_comment, $post) {
        $email = apply_filters('wpcomments_notification_email', $parent_comment->comment_author_email, $parent_comment, $reply_comment, $post);
        $subject = apply_filters('wpcomments_notification_subject', $this->get_email_subject($post), $parent_comment, $reply_comment, $post);
        $body = apply_filters('wpcomments_notification_body', $this->get_email_body($parent_comment, $reply_comment, $post), $parent_comment, $reply_comment, $post);
        
        add_filter('wp_mail_content_type', array($this, 'mail_content_type_filter'));
        
        $from_email = $this->get_setting('wpcomments_email_from_email', '');
        $from_name  = $this->get_setting('wpcomments_email_from_name', '');
        if (!empty($from_email)) {
            add_filter('wp_mail_from', array($this, 'mail_from_filter'));
        }
        if (!empty($from_name)) {
            add_filter('wp_mail_from_name', array($this, 'mail_from_name_filter'));
        }
        
        $mail_sent = wp_mail($email, $subject, $body);
        
        do_action('wpcomments_after_notification_sent', $mail_sent, $email, $subject, $body, $parent_comment, $reply_comment, $post);
        
        remove_filter('wp_mail_content_type', array($this, 'mail_content_type_filter'));
        if (!empty($from_email)) {
            remove_filter('wp_mail_from', array($this, 'mail_from_filter'));
        }
        if (!empty($from_name)) {
            remove_filter('wp_mail_from_name', array($this, 'mail_from_name_filter'));
        }
    }
    
    private function send_admin_notification_email($comment, $post) {
        if (!$this->get_setting('wpcomments_email_admin_notification', false)) {
            return;
        }
        
        $admin_email = $this->get_setting('wpcomments_email_admin_email', get_option('admin_email'));
        if (empty($admin_email)) {
            return;
        }
        
        $subject = apply_filters('wpcomments_admin_notification_subject', $this->get_admin_email_subject($post), $comment, $post);
        $body = apply_filters('wpcomments_admin_notification_body', $this->get_admin_email_body($comment, $post), $comment, $post);
        
        add_filter('wp_mail_content_type', array($this, 'mail_content_type_filter'));
        
        $from_email = $this->get_setting('wpcomments_email_from_email', '');
        $from_name  = $this->get_setting('wpcomments_email_from_name', '');
        if (!empty($from_email)) {
            add_filter('wp_mail_from', array($this, 'mail_from_filter'));
        }
        if (!empty($from_name)) {
            add_filter('wp_mail_from_name', array($this, 'mail_from_name_filter'));
        }
        
        $mail_sent = wp_mail($admin_email, $subject, $body);
        
        do_action('wpcomments_after_admin_notification_sent', $mail_sent, $admin_email, $subject, $body, $comment, $post);
        
        remove_filter('wp_mail_content_type', array($this, 'mail_content_type_filter'));
        if (!empty($from_email)) {
            remove_filter('wp_mail_from', array($this, 'mail_from_filter'));
        }
        if (!empty($from_name)) {
            remove_filter('wp_mail_from_name', array($this, 'mail_from_name_filter'));
        }
    }
    
    private function get_admin_email_body($comment, $post) {
        $template_path = $this->get_notification_template_path('new-comment');
        
        if (file_exists($template_path)) {
            ob_start();
            
            $subject = '新评论通知 - ' . get_bloginfo('name');
            $comment_author = $comment->comment_author;
            $comment_author_email = $comment->comment_author_email;
            $comment_author_url = $comment->comment_author_url;
            $comment_content = $comment->comment_content;
            $comment_date = $comment->comment_date;
            $post_title = $post->post_title;
            $post_url = get_permalink($post->ID);
            
            $moderation_links = $this->get_admin_moderation_links($comment);
            $approve_url = $moderation_links['approve_url'];
            $spam_url = $moderation_links['spam_url'];
            $delete_url = $moderation_links['delete_url'];
            $delete_label = $moderation_links['delete_label'];
            $settings_url = class_exists(__NAMESPACE__ . '\\WPComments_Suite_Integration')
                ? WPComments_Suite_Integration::settings_url(array('tab' => 'notifications'))
                : admin_url('options-general.php?page=wpcomments-settings&tab=notifications');
            
            include $template_path;
            return ob_get_clean();
        }
        
        $body = '<html><body>';
        $body .= '<h2>新评论通知</h2>';
        $body .= '<p>您的网站收到一条新评论：</p>';
        $body .= '<p><strong>文章：</strong>' . esc_html($post->post_title) . '</p>';
        $body .= '<p><strong>评论者：</strong>' . esc_html($comment->comment_author) . '</p>';
        $body .= '<p><strong>邮箱：</strong>' . esc_html($comment->comment_author_email) . '</p>';
        $body .= '<p><strong>内容：</strong></p>';
        $body .= '<blockquote>' . wpautop(esc_html($comment->comment_content)) . '</blockquote>';

        $moderation_links = $this->get_admin_moderation_links($comment);
        $actions = array();
        if (!empty($moderation_links['approve_url'])) {
            $actions[] = '<a href="' . esc_url($moderation_links['approve_url']) . '">批准评论</a>';
        }
        $actions[] = '<a href="' . esc_url($moderation_links['spam_url']) . '">标记为垃圾</a>';
        $actions[] = '<a href="' . esc_url($moderation_links['delete_url']) . '">' . esc_html($moderation_links['delete_label']) . '</a>';
        $body .= '<p>' . implode(' | ', $actions) . '</p>';
        $body .= '</body></html>';
        
        return apply_filters('wpcomments_default_admin_email_body', $body, $comment, $post);
    }

    private function get_admin_moderation_links($comment) {
        $comment_id = (int) $comment->comment_ID;
        $approve_url = '';

        if ('0' === $comment->comment_approved) {
            $approve_url = wp_nonce_url(
                admin_url('comment.php?action=approvecomment&c=' . $comment_id . '&noredir=1'),
                'approve-comment_' . $comment_id
            );
        }

        $spam_url = wp_nonce_url(
            admin_url('comment.php?action=spamcomment&c=' . $comment_id . '&noredir=1'),
            'delete-comment_' . $comment_id
        );

        $use_trash = defined('EMPTY_TRASH_DAYS') && EMPTY_TRASH_DAYS;
        $delete_action = $use_trash ? 'trashcomment' : 'deletecomment';
        $delete_label = $use_trash ? '移至回收站' : '永久删除评论';
        $delete_url = wp_nonce_url(
            admin_url('comment.php?action=' . $delete_action . '&c=' . $comment_id . '&noredir=1'),
            'delete-comment_' . $comment_id
        );

        return array(
            'approve_url' => $approve_url,
            'spam_url' => $spam_url,
            'delete_url' => $delete_url,
            'delete_label' => $delete_label,
        );
    }
    
    private function get_admin_email_subject($post) {
        $default_subject = '[' . get_bloginfo('name') . '] - 新评论通知';
        return apply_filters('wpcomments_default_admin_email_subject', $default_subject, $post);
    }
    
    private function get_email_subject($post) {
        $subject_type = $this->get_setting('wpcomments_email_subject_type', 'default');
        
        if ($subject_type === 'custom') {
            $custom_subject = $this->get_setting('wpcomments_email_custom_subject', '');
            if (!empty($custom_subject)) {
                return $custom_subject;
            }
        }
        
        $default_subject = '[' . get_bloginfo('name') . '] - 您的评论有新回复';
        return apply_filters('wpcomments_default_email_subject', $default_subject, $post);
    }
    
    private function get_email_body($parent_comment, $reply_comment, $post) {
        $template_path = $this->get_notification_template_path('comment-reply');
        
        if (file_exists($template_path)) {
            ob_start();
            
            $subject = '您的评论有新回复 - ' . get_bloginfo('name');
            $post_title = $post->post_title;
            $post_url = get_permalink($post->ID);
            $original_comment_content = $parent_comment->comment_content;
            $original_comment_date = $parent_comment->comment_date;
            $reply_author = $reply_comment->comment_author;
            $reply_content = $reply_comment->comment_content;
            $reply_date = $reply_comment->comment_date;
            $reply_author_url = $reply_comment->comment_author_url;
            $reply_id = $reply_comment->comment_ID;
            $reply_url = get_permalink($post->ID) . '#respond';
            $unsubscribe_url = $this->get_unsubscribe_link($parent_comment);
            
            include $template_path;
            return ob_get_clean();
        }
        
        $body = '<html><body>';
        $body .= '<h2>您的评论有新回复</h2>';
        $body .= '<p>您好 ' . $parent_comment->comment_author . '，</p>';
        $body .= '<p>您在文章《' . $post->post_title . '》中的评论有新回复：</p>';
        $body .= '<blockquote>' . wpautop($reply_comment->comment_content) . '</blockquote>';
        $body .= '<p>回复者：' . $reply_comment->comment_author . '</p>';
        $body .= '<p><a href="' . get_permalink($post->ID) . '#comment-' . $reply_comment->comment_ID . '">查看回复</a></p>';
        $body .= '<p><a href="' . $this->get_unsubscribe_link($parent_comment) . '">取消订阅</a></p>';
        $body .= '</body></html>';
        
        return apply_filters('wpcomments_default_email_body', $body, $parent_comment, $reply_comment, $post);
    }
    
    private function get_notification_template_path($template_type = 'comment-reply') {
        $template_name = 'email-' . $template_type . '.php';
        
        $custom_template = locate_template('templates/wpcomments/' . $template_name);
        
        if ($custom_template) {
            return $custom_template;
        }
        
        return WPCOMMENTS_PATH . 'templates/' . $template_name;
    }
    
    public function mail_content_type_filter($content_type) {
        return 'text/html';
    }
    
    public function mail_from_filter($email) {
        $from_email = $this->get_setting('wpcomments_email_from_email', '');
        return !empty($from_email) ? $from_email : $email;
    }
    
    public function mail_from_name_filter($name) {
        $from_name = $this->get_setting('wpcomments_email_from_name', '');
        return !empty($from_name) ? $from_name : $name;
    }
    
    public function get_unsubscribe_link($comment) {
        $key = $this->secret_key($comment->comment_ID);
        
        $params = array(
            'comment' => $comment->comment_ID,
            'key' => $key
        );
        
        $uri = site_url() . '/wpcomments/unsubscribe?' . http_build_query($params);
        return $uri;
    }
    
    private function secret_key($comment_id) {
        return hash_hmac('sha512', $comment_id, wp_salt(), false);
    }
    
    public function get_setting($option, $default = '') {
        return get_option($option, $default);
    }
    
    public function get_default_checked() {
        return (bool) $this->get_setting('wpcomments_email_default_subscribe', 0);
    }
    
    public function get_display_gdpr_notice() {
        return (bool) $this->get_setting('wpcomments_email_gdpr_enabled', 0);
    }
    
    public function get_privacy_policy_url() {
        return $this->get_setting('wpcomments_email_privacy_url', '');
    }
    
    public function render_gdpr_notice() {
        $label = apply_filters(
            'wpcomments_gdpr_checkbox_label',
            sprintf('我同意 %s 收集和存储我在此表单中提交的数据。', get_option('blogname'))
        );

        $privacy_policy_url = $this->get_privacy_policy_url();
        $privacy_policy = '<a target="_blank" rel="noopener noreferrer" href="' . esc_url($privacy_policy_url) . '">(合规说明)</a>';

        $final_gdpr_html = '<p class="comment-form-comment-subscribe"><label for="wpcomments_gdpr"><input id="wpcomments_gdpr" name="wpcomments_gdpr" type="checkbox" value="yes" required="required">' . wp_kses_post($label) . ' ' . $privacy_policy . ' <span class="required">*</span></label></p>';

        return apply_filters(
            'wpcomments_gdpr_checkbox_html',
            $final_gdpr_html,
            $label,
            $privacy_policy_url
        );
    }
    
    private function save_settings() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('权限不足', 'wpcomments'));
        }
        if (!isset($_POST['wpcomments_email_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpcomments_email_nonce'])), 'wpcomments_email_settings')) {
            return;
        }
        
        $settings = array(
            'wpcomments_email_admin_notification' => isset($_POST['wpcomments_email_admin_notification']) ? 1 : 0,
            'wpcomments_email_admin_email' => isset($_POST['wpcomments_email_admin_email']) ? sanitize_email(wp_unslash($_POST['wpcomments_email_admin_email'])) : '',
            'wpcomments_email_default_subscribe' => isset($_POST['wpcomments_email_default_subscribe']) ? 1 : 0,
            'wpcomments_email_gdpr_enabled' => isset($_POST['wpcomments_email_gdpr_enabled']) ? 1 : 0,
            'wpcomments_email_privacy_url' => isset($_POST['wpcomments_email_privacy_url']) ? esc_url_raw(wp_unslash($_POST['wpcomments_email_privacy_url'])) : '',
            'wpcomments_email_from_email' => isset($_POST['wpcomments_email_from_email']) ? sanitize_email(wp_unslash($_POST['wpcomments_email_from_email'])) : '',
            'wpcomments_email_from_name' => isset($_POST['wpcomments_email_from_name']) ? sanitize_text_field(wp_unslash($_POST['wpcomments_email_from_name'])) : '',
            'wpcomments_email_subject_type' => isset($_POST['wpcomments_email_subject_type']) && 'custom' === sanitize_key(wp_unslash($_POST['wpcomments_email_subject_type'])) ? 'custom' : 'default',
            'wpcomments_email_custom_subject' => isset($_POST['wpcomments_email_custom_subject']) ? sanitize_text_field(wp_unslash($_POST['wpcomments_email_custom_subject'])) : ''
        );
        
        foreach ($settings as $key => $value) {
            update_option($key, $value);
        }
    }
    
    private function get_all_settings() {
        return array(
            'admin_notification' => get_option('wpcomments_email_admin_notification', 0),
            'admin_email' => get_option('wpcomments_email_admin_email', ''),
            'default_subscribe' => get_option('wpcomments_email_default_subscribe', 0),
            'gdpr_enabled' => get_option('wpcomments_email_gdpr_enabled', 0),
            'privacy_url' => get_option('wpcomments_email_privacy_url', ''),
            'from_email' => get_option('wpcomments_email_from_email', ''),
            'from_name' => get_option('wpcomments_email_from_name', ''),
            'subject_type' => get_option('wpcomments_email_subject_type', 'default'),
            'custom_subject' => get_option('wpcomments_email_custom_subject', '')
        );
    }
    
    public function admin_init() {
        // 主设置页的通知标签由 WPComments_Settings::handle_form_submission() 统一处理；
        // 这里仅兼容独立页 wpcomments-email-settings 的提交。
        $page = sanitize_key((string) filter_input(INPUT_GET, 'page', FILTER_UNSAFE_RAW));
        if ('wpcomments-email-settings' === $page) {
            if (isset($_POST['wpcomments_email_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['wpcomments_email_nonce'])), 'wpcomments_email_settings')) {
                $this->save_settings();
                $redirect = wp_get_referer();
                if ($redirect) {
                    $redirect = add_query_arg('settings-updated', 'true', $redirect);
                } else {
                    $redirect = add_query_arg('settings-updated', 'true', admin_url('edit-comments.php?page=wpcomments-email-settings'));
                }
                wp_safe_redirect($redirect);
                exit;
            }
        }
    }

    public function enqueue_admin_scripts($hook) {
        unset($hook);
        // 站点设置页由 WPComments_Settings 通过 Wenpai_Admin_Loader 统一加载资源。
    }
    
    public function enqueue_frontend_scripts() {
        if (is_single() || is_page()) {
            wp_enqueue_style('wpcomments-frontend', plugin_dir_url(__FILE__) . '../assets/frontend.css', array(), self::VERSION);
            wp_enqueue_script('wpcomments-frontend', plugin_dir_url(__FILE__) . '../assets/frontend.js', array('jquery'), self::VERSION, true);
            
            wp_localize_script('wpcomments-frontend', 'wpcomments_ajax', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('wpcomments_ajax_nonce')
            ));
        }
     }
     
     public function ajax_unsubscribe() {
         check_ajax_referer('wpcomments_ajax_nonce', 'nonce');
         
         $comment_id = isset($_POST['comment_id']) ? absint($_POST['comment_id']) : 0;
         $key = isset($_POST['key']) ? sanitize_text_field(wp_unslash($_POST['key'])) : '';
         
         if (!$comment_id || !$key) {
             wp_die('Invalid request');
         }
         
         $comment = get_comment($comment_id);
         if (!$comment) {
             wp_die('Comment not found');
         }
         
         $real_key = $this->secret_key($comment_id);
         if (!hash_equals($real_key, $key)) {
             wp_die('Invalid key');
         }
         
         $this->persist_subscription_opt_out($comment_id);
         
         wp_send_json_success(array(
             'message' => '订阅已取消'
         ));
     }
 }
