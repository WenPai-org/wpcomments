<?php
/**
 * Frequently replies functionality.
 *
 * @package WPComments
 * @since   1.0.0
 */

namespace WPComments;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPComments_Frequently_Replies
 *
 * Handles frequently used replies functionality.
 */
class WPComments_Frequently_Replies {
    
    private $option_name = 'wpcomments_frequently_replies';
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_ajax_save_wpcomments_frequently_replies', array($this, 'save_replies_ajax'));
    }
    
    public function add_admin_menu() {
        $hook_suffix = add_submenu_page(
            'edit-comments.php',
            __('常用回复', 'wpcomments'),
            __('常用回复', 'wpcomments'),
            'moderate_comments',
            'wpcomments-frequently-replies',
            array($this, 'render_options_page')
        );
        
        add_action('admin_print_styles-' . $hook_suffix, array($this, 'enqueue_option_page_style'));
        add_action('admin_print_scripts-' . $hook_suffix, array($this, 'enqueue_option_page_script'));
    }
    
    public function enqueue_assets($hook) {
        // Only load on comments admin screens where quick reply or reply workflows exist
        if ($hook !== 'edit-comments.php' && $hook !== 'comment.php') {
            return;
        }
        
        $style_deps = array();
        if (class_exists('Wenpai_Admin_Loader', false)) {
            \Wenpai_Admin_Loader::enqueue(array('full' => false));
            $style_deps[] = \Wenpai_Admin_Loader::EMBED_HANDLE;
        }

        wp_enqueue_style(
            'wpcomments-modern-replies-modal',
            WPCOMMENTS_URL . 'assets/css/modern-replies-modal.css',
            $style_deps,
            WPCOMMENTS_VERSION
        );
        
        wp_enqueue_script(
            'wpcomments-modern-replies-modal',
            WPCOMMENTS_URL . 'assets/js/modern-replies-modal.js',
            array('jquery', 'quicktags'),
            WPCOMMENTS_VERSION,
            true
        );
        
        $replies_list = get_option($this->option_name, array());
        $replies = array();
        
        foreach ($replies_list as $reply) {
            $replies[] = array(
                'slug' => esc_attr($reply['slug'] ?? ''),
                'title' => esc_attr($reply['title'] ?? ''),
                'content' => $this->sanitize_reply($reply['content'] ?? ''),
            );
        }
        
        $localized_data = array(
            'i18n' => array(
                'btn' => esc_attr__('常用回复', 'wpcomments'),
                'tip' => esc_attr__('点击选择一个回复快速插入', 'wpcomments'),
                'insert' => esc_html__('插入', 'wpcomments'),
                'cancel' => esc_html__('取消', 'wpcomments'),
                'pleaseSelect' => esc_html__('请选择一个回复进行插入', 'wpcomments'),
                'pleaseAdd' => esc_html__('请先添加一些回复模板', 'wpcomments'),
                'here' => esc_html__('这里', 'wpcomments'),
                'noItem' => esc_html__('没有找到回复模板', 'wpcomments'),
                'searchPlaceholder' => esc_html__('搜索回复模板...', 'wpcomments'),
                'preview' => esc_html__('预览', 'wpcomments'),
                'close' => esc_html__('关闭', 'wpcomments'),
                'optionsUrl' => esc_url(add_query_arg(array('page' => 'wpcomments-frequently-replies'), get_admin_url() . 'edit-comments.php')),
            ),
            'replies' => $replies,
        );
        
        wp_localize_script('wpcomments-modern-replies-modal', 'wpcommentsReplies', $localized_data);
    }
    
    public function enqueue_option_page_style() {
        wp_enqueue_style(
            'wpcomments-frequently-replies-options',
            WPCOMMENTS_URL . 'assets/css/frequently-replies-options.css',
            array(),
            WPCOMMENTS_VERSION
        );
        
    }
    
    public function enqueue_option_page_script() {
        wp_enqueue_editor();
        wp_enqueue_script('postbox');
        wp_enqueue_script(
            'wpcomments-frequently-replies-options',
            WPCOMMENTS_URL . 'assets/js/frequently-replies-options.js',
            array('jquery', 'quicktags', 'thickbox', 'postbox'),
            WPCOMMENTS_VERSION,
            true
        );
        
        
        $option_page_localized = array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wpcomments-frequently-replies-nonce'),
            'i18n' => array(
                'title' => esc_html__('标题', 'wpcomments'),
                'content' => esc_html__('内容', 'wpcomments'),
                'remove' => esc_html__('删除', 'wpcomments'),
                'new_reply' => esc_html__('新回复模板', 'wpcomments'),
                'toggle_panel' => esc_html__('切换面板', 'wpcomments'),
                'title_placeholder' => esc_html__('输入回复模板的标题', 'wpcomments'),
                'content_placeholder' => esc_html__('输入回复内容...', 'wpcomments'),
                'title_description' => esc_html__('为这个回复模板起一个便于识别的名称。', 'wpcomments'),
                'content_description' => esc_html__('输入回复的具体内容，支持HTML标签。', 'wpcomments'),
                'save' => esc_html__('保存回复', 'wpcomments'),
                'saving' => esc_html__('保存中...', 'wpcomments'),
                'optionsSaved' => esc_html__('回复列表已保存。', 'wpcomments'),
                'error' => esc_html__('保存失败，请重试。', 'wpcomments'),
            ),
        );
        
        wp_localize_script('wpcomments-frequently-replies-options', 'wpcommentsFrequentlyRepliesOptions', $option_page_localized);
    }
    
    public function render_options_page() {
        $replies = get_option($this->option_name, array());
        $i       = 0;

        WPComments_Suite_Integration::open_secondary_shell(
            __('常用回复', 'wpcomments'),
            __('管理回复评论时可快速插入的预设模板。', 'wpcomments'),
            'frequently-replies'
        );

        if (class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::card_open(
                array(
                    'title' => __('常用回复模板', 'wpcomments'),
                    'icon'  => 'feedback',
                )
            );
        }
        ?>
        <form id="wpcomments-frequently-replies-form" name="wpcomments-frequently-replies-form" method="post" class="wenpai-stack wpcomments-frequently-replies-page">
            <div id="replies-item-container" class="wenpai-stack">
                <?php
                if (!empty($replies) && is_array($replies)) :
                    foreach ($replies as $reply) :
                        $r_title   = isset($reply['title']) ? (string) $reply['title'] : '';
                        $r_content = isset($reply['content']) ? (string) $reply['content'] : '';
                        ?>
                        <div class="reply-item wpcomments-fr-item">
                            <div class="wpcomments-fr-item-head">
                                <span><?php echo esc_html($r_title !== '' ? $r_title : __('回复模板', 'wpcomments')); ?></span>
                                <button type="button" class="wpcomments-remove btn btn-ghost btn-sm"><?php esc_html_e('删除', 'wpcomments'); ?></button>
                            </div>
                            <?php
                            echo WPComments_Suite_Integration::field_row_html(
                                array(
                                    'id'           => 'replytitle-' . $i,
                                    'label'        => __('标题', 'wpcomments'),
                                    'control_html' => '<input type="text" name="replies[' . esc_attr((string) $i) . '][title]" id="replytitle-' . esc_attr((string) $i) . '" value="' . esc_attr($r_title) . '" placeholder="' . esc_attr__('输入回复模板的标题', 'wpcomments') . '">',
                                )
                            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                            echo WPComments_Suite_Integration::field_row_html(
                                array(
                                    'id'           => 'replycontent-' . $i,
                                    'label'        => __('内容', 'wpcomments'),
                                    'control_html' => '<textarea name="replies[' . esc_attr((string) $i) . '][content]" id="replycontent-' . esc_attr((string) $i) . '" rows="4" placeholder="' . esc_attr__('输入回复内容…', 'wpcomments') . '">' . esc_textarea($r_content) . '</textarea>',
                                )
                            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                            ?>
                        </div>
                        <?php
                        $i++;
                    endforeach;
                endif;
                ?>
                <div class="reply-item wpcomments-fr-item">
                    <div class="wpcomments-fr-item-head">
                        <span><?php esc_html_e('新回复模板', 'wpcomments'); ?></span>
                        <button type="button" class="wpcomments-remove btn btn-ghost btn-sm"><?php esc_html_e('删除', 'wpcomments'); ?></button>
                    </div>
                    <?php
                    echo WPComments_Suite_Integration::field_row_html(
                        array(
                            'id'           => 'replytitle-' . $i,
                            'label'        => __('标题', 'wpcomments'),
                            'control_html' => '<input type="text" name="replies[' . esc_attr((string) $i) . '][title]" id="replytitle-' . esc_attr((string) $i) . '" value="" placeholder="' . esc_attr__('输入回复模板的标题', 'wpcomments') . '">',
                        )
                    ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    echo WPComments_Suite_Integration::field_row_html(
                        array(
                            'id'           => 'replycontent-' . $i,
                            'label'        => __('内容', 'wpcomments'),
                            'control_html' => '<textarea name="replies[' . esc_attr((string) $i) . '][content]" id="replycontent-' . esc_attr((string) $i) . '" rows="4" placeholder="' . esc_attr__('输入回复内容…', 'wpcomments') . '"></textarea>',
                        )
                    ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in field_row_html().
                    ?>
                </div>
            </div>

            <div id="wpcomments-snackbar" class="notice notice-ok" hidden><p></p></div>

            <input type="hidden" name="action" value="save_wpcomments_frequently_replies">
            <?php wp_nonce_field('wpcomments-frequently-replies-nonce', 'wpcomments_nonce'); ?>
            <input type="hidden" name="page" value="wpcomments-frequently-replies" />

            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::card_foot(
                    array(
                        'actions' => array(
                            array(
                                'label'   => __('新增模板', 'wpcomments'),
                                'type'    => 'button',
                                'variant' => 'ghost',
                                'attrs'   => array('id' => 'add-another-reply'),
                            ),
                            array(
                                'label'   => __('保存回复', 'wpcomments'),
                                'type'    => 'submit',
                                'variant' => 'primary',
                                'attrs'   => array('id' => 'save-options'),
                            ),
                        ),
                    )
                );
            }
            ?>
        </form>
        <?php
        if (class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::card_close();
        }
        WPComments_Suite_Integration::close_secondary_shell();
    }

    public function save_replies_ajax() {
        check_ajax_referer('wpcomments-frequently-replies-nonce', 'wpcomments_nonce');
        
        if (!current_user_can('moderate_comments')) {
            wp_send_json_error(
                array(
                    'success' => false,
                    'response' => 403,
                    'message' => '访问被拒绝',
                ),
                403
            );
        }
        
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every reply is sanitized field-by-field immediately below.
        $posted_replies = isset($_POST['replies']) && is_array($_POST['replies']) ? (array) wp_unslash($_POST['replies']) : array();
        $replies = array_map(
            function ($reply) {
                $reply = is_array($reply) ? $reply : array();
                return array(
                    'title' => sanitize_text_field($reply['title'] ?? ''),
                    'content' => $this->sanitize_reply($reply['content'] ?? ''),
                );
            },
            $posted_replies
        );
        $sanitized_replies = array();
        $i = 0;
        
        if (!empty($replies)) {
            foreach ($replies as $reply) {
                if (empty(trim($reply['title'])) && empty(trim($reply['content']))) {
                    continue;
                }
                
                $sanitized_replies[] = array(
                    'slug' => empty($reply['title']) ? "reply-title-$i" : sanitize_title($reply['title']),
                    'title' => empty($reply['title']) ? "回复 #$i" : $reply['title'],
                    'content' => $reply['content'],
                );
                
                $i++;
            }
        }
        
        $existing = get_option($this->option_name);
        
        if ($existing === $sanitized_replies) {
            wp_send_json_success(
                array(
                    'success' => true,
                    'response' => 200,
                    'message' => esc_html__('回复已保存，内容无变化。', 'wpcomments'),
                )
            );
        }
        
        $saved = update_option($this->option_name, $sanitized_replies, false);
        
        if ($saved) {
            wp_send_json_success(
                array(
                    'success' => true,
                    'response' => 200,
                    'message' => esc_html__('回复已保存。', 'wpcomments'),
                )
            );
        }
        
        wp_send_json_error(
            array(
                'success' => false,
                'response' => 200,
                'message' => esc_html__('保存回复失败，请重试。', 'wpcomments'),
            )
        );
    }
    
    private function sanitize_reply($reply_content) {
        $allowed_tags = apply_filters('wpcomments_frequently_replies_allowed_tags', array(
            'a' => array(
                'href' => true,
                'title' => true,
            ),
            'span' => array(
                'class' => true,
                'data-mce-bogus' => true,
                'data-mce-type' => true,
            ),
            'p' => array(),
            'strong' => array(),
            'em' => array(),
            'ul' => array(),
            'ol' => array(),
            'li' => array(),
            'br' => array(),
            'blockquote' => array(),
            'code' => array(),
            'pre' => array(),
        ));
        
        return wp_kses($reply_content, $allowed_tags);
    }
    
}
