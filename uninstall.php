<?php
/**
 * Uninstall cleanup for WPComments.
 *
 * Unconditionally clears all scheduled WP-Cron hooks and temporary transients
 * across single-site and multisite installations, while preserving user comments,
 * report records, and settings unless explicit data deletion was opted into.
 *
 * @package WPComments
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

if ( ! function_exists( 'wpcomments_clear_scheduled_hooks_for_blog' ) ) {
    /**
     * Clear all WPComments scheduled Cron hooks for the current blog.
     *
     * @return void
     */
    function wpcomments_clear_scheduled_hooks_for_blog() {
        wp_clear_scheduled_hook( 'wpcomments_cleanup_reports' );
        wp_clear_scheduled_hook( 'wpcomments_reinit_features' );
        wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wpcomments' );
        if ( function_exists( 'wp_unschedule_hook' ) ) {
            wp_unschedule_hook( 'wpcomments_cleanup_reports' );
            wp_unschedule_hook( 'wpcomments_reinit_features' );
            wp_unschedule_hook( 'wenpai_core_usage_beacon_wpcomments' );
        }
    }
}

if ( ! function_exists( 'wpcomments_delete_updater_transients' ) ) {
    /**
     * Clear PluginCore self-updater site transients for wpcomments.
     *
     * @return void
     */
    function wpcomments_delete_updater_transients() {
        if ( ! function_exists( 'delete_site_transient' ) ) {
            return;
        }
        $plugin_key = 'wpcomments/wpcomments.php';
        $lat_key    = 'wenpai_upd_int_lat_' . substr( md5( $plugin_key ), 0, 16 );
        if ( function_exists( 'get_site_transient' ) ) {
            $latest = get_site_transient( $lat_key );
            if ( is_array( $latest ) && ! empty( $latest['package'] ) ) {
                delete_site_transient(
                    'wenpai_upd_int_' . substr( hash( 'sha256', $plugin_key . '|' . (string) $latest['package'] ), 0, 20 )
                );
            }
        }
        delete_site_transient( $lat_key );
        delete_site_transient( 'wenpai_upd_neg_' . md5( $plugin_key ) );
        delete_site_transient( 'wenpai_upd_inf_' . md5( $plugin_key ) );
    }
}

if ( ! function_exists( 'wpcomments_delete_blog_transients' ) ) {
    /**
     * Delete wpcomments_* transients for the current blog (and single-site site transients).
     *
     * @return void
     */
    function wpcomments_delete_blog_transients() {
        global $wpdb;
        if (
            ! is_object( $wpdb )
            || empty( $wpdb->options )
            || ! method_exists( $wpdb, 'prepare' )
            || ! method_exists( $wpdb, 'esc_like' )
        ) {
            return;
        }

        $transient_like      = $wpdb->esc_like( '_transient_wpcomments_' ) . '%';
        $timeout_like        = $wpdb->esc_like( '_transient_timeout_wpcomments_' ) . '%';
        $site_transient_like = $wpdb->esc_like( '_site_transient_wpcomments_' ) . '%';
        $site_timeout_like   = $wpdb->esc_like( '_site_transient_timeout_wpcomments_' ) . '%';

        if ( method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_transient' ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup enumerates dynamic wpcomments_* transient keys.
            $rows = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                    $transient_like
                )
            );
            if ( is_array( $rows ) ) {
                $prefix_len = strlen( '_transient_' );
                foreach ( $rows as $option_name ) {
                    $option_name = (string) $option_name;
                    if ( 0 === strpos( $option_name, '_transient_wpcomments_' ) ) {
                        delete_transient( substr( $option_name, $prefix_len ) );
                    }
                }
            }
        }

        if ( ! is_multisite() && method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_site_transient' ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Single-site uninstall cleanup enumerates site transients stored in options.
            $site_rows = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
                    $site_transient_like
                )
            );
            if ( is_array( $site_rows ) ) {
                $site_prefix_len = strlen( '_site_transient_' );
                foreach ( $site_rows as $option_name ) {
                    $option_name = (string) $option_name;
                    if ( 0 === strpos( $option_name, '_site_transient_wpcomments_' ) ) {
                        delete_site_transient( substr( $option_name, $site_prefix_len ) );
                    }
                }
            }
        }

        if ( method_exists( $wpdb, 'query' ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall sweep for expired or orphaned wpcomments_* transient rows.
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
                    $transient_like,
                    $timeout_like,
                    $site_transient_like,
                    $site_timeout_like
                )
            );
        }
    }
}

