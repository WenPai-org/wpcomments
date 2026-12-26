<?php

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

class Delete_Pending_Module implements WPComments_Module_Interface {
    
    public function id(): string {
        return 'delete_pending';
    }
    
    public function is_enabled(array $settings): bool {
        return !empty($settings['delete_pending']);
    }
    
    public function register(): void {
        $this->init();
    }
    
    public function get_name(): string {
        return __('删除待审核评论', 'wpcomments');
    }
    
    public function get_description(): string {
        return __('批量删除所有待审核的评论', 'wpcomments');
    }
    
    private function init(): void {
        add_action('admin_menu', array($this, 'add_delete_pending_menu'));
        add_action('wp_ajax_wpcomments_delete_pending', array($this, 'ajax_delete_pending_comments'));
    }
    
    public function add_delete_pending_menu() {
        add_comments_page(
            __('删除待审核评论', 'wpcomments'),
            __('删除待审核评论', 'wpcomments'),
            'moderate_comments',
            'wpcomments-delete-pending',
            array($this, 'render_delete_pending_page')
        );
    }
    
    public function render_delete_pending_page() {
        $pending_count = (int) wp_count_comments()->moderated;
        WPComments_Suite_Integration::open_secondary_shell(
            __('待审清理', 'wpcomments'),
            __('永久删除所有待审核评论，操作不可撤销。', 'wpcomments'),
            'delete-pending'
        );
        if (class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::card_open(
                array(
                    'title' => __('批量删除待审核评论', 'wpcomments'),
                    'icon'  => 'tools',
                )
            );
            \Wenpai_Admin_UI::row(
                array(
                    'icon'  => 'info',
                    'title' => __('待审核评论数', 'wpcomments'),
                    'pill'  => array(
                        'text'  => sprintf(
                            /* translators: %d: pending comment count. */
                            __('%d 条', 'wpcomments'),
                            absint($pending_count)
                        ),
                        'state' => $pending_count > 0 ? 'warn' : 'ok',
                    ),
                )
            );
        }
        ?>
        <div id="wpcomments-delete-pending-status" class="wenpai-stack" aria-live="polite"></div>
        <?php if ($pending_count > 0) : ?>
            <div id="wpcomments-delete-pending-form">
                <?php
                if (class_exists('Wenpai_Admin_UI', false)) {
                    \Wenpai_Admin_UI::gate(
                        array(
                            'name'  => 'wpcomments_delete_pending_confirm',
                            'label' => __('确认永久删除所有待审核评论', 'wpcomments'),
                            'note'  => __('此操作不可撤销，删除后无法从回收站恢复。', 'wpcomments'),
                        )
                    );
                    \Wenpai_Admin_UI::card_foot(
                        array(
                            'start'   => true,
                            'meta'    => __('勾选上方确认框后可执行。', 'wpcomments'),
                            'actions' => array(
                                array(
                                    'label'   => __('永久删除', 'wpcomments'),
                                    'type'    => 'button',
                                    'variant' => 'danger',
                                    'attrs'   => array(
                                        'id'                    => 'delete-all-pending',
                                        'data-wenpai-need-apply' => true,
                                        'disabled'              => true,
                                    ),
                                ),
                            ),
                        )
                    );
                }
                ?>
            </div>
            <script>
            jQuery(document).ready(function($) {
                var $btn = $('#delete-all-pending');
                var $status = $('#wpcomments-delete-pending-status');
                function showNotice(level, msg) {
                    $status.empty().append(
                        $('<div>', { class: 'notice notice-' + level, role: 'status' }).append($('<p>').text(msg))
                    );
                }
                $btn.on('click', function() {
                    if ($btn.prop('disabled')) {
                        return;
                    }
                    $btn.prop('disabled', true).text('<?php echo esc_js(__('删除中…', 'wpcomments')); ?>');
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'wpcomments_delete_pending',
                            nonce: '<?php echo esc_js(wp_create_nonce('wpcomments_delete_pending')); ?>'
                        },
                        success: function(response) {
                            if (response && response.success) {
                                showNotice('ok', '<?php echo esc_js(__('已删除所有待审核评论。', 'wpcomments')); ?>');
                                setTimeout(function() { location.reload(); }, 600);
                            } else {
                                var errText = (response && typeof response.data === 'string' && response.data) ? response.data : '<?php echo esc_js(__('删除失败，请重试。', 'wpcomments')); ?>';
                                showNotice('bad', errText);
                                $btn.prop('disabled', false).text('<?php echo esc_js(__('永久删除', 'wpcomments')); ?>');
                            }
                        },
                        error: function() {
                            showNotice('bad', '<?php echo esc_js(__('请求失败，请重试。', 'wpcomments')); ?>');
                            $btn.prop('disabled', false).text('<?php echo esc_js(__('永久删除', 'wpcomments')); ?>');
                        }
                    });
                });
            });
            </script>
        <?php else : ?>
            <?php
            if (class_exists('Wenpai_Admin_UI', false)) {
                \Wenpai_Admin_UI::empty_state(
                    array(
                        'icon'  => 'shield-check',
                        'title' => __('暂无待审核评论', 'wpcomments'),
                        'desc'  => __('当前没有需要清理的待审核评论。', 'wpcomments'),
                    )
                );
            }
            ?>
        <?php endif; ?>
        <?php
        if (class_exists('Wenpai_Admin_UI', false)) {
            \Wenpai_Admin_UI::card_close();
        }
        WPComments_Suite_Integration::close_secondary_shell();
    }

    public function ajax_delete_pending_comments() {
        check_ajax_referer('wpcomments_delete_pending', 'nonce');
        
        if (!current_user_can('moderate_comments')) {
            wp_send_json_error(__('权限不足', 'wpcomments'));
        }
        
        $total_deleted = 0;
        while (true) {
            $pending_ids = get_comments(array(
                'status' => 'hold',
                'number' => 200,
                'fields' => 'ids',
            ));
            if (empty($pending_ids)) {
                break;
            }
            foreach ($pending_ids as $cid) {
                if (wp_delete_comment($cid, true)) {
                    $total_deleted++;
                }
            }
        }
        
        /* translators: %d: deleted pending comment count. */
        wp_send_json_success(sprintf(__('成功删除 %d 条待审核评论', 'wpcomments'), $total_deleted));
    }
}
