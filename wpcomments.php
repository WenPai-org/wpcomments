<?php
/**
 * Plugin Name:  文派品注
 * Description:  文派品注（WPComments）：模块化 WordPress 评论治理与审核增强插件，提供常用回复、防垃圾规则与批量清理工具。
 * Version:      2.0.1
 * Plugin URI:   https://wpcy.com/comments
 * Author:       文派开源
 * Author URI:   https://wpcy.com
 * Text Domain:  wpcomments
 * Domain Path:  /languages
 * Requires at least: 6.2
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * License:      GPL v2 or later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Network:      true
 * Update URI:   https://updates.wenpai.net
 *
 * @package WPComments
 */

namespace WPComments;

if (!defined("WPINC")) {
    die();
}

define("WPCOMMENTS_VERSION", "2.0.1");
define("WPCOMMENTS_DB_VERSION", "4");
define("WPCOMMENTS_PLUGIN_FILE", __FILE__);
define("WPCOMMENTS_URL", plugin_dir_url(__FILE__));
define("WPCOMMENTS_PATH", plugin_dir_path(__FILE__));

$wpcomments_network_activated = is_network_wide(__FILE__);

if (!defined("WPCOMMENTS_IS_NETWORK")) {
    define("WPCOMMENTS_IS_NETWORK", $wpcomments_network_activated);
}

add_action("plugins_loaded", __NAMESPACE__ . "\init");
add_action("init", __NAMESPACE__ . "\load_textdomain", 1);
add_action("init", __NAMESPACE__ . "\maybe_upgrade_database", 5);
add_action("admin_init", __NAMESPACE__ . "\maybe_upgrade_database", 5);
add_action("admin_init", __NAMESPACE__ . '\register_general_settings_field');
add_action("wpcomments_reinit_features", __NAMESPACE__ . '\reinit_features');
add_filter('comment_form_submit_field', __NAMESPACE__ . '\add_comment_context_nonce', 5);
add_filter('preprocess_comment', __NAMESPACE__ . '\validate_comment_context_request', 1);

register_activation_hook(WPCOMMENTS_PLUGIN_FILE, __NAMESPACE__ . "\activate_wpcomments");
register_deactivation_hook(WPCOMMENTS_PLUGIN_FILE, __NAMESPACE__ . "\deactivate_wpcomments");
add_action("wp_initialize_site", __NAMESPACE__ . "\initialize_new_site", 20, 1);
add_action("wpcomments_cleanup_reports", __NAMESPACE__ . "\cleanup_old_reports");

require_once WPCOMMENTS_PATH . "includes/class-wpcomments-bootstrap.php";
require_once WPCOMMENTS_PATH . "includes/class-wpcomments-abilities.php";
require_once WPCOMMENTS_PATH . "includes/class-wpcomments-updater.php";

if (is_readable(WPCOMMENTS_PATH . "lib/wenpai-admin-ui/php/load.php")) {
    require_once WPCOMMENTS_PATH . "lib/wenpai-admin-ui/php/load.php";
}
if (is_readable(WPCOMMENTS_PATH . "lib/wenpai-admin-ui/core/load.php")) {
    require_once WPCOMMENTS_PATH . "lib/wenpai-admin-ui/core/load.php";
}

/**
 * Bootstrap the plugin
 *
 * @since 2.0.0
 * @return void
 */
function init(): void
{
    \WPComments\WPComments_Bootstrap::get_instance()->init();
    if (defined('WP_CLI') && WP_CLI && class_exists('WP_CLI')) {
        \WP_CLI::add_command('wpcomments demo', '\WPComments\Demo\DemoCliCommand');
    }
    \WPComments\WPComments_Abilities::register_hooks();
    // Updater class is deliberately global (unqualified in this namespaced
    // file) so it can be shared verbatim across WenPai plugins.
    new \WPComments_Updater( plugin_basename( WPCOMMENTS_PLUGIN_FILE ), WPCOMMENTS_VERSION );
}

/**
 * Get feature settings (legacy function for backward compatibility)
 *
 * @since 2.0.0
 * @return array Feature settings array
 */
function get_feature_settings(): array
{
    return \WPComments\WPComments_Bootstrap::get_instance()->get_current_settings();
}

/**
 * Is plugin activated network wide?
 */