if ( ! function_exists( 'wpcomments_delete_network_transients' ) ) {
    /**
     * Delete network-level wpcomments_* site transients on multisite installations.
     *
     * @return void
     */
    function wpcomments_delete_network_transients() {
        global $wpdb;
        if (
            ! is_object( $wpdb )
            || empty( $wpdb->sitemeta )
            || ! method_exists( $wpdb, 'prepare' )
            || ! method_exists( $wpdb, 'esc_like' )
        ) {
            return;
        }

        $site_transient_like = $wpdb->esc_like( '_site_transient_wpcomments_' ) . '%';
        $site_timeout_like   = $wpdb->esc_like( '_site_transient_timeout_wpcomments_' ) . '%';

        if ( method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_site_transient' ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Multisite uninstall cleanup enumerates dynamic wpcomments_* site transients.
            $meta_rows = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
                    $site_transient_like
                )
            );
            if ( is_array( $meta_rows ) ) {
                $site_prefix_len = strlen( '_site_transient_' );
                foreach ( $meta_rows as $meta_key ) {
                    $meta_key = (string) $meta_key;
                    if ( 0 === strpos( $meta_key, '_site_transient_wpcomments_' ) ) {
                        delete_site_transient( substr( $meta_key, $site_prefix_len ) );
                    }
                }
            }
        }

        if ( method_exists( $wpdb, 'query' ) ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Multisite uninstall sweep for expired or orphaned wpcomments_* site transient rows.
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
                    $site_transient_like,
                    $site_timeout_like
                )
            );
        }
    }
}

// Always clear scheduled WP-Cron hooks and temporary transients on uninstall.
wpcomments_delete_updater_transients();
if ( is_multisite() ) {
    wpcomments_delete_network_transients();
    $wpcomments_cron_sites = get_sites(
        array(
            'fields' => 'ids',
            'number' => 0,
        )
    );
    foreach ( $wpcomments_cron_sites as $wpcomments_site_id ) {
        switch_to_blog( (int) $wpcomments_site_id );
        wpcomments_clear_scheduled_hooks_for_blog();
        wpcomments_delete_blog_transients();
        restore_current_blog();
    }
} else {
    wpcomments_clear_scheduled_hooks_for_blog();
    wpcomments_delete_blog_transients();
}

// Preserve user data unless an administrator explicitly opted in before uninstall.
$wpcomments_delete_data = defined( 'WPCOMMENTS_DELETE_DATA_ON_UNINSTALL' )
    && WPCOMMENTS_DELETE_DATA_ON_UNINSTALL;
if ( is_multisite() ) {
    $wpcomments_delete_data = $wpcomments_delete_data || (bool) get_site_option( 'wpcomments_delete_data_on_uninstall', false );
} else {
    $wpcomments_delete_data = $wpcomments_delete_data || (bool) get_option( 'wpcomments_delete_data_on_uninstall', false );
}
if ( ! $wpcomments_delete_data ) {
    return;
}

// Known option keys (site-level)
$wpcomments_option_keys = array(
    // Core toggles
    'wpcomments_disable_comments',
    'wpcomments_enable_role_badge',
    'wpcomments_enable_delete_pending',
    'wpcomments_wpcy_suite_sync',
    'wpcomments_ai_moderation',
    'wpcomments_enable_remove_website_field',
    'wpcomments_enable_frequently_replies',
    'wpcomments_enable_validation',
    'wpcomments_enable_moderation_info',
    'wpcomments_enable_email_notification',
    'wpcomments_enable_private_comments',
    'wpcomments_enable_comment_limiter',
    'wpcomments_enable_report_comments',
    'wpcomments_enable_sticky_comments',
    'wpcomments_enable_gongan_beian',

    // Module settings
    'wpcomments_private_comment_options',
    'wpcomments_comment_limiter_options',
    'wpcomments_report_threshold',
    'wpcomments_report_logged_in_only',
    'wpcomments_report_min_interval',
    'wpcomments_report_retention_days',
    'wpcomments_report_privacy_notice',
    'wpcomments_frequently_replies',
    'wpcomments_character_limiter_options',
    'wpcomments_moderation_info_position',
    'wpcomments_moderation_info_show_author',
    'wpcomments_moderation_show_last_modified',
    'wpcomments_moderation_show_edit_author',
    'wpcomments_db_version',
    'wpcomments_delete_data_on_uninstall',

    // Email notification settings
    'wpcomments_email_admin_notification',
    'wpcomments_email_admin_email',
    'wpcomments_email_default_subscribe',
    'wpcomments_email_gdpr_enabled',
    'wpcomments_email_privacy_url',
    'wpcomments_email_from_email',
    'wpcomments_email_from_name',
    'wpcomments_email_subject_type',
    'wpcomments_email_custom_subject',
    'wpcomments_ms_store',
    'wpcomments_telemetry_opt_in',
    '_wpcomments_demo_backup',
    '_wpcomments_demo_state',
    '_wpcomments_demo_stats',
);

