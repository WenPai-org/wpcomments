<?php
/**
 * WPComments Network Settings Persistence Trait.
 *
 * @package WPComments
 * @since   2.0.0
 */

namespace WPComments;

if (!defined('ABSPATH')) {
    exit;
}

trait WPComments_Network_Persistence_Trait
{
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
                if (array_key_exists('_wenpai_hide_subsite_menu', $request)) {
                    $hide_val = in_array(strtolower(trim((string) $request['_wenpai_hide_subsite_menu'])), array('1', 'true', 'yes', 'on'), true);
                    WPComments_Multisite_Store::set_subsite_menu_hidden($hide_val);
                }
                WPComments_Multisite_Store::set_locked_keys($controlled_options);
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

        if (class_exists(__NAMESPACE__ . '\\WPComments_Multisite_Store', false)) {
            $mirror = array();
            foreach (array_keys(WPComments_Multisite_Store::defaults()) as $mkey) {
                $sentinel = '__wpcomments_missing__';
                $mval = get_site_option($mkey, $sentinel);
                if ($sentinel !== $mval) {
                    $mirror[$mkey] = $mval;
                }
            }
            if (!empty($mirror)) {
                WPComments_Multisite_Store::save_network_values($mirror);
            }
            if (isset($request['_wenpai_lock_scope'])) {
                $scope = sanitize_key((string) $request['_wenpai_lock_scope']);
                if (isset(WPComments_Multisite_Store::TAB_KEY_GROUPS[$scope])) {
                    $group_keys = WPComments_Multisite_Store::TAB_KEY_GROUPS[$scope];
                    $submitted  = isset($request['_wenpai_locked_keys'])
                        ? array_map('sanitize_key', (array) $request['_wenpai_locked_keys'])
                        : array();
                    $scoped = array_values(array_intersect($group_keys, $submitted));
                    $other  = array_values(array_diff(WPComments_Multisite_Store::get_locked_keys(), $group_keys));
                    WPComments_Multisite_Store::set_locked_keys(array_merge($other, $scoped));
                }
            }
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

}