function is_network_wide(string $plugin_file): bool
{
    if (!is_multisite()) {
        return false;
    }

    if (!function_exists("is_plugin_active_for_network")) {
        require_once ABSPATH . "/wp-admin/includes/plugin.php";
    }

    return is_plugin_active_for_network(plugin_basename($plugin_file));
}

/**
 * Load plugin textdomain
 */
function load_textdomain(): void
{
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    $mofile = WPCOMMENTS_PATH . 'languages/wpcomments-' . sanitize_file_name($locale) . '.mo';
    if (is_readable($mofile)) {
        \load_textdomain('wpcomments', $mofile);
    }
}

/**
 * Add a nonce for WPComments-specific fields in the public comment form.
 *
 * The nonce is only enforced when a WPComments field is submitted, so native
 * REST, XML-RPC, and programmatic comment creation keep their core behavior.
 *
 * @param string $submit_field Existing submit field HTML.
 * @return string
 */
function add_comment_context_nonce(string $submit_field): string
{
    return wp_nonce_field('wpcomments_comment_context', 'wpcomments_comment_nonce', true, false) . $submit_field;
}

/**
 * Read a scalar POST value without exposing an unsanitized superglobal to callers.
 */
function comment_request_value(string $key): string
{
    $value = filter_input(INPUT_POST, $key, FILTER_UNSAFE_RAW);
    return is_string($value) ? wp_unslash($value) : '';
}

/**
 * Verify the public-comment nonce before persisting WPComments-specific data.
 */
function verify_comment_context_nonce(): bool
{
    $nonce = comment_request_value('wpcomments_comment_nonce');
    return '' !== $nonce && (bool) wp_verify_nonce(sanitize_text_field($nonce), 'wpcomments_comment_context');
}

/**
 * Reject forged WPComments-specific public fields before WordPress inserts a comment.
 *
 * @param array<string,mixed> $commentdata Core comment data.
 * @return array<string,mixed>
 */
function validate_comment_context_request(array $commentdata): array
{
    $has_plugin_field = '' !== comment_request_value('wp-comment-private')
        || '' !== comment_request_value('wpcomments_subscribe_to_comment')
        || '' !== comment_request_value('wpcomments_gdpr');
    if ($has_plugin_field && !verify_comment_context_nonce()) {
        wp_die(esc_html__('Security check failed.', 'wpcomments'), '', array('response' => 403));
    }
    return $commentdata;
}

/**
 * Register general settings field for comments
 */
function register_general_settings_field(): void
{
    \register_setting("general", "wpcomments_disable_comments", [
        "type"              => "boolean",
        "sanitize_callback" => "boolval",
        "default"           => false,
    ]);
    \add_settings_field("wpcomments-disable-comments", __("禁用评论", "wpcomments"), __NAMESPACE__ . '\render_general_settings_field', "general");
}

/**
 * Render general settings field
 */
function render_general_settings_field(): void
{
    $network_disabled = false;
    $disabled_attr    = "";
    $description      = __("启用后将完全禁用WordPress的评论系统，包括前台显示和后台管理。", "wpcomments");

    if (\is_multisite()) {
        $network_disabled = \get_site_option("wpcomments_disable_comments", false);
        if ($network_disabled) {
            $disabled_attr = 'disabled="disabled"';
            $description   = __("评论功能已在网络级别被禁用，无法在此站点单独启用。", "wpcomments");
        }
    }

    $value = $network_disabled ? true : \get_option("wpcomments_disable_comments", false);
    ?>
    <fieldset>
        <legend class="screen-reader-text"><span><?php echo esc_html__("禁用评论", "wpcomments"); ?></span></legend>
        <label for="wpcomments_disable_comments">
            <input <?php checked(true, $value); ?> name="wpcomments_disable_comments" type="checkbox" id="wpcomments_disable_comments" value="1" <?php echo esc_attr($disabled_attr); ?>>
            <?php echo esc_html__("完全禁用此站点的评论功能", "wpcomments"); ?>
        </label>
        <p class="description"><?php echo esc_html($description); ?></p>
        <?php if ($network_disabled) : ?>
        <p class="description"><?php echo esc_html__("此设置由网络管理员控制。", "wpcomments"); ?></p>
        <?php endif; ?>
    </fieldset>
    <?php
}

/**
 * Reinitialize features after settings change
 */
function reinit_features(): void
{
    // 触发可选的重新初始化钩子，避免重复挂载或全局清理
    do_action("wpcomments_reinit", get_feature_settings());
}

/**
 * Activation callback: create reports table and schedule cleanup
 */