// Network-level keys (site_option)
$wpcomments_network_keys = array(
    'wpcomments_network_enabled',
    'wpcomments_network_enforce',
    'wpcomments_network_controlled_options',
    'wpcomments_allow_site_override',
    'wpcomments_ms_store',
    'wenpai_core_hide_subsite_menu_wpcomments',

    // Network-enforced mirrors (stored as site_option with same keys)
    'wpcomments_disable_comments',
    'wpcomments_enable_validation',
    'wpcomments_enable_remove_website_field',
    'wpcomments_enable_role_badge',
    'wpcomments_enable_delete_pending',
    'wpcomments_enable_frequently_replies',
    'wpcomments_enable_moderation_info',
    'wpcomments_enable_sticky_comments',
    'wpcomments_enable_email_notification',
    'wpcomments_enable_private_comments',
    'wpcomments_enable_comment_limiter',
    'wpcomments_enable_report_comments',
    'wpcomments_report_logged_in_only',
    'wpcomments_report_min_interval',
    'wpcomments_report_retention_days',
    'wpcomments_report_privacy_notice',
    'wpcomments_enable_gongan_beian',
    'wpcomments_delete_data_on_uninstall',
);

$wpcomments_comment_meta_keys = array(
    'wpcomments_private',
    'wpcomments_sticky',
    'wpcomments_subscribe_to_comment',
    'comodinfo_comment_revisions',
    'yjwgaba_ipport',
);

/**
 * Drop reports table for current blog if exists
 */
if ( ! function_exists( 'wpcomments_drop_reports_table_for_blog' ) ) {
    function wpcomments_drop_reports_table_for_blog() {
        global $wpdb;
        if ( ! is_object( $wpdb ) || empty( $wpdb->prefix ) ) {
            return;
        }
        $table_name = $wpdb->prefix . 'wpcomments_reports';
        if ( 1 !== preg_match( '/^[A-Za-z0-9_]+$/D', $table_name ) ) {
            return;
        }
        $wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- explicit opt-in uninstall with a validated identifier; writes are not cached.
    }
}

if ( is_multisite() ) {
    // Delete network-level options
    foreach ( $wpcomments_network_keys as $wpcomments_key ) {
        delete_site_option( $wpcomments_key );
    }

    // Iterate all sites and delete site-level options and tables
    $wpcomments_sites = get_sites(
        array(
            'fields' => 'ids',
            'number' => 0,
        )
    );
    foreach ( $wpcomments_sites as $wpcomments_site_id ) {
        switch_to_blog( (int) $wpcomments_site_id );
        foreach ( $wpcomments_option_keys as $wpcomments_key ) {
            delete_option( $wpcomments_key );
        }
        foreach ( $wpcomments_comment_meta_keys as $wpcomments_key ) {
            delete_metadata( 'comment', 0, $wpcomments_key, '', true );
        }
        wpcomments_drop_reports_table_for_blog();
        restore_current_blog();
    }
} else {
    // Single site: delete options and drop reports table
    foreach ( $wpcomments_option_keys as $wpcomments_key ) {
        delete_option( $wpcomments_key );
    }
    foreach ( $wpcomments_comment_meta_keys as $wpcomments_key ) {
        delete_metadata( 'comment', 0, $wpcomments_key, '', true );
    }
    wpcomments_drop_reports_table_for_blog();
}
