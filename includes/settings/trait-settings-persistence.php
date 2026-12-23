<?php
/**
 * WPComments Settings Persistence & Sanitization Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Settings_Persistence_Trait
{
    /**
     * Sanitize checkbox option.
     *
     * @param mixed $value Submitted value.
     * @return int
     */
    public function sanitize_checkbox($value): int
    {
        return !empty($value) ? 1 : 0;
    }

    /**
     * Check whether a required ecosystem plugin is active for S2 unlock gate guards.
     *
     * @param string $slug Required plugin slug (`wp-china-yes` or `wpmind`).
     * @return bool
     */
    public static function is_required_plugin_active(string $slug): bool
    {
        if (class_exists('Wenpai_Admin_UI', false) && method_exists('Wenpai_Admin_UI', 'is_required_plugin_active')) {
            return (bool) \Wenpai_Admin_UI::is_required_plugin_active($slug);
        }
        $clean  = sanitize_key($slug);
        $active = false;
        if ('' !== $clean && function_exists('apply_filters')) {
            $active = (bool) apply_filters('wenpai_is_' . $clean . '_active', $active, $clean, array());
            $alt    = str_replace('-', '_', $clean);
            if ($alt !== $clean) {
                $active = (bool) apply_filters('wenpai_is_' . $alt . '_active', $active, $clean, array());
            }
        }
        return $active;
    }

    /**
     * Sanitize S2 wp-china-yes gated checkbox, preserving stored value when locked.
     *
     * @param mixed $value Submitted value.
     * @return int
     */
    public function sanitize_wpcy_gated_checkbox($value): int
    {
        if (!self::is_required_plugin_active('wp-china-yes')) {
            return !empty(get_option('wpcomments_wpcy_suite_sync', 0)) ? 1 : 0;
        }
        return $this->sanitize_checkbox($value);
    }

    /**
     * Sanitize S2 wpmind gated checkbox, preserving stored value when locked.
     *
     * @param mixed $value Submitted value.
     * @return int
     */
    public function sanitize_wpmind_gated_checkbox($value): int
    {
        if (!self::is_required_plugin_active('wpmind')) {
            return !empty(get_option('wpcomments_ai_moderation', 0)) ? 1 : 0;
        }
        return $this->sanitize_checkbox($value);
    }

    /**
     * Sanitize private comment options.
     *
     * @param mixed $options Raw options array.
     * @return array<string, mixed>
     */
    public function sanitize_private_comment_options($options): array
    {
        $options = is_array($options) ? $options : array();
        return array(
            'default_checked' => !empty($options['default_checked']) ? 1 : 0,
            'label_text'      => sanitize_text_field($options['label_text'] ?? ''),
        );
    }

    /**
     * Sanitize character limiter options.
     *
     * @param mixed $options Raw options array.
     * @return array<string, mixed>
     */
    public function sanitize_limiter_options($options): array
    {
        $options   = is_array($options) ? $options : array();
        $sanitized = array(
            'maximum_characters'   => absint($options['maximum_characters'] ?? 1000),
            'minimum_characters'   => absint($options['minimum_characters'] ?? 20),
            'maximum_message'      => sanitize_text_field($options['maximum_message'] ?? ''),
            'minimum_message'      => sanitize_text_field($options['minimum_message'] ?? ''),
            'enable_admin_feature' => in_array($options['enable_admin_feature'] ?? 'no', array('yes', 'no'), true) ? $options['enable_admin_feature'] : 'no',
        );

        if ($sanitized['maximum_characters'] <= $sanitized['minimum_characters']) {
            add_settings_error(
                'wpcomments_settings',
                'invalid_limiter_values',
                __('最大字符数必须大于最小字符数。', 'wpcomments')
            );
            $prev = get_option('wpcomments_comment_limiter_options', array());
            return is_array($prev) ? $prev : $sanitized;
        }

        return $sanitized;
    }

    /**
     * Handle POST submissions for non-options.php tabs.
     *
     * @return void
     */
    public function handle_form_submission(): void
    {
        // WordPress Settings API (options.php) 提交时交由核心处理。
        if (isset($_POST['option_page']) && in_array(
            sanitize_key(wp_unslash((string) $_POST['option_page'])),
            array(
                $this->group_basic,
                $this->group_features,
                $this->group_management,
                $this->group_notifications,
                $this->option_group,
            ),
            true
        )) {
            return;
        }

        if (
            !isset($_POST['wpcomments_basic_nonce'])
            && !isset($_POST['wpcomments_features_nonce'])
            && !isset($_POST['wpcomments_management_nonce'])
            && !isset($_POST['wpcomments_notifications_nonce'])
            && !isset($_POST['wpcomments_email_nonce'])
            && !isset($_POST['wpcomments_advanced_nonce'])
        ) {
            return;
        }

        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('您没有足够权限访问此页面。', 'wpcomments'));
        }

        $tab = 'basic';
        if (isset($_POST['wpcomments_basic_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_basic_nonce'])), 'wpcomments_basic_action')) {
            $tab = 'basic';
        } elseif (isset($_POST['wpcomments_features_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_features_nonce'])), 'wpcomments_features_action')) {
            $tab = 'features';
        } elseif (isset($_POST['wpcomments_management_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_management_nonce'])), 'wpcomments_management_nonce')) {
            $tab = 'management';
        } elseif (isset($_POST['wpcomments_notifications_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_notifications_nonce'])), 'wpcomments_notifications_nonce')) {
            $tab = 'notifications';
        } elseif (isset($_POST['wpcomments_email_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_email_nonce'])), 'wpcomments_email_settings')) {
            $tab = 'notifications';
        } elseif (isset($_POST['wpcomments_advanced_nonce']) && wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['wpcomments_advanced_nonce'])), 'wpcomments_advanced_nonce')) {
            $tab = 'advanced';
        } else {
            wp_die(esc_html__('安全校验未通过，请刷新页面后重试。', 'wpcomments'));
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each key is sanitized inside per-tab handlers below.
        $request = wp_unslash($_POST);

        switch ($tab) {
            case 'basic':
                $this->save_basic_settings($request);
                break;
            case 'features':
                $this->save_features_settings($request);
                break;
            case 'management':
                $this->save_management_settings($request);
                break;
            case 'notifications':
                $this->save_notifications_settings($request);
                break;
            case 'advanced':
                $this->save_advanced_settings($request);
                break;
        }

        wp_safe_redirect(
            WPComments_Suite_Integration::settings_url(
                array(
                    'tab'              => $tab,
                    'settings-updated' => 'true',
                )
            )
        );
        exit;
    }

    /**
     * Save basic tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_basic_settings(array $request): void
    {
        $bool_keys = array(
            'wpcomments_disable_comments',
            'wpcomments_enable_validation',
            'wpcomments_enable_remove_website_field',
            'wpcomments_enable_private_comments',
            'wpcomments_enable_comment_limiter',
        );
        foreach ($bool_keys as $key) {
            if (!$this->is_option_network_locked($key)) {
                update_option($key, !empty($request[$key]) ? 1 : 0);
            }
        }

        if (isset($request['wpcomments_private_comment_options']) && is_array($request['wpcomments_private_comment_options'])) {
            update_option(
                'wpcomments_private_comment_options',
                $this->sanitize_private_comment_options($request['wpcomments_private_comment_options'])
            );
        }

        if (isset($request['wpcomments_comment_limiter_options']) && is_array($request['wpcomments_comment_limiter_options'])) {
            update_option(
                'wpcomments_comment_limiter_options',
                $this->sanitize_limiter_options($request['wpcomments_comment_limiter_options'])
            );
        }
    }

    /**
     * Save features tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_features_settings(array $request): void
    {
        if (!$this->is_option_network_locked('wpcomments_enable_role_badge')) {
            update_option('wpcomments_enable_role_badge', !empty($request['wpcomments_enable_role_badge']) ? 1 : 0);
        }
        if (!$this->is_option_network_locked('wpcomments_enable_report_comments')) {
            update_option('wpcomments_enable_report_comments', !empty($request['wpcomments_enable_report_comments']) ? 1 : 0);
        }

        if (isset($request['wpcomments_report_threshold'])) {
            $threshold = absint($request['wpcomments_report_threshold']);
            update_option('wpcomments_report_threshold', $threshold < 1 ? 3 : min(50, $threshold));
        }
        if (!$this->is_option_network_locked('wpcomments_report_logged_in_only')) {
            update_option('wpcomments_report_logged_in_only', !empty($request['wpcomments_report_logged_in_only']) ? 1 : 0);
        }
        if (!$this->is_option_network_locked('wpcomments_report_min_interval') && isset($request['wpcomments_report_min_interval'])) {
            update_option('wpcomments_report_min_interval', min(1440, absint($request['wpcomments_report_min_interval'])));
        }
        if (!$this->is_option_network_locked('wpcomments_report_retention_days') && isset($request['wpcomments_report_retention_days'])) {
            update_option('wpcomments_report_retention_days', max(1, min(3650, absint($request['wpcomments_report_retention_days']))));
        }
        if (!$this->is_option_network_locked('wpcomments_report_privacy_notice') && isset($request['wpcomments_report_privacy_notice'])) {
            update_option('wpcomments_report_privacy_notice', sanitize_text_field((string) $request['wpcomments_report_privacy_notice']));
        }
    }

    /**
     * Save management tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_management_settings(array $request): void
    {
        $keys = array(
            'wpcomments_enable_delete_pending',
            'wpcomments_enable_frequently_replies',
            'wpcomments_enable_moderation_info',
            'wpcomments_enable_sticky_comments',
            'wpcomments_enable_gongan_beian',
        );
        foreach ($keys as $key) {
            if (!$this->is_option_network_locked($key)) {
                update_option($key, !empty($request[$key]) ? 1 : 0);
            }
        }
        if (
            !$this->is_option_network_locked('wpcomments_wpcy_suite_sync')
            && self::is_required_plugin_active('wp-china-yes')
        ) {
            update_option('wpcomments_wpcy_suite_sync', !empty($request['wpcomments_wpcy_suite_sync']) ? 1 : 0);
        }
        if (
            !$this->is_option_network_locked('wpcomments_ai_moderation')
            && self::is_required_plugin_active('wpmind')
        ) {
            update_option('wpcomments_ai_moderation', !empty($request['wpcomments_ai_moderation']) ? 1 : 0);
        }
    }

    /**
     * Save notifications tab settings (master switch + email notification detail options).
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_notifications_settings(array $request): void
    {
        if (array_key_exists('wpcomments_enable_email_notification', $request) && !$this->is_option_network_locked('wpcomments_enable_email_notification')) {
            update_option('wpcomments_enable_email_notification', !empty($request['wpcomments_enable_email_notification']) ? 1 : 0);
        }

        if (isset($request['wpcomments_email_nonce'])) {
            $email_settings = array(
                'wpcomments_email_admin_notification' => !empty($request['wpcomments_email_admin_notification']) ? 1 : 0,
                'wpcomments_email_admin_email'        => isset($request['wpcomments_email_admin_email']) ? sanitize_email((string) $request['wpcomments_email_admin_email']) : '',
                'wpcomments_email_default_subscribe'  => !empty($request['wpcomments_email_default_subscribe']) ? 1 : 0,
                'wpcomments_email_gdpr_enabled'       => !empty($request['wpcomments_email_gdpr_enabled']) ? 1 : 0,
                'wpcomments_email_privacy_url'        => isset($request['wpcomments_email_privacy_url']) ? esc_url_raw((string) $request['wpcomments_email_privacy_url']) : '',
                'wpcomments_email_from_email'         => isset($request['wpcomments_email_from_email']) ? sanitize_email((string) $request['wpcomments_email_from_email']) : '',
                'wpcomments_email_from_name'          => isset($request['wpcomments_email_from_name']) ? sanitize_text_field((string) $request['wpcomments_email_from_name']) : '',
                'wpcomments_email_subject_type'       => isset($request['wpcomments_email_subject_type']) && 'custom' === sanitize_key((string) $request['wpcomments_email_subject_type']) ? 'custom' : 'default',
                'wpcomments_email_custom_subject'     => isset($request['wpcomments_email_custom_subject']) ? sanitize_text_field((string) $request['wpcomments_email_custom_subject']) : '',
            );
            foreach ($email_settings as $key => $value) {
                update_option($key, $value);
            }
        }
    }

    /**
     * Save advanced tab settings.
     *
     * @param array<string, mixed> $request Unslashed POST payload.
     * @return void
     */
    private function save_advanced_settings(array $request): void
    {
        if (is_multisite()) {
            return;
        }
        update_option('wpcomments_delete_data_on_uninstall', !empty($request['wpcomments_delete_data_on_uninstall']) ? 1 : 0);
    }

}