function activate_wpcomments($network_wide): void
{
    if (is_multisite() && $network_wide) {
        $sites = get_sites(["fields" => "ids", "number" => 0]);
        foreach ($sites as $site_id) {
            switch_to_blog((int) $site_id);
            wpcomments_create_reports_table();
            wpcomments_schedule_cleanup();
            restore_current_blog();
        }
    } else {
        wpcomments_create_reports_table();
        wpcomments_schedule_cleanup();
    }
}

/**
 * Return the current site's reports table after validating the identifier.
 *
 * WordPress 5.9 does not support the %i placeholder. The prefix and fixed
 * suffix are therefore validated before an identifier is quoted for SQL.
 *
 * @param bool $quoted Whether to return a backtick-quoted identifier.
 * @return string
 * @throws \UnexpectedValueException If the configured prefix is not a SQL identifier.
 */
function reports_table_name(bool $quoted = false): string
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'wpcomments_reports';
    if (1 !== preg_match('/^[A-Za-z0-9_]+$/D', $table_name)) {
        throw new \UnexpectedValueException('Invalid WordPress database prefix.');
    }

    return $quoted ? '`' . $table_name . '`' : $table_name;
}

/**
 * Create reports table (hashed IP)
 */
function wpcomments_create_reports_table(): bool
{
    global $wpdb;
    $table_name = reports_table_name();
    $quoted_table_name = reports_table_name(true);
    $charset_collate = $wpdb->get_charset_collate();
    $is_sqlite = defined("SQLITE_DB_DROPIN_VERSION");

    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- SQLite-compatible table existence probe must be live.
    $table_exists_before = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table_name))) === $table_name;

    if ($table_exists_before && (int) get_option("wpcomments_db_version", 0) < 4) {
        // Deduplicate any legacy duplicate (comment_id, user_ip_hash) rows before adding UNIQUE KEY.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- one-time upgrade dedup before UNIQUE index creation.
        $wpdb->query(
            "DELETE FROM {$quoted_table_name} WHERE id NOT IN (SELECT keep_id FROM (SELECT MIN(id) AS keep_id FROM {$quoted_table_name} GROUP BY comment_id, user_ip_hash) AS keep_rows)" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- validated identifier.
        );
        if (!$is_sqlite) {
            // Drop legacy non-unique comment_ip index via information_schema so dbDelta can create UNIQUE KEY comment_ip cleanly.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- live metadata check during DB v4 migration.
            $non_unique_index = (int) $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s AND INDEX_NAME = %s AND NON_UNIQUE = 1",
                    $table_name,
                    "comment_ip"
                )
            );
            if ($non_unique_index > 0) {
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- validated identifier; upgrading index to UNIQUE.
                $wpdb->query("ALTER TABLE {$quoted_table_name} DROP INDEX comment_ip");
            }
        }
    }

    // dbDelta() requires the canonical "CREATE TABLE table" form to alter legacy schemas.
    $sql = "CREATE TABLE {$table_name} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        comment_id bigint(20) unsigned NOT NULL,
        user_id bigint(20) unsigned NOT NULL DEFAULT 0,
        user_ip varchar(64) NOT NULL DEFAULT '',
        user_ip_hash char(64) NOT NULL DEFAULT '',
        reason varchar(255) NOT NULL DEFAULT '',
        report_time datetime NULL DEFAULT NULL,
        report_date datetime NULL DEFAULT NULL,
        PRIMARY KEY  (id),
        KEY comment_id (comment_id),
        KEY user_id (user_id),
        KEY user_ip_hash (user_ip_hash),
        KEY report_date (report_date),
        UNIQUE KEY comment_ip (comment_id, user_ip_hash),
        KEY ip_date (user_ip_hash, report_date)
    ) {$charset_collate};";
    if (!function_exists("dbDelta")) {
        require_once ABSPATH . "wp-admin/includes/upgrade.php";
    }
    dbDelta($sql);

    if ($table_exists_before) {
        $table_exists = true;
    } else {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- SQLite-compatible table existence probe must be live.
        $table_exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $wpdb->esc_like($table_name))) === $table_name;
    }
    $columns = [];
    $indexes = [];
    if ($table_exists && !$is_sqlite) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- validated identifier; schema inspection must be live.
        $columns = (array) $wpdb->get_col("SHOW COLUMNS FROM {$quoted_table_name}", 0);
    }

    $schema_valid = (bool) apply_filters("wpcomments_database_schema_valid", $table_exists, $table_name, $columns, $indexes);
    if (!$schema_valid) {
        do_action("wpcomments_database_upgrade_failed", $table_name, $wpdb->last_error);
        return false;
    }

    if (!$is_sqlite && in_array("report_time", $columns, true) && in_array("report_date", $columns, true)) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- one-time custom-table migration; writes are not cached.
        $migration_result = $wpdb->query(
            "UPDATE {$quoted_table_name} SET report_date = report_time WHERE (report_date IS NULL OR CAST(report_date AS CHAR) = '0000-00-00 00:00:00') AND report_time IS NOT NULL AND CAST(report_time AS CHAR) <> '0000-00-00 00:00:00'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- validated identifier; legacy MySQL zero-date backfill.
        );
        if (false === $migration_result) {
            do_action("wpcomments_database_upgrade_failed", $table_name, $wpdb->last_error);
            return false;
        }
    }

    // Version 3 stores only positive subscriptions. Removing legacy "off" rows
    // makes the indexed meta_key proportional to subscribers instead of comments.
    delete_metadata('comment', 0, 'wpcomments_subscribe_to_comment', 'off', true);
    update_option("wpcomments_db_version", WPCOMMENTS_DB_VERSION, false);
    return true;
}

/**
 * Upgrade the current site's report schema lazily.
 */
function maybe_upgrade_database(): void
{
    if ((string) get_option("wpcomments_db_version", "") !== WPCOMMENTS_DB_VERSION) {
        if (wpcomments_create_reports_table() && function_exists("wp_next_scheduled")) {
            wpcomments_schedule_cleanup();
        }
    }
}

/**
 * Initialize storage for sites created after network activation.
 *
 * @param \WP_Site $site New site object.
 */
function initialize_new_site($site): void
{
    if (!is_multisite() || !is_plugin_active_for_network(plugin_basename(WPCOMMENTS_PLUGIN_FILE))) {
        return;
    }

    switch_to_blog((int) $site->blog_id);
    wpcomments_create_reports_table();
    wpcomments_schedule_cleanup();
    restore_current_blog();
}

/**
 * Clear all WPComments scheduled Cron hooks for the current site.
 */
function clear_scheduled_hooks(): void
{
    foreach (["wpcomments_cleanup_reports", "wpcomments_reinit_features", "wenpai_core_usage_beacon_wpcomments"] as $hook) {
        wp_clear_scheduled_hook($hook);
        if (function_exists("wp_unschedule_hook")) {
            wp_unschedule_hook($hook);
        }
    }
}

/**
 * Remove scheduled jobs without deleting comments, options, or reports.
 *
 * @param bool $network_wide Whether the plugin is network deactivated.
 */
function deactivate_wpcomments($network_wide): void
{
    if (is_multisite() && $network_wide) {
        foreach (get_sites(["fields" => "ids", "number" => 0]) as $site_id) {
            switch_to_blog((int) $site_id);
            clear_scheduled_hooks();
            restore_current_blog();
        }
        return;
    }

    clear_scheduled_hooks();
}

/**
 * Schedule daily cleanup for old reports
 */
function wpcomments_schedule_cleanup(): void
{
    if (!wp_next_scheduled("wpcomments_cleanup_reports")) {
        wp_schedule_event(time() + DAY_IN_SECONDS, "daily", "wpcomments_cleanup_reports");
    }
}

/**
 * Cleanup old reports older than retention days (default 90)
 */
function cleanup_old_reports(): void
{
    global $wpdb;
    $table_name   = reports_table_name(true);
    $default_days = \apply_filters("wpcomments_report_retention_days", 90);
    $days         = (int) (\class_exists("WPComments\\WPComments_Network_Settings")
        ? \WPComments\WPComments_Network_Settings::get_effective_setting("wpcomments_report_retention_days", $default_days)
        : \get_option("wpcomments_report_retention_days", $default_days));
    $days   = max(1, min(3650, $days));
    $cutoff = gmdate("Y-m-d H:i:s", time() - $days * DAY_IN_SECONDS);
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,PluginCheck.Security.DirectDB.UnescapedDBParameter -- scheduled custom-table write; writes are not cached.
    $wpdb->query($wpdb->prepare("DELETE FROM {$table_name} WHERE report_date < %s", $cutoff)); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- table identifier is validated.
    wp_cache_delete('admin_reports', 'wpcomments');
}
