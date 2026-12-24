<?php
/**
 * Static-analysis constants and stubs normally defined by WordPress, WP-CLI, and the plugin entrypoint.
 *
 * @package WPComments
 */

if (!defined('WPCOMMENTS_PATH')) {
    define('WPCOMMENTS_PATH', dirname(__DIR__) . '/');
}
if (!defined('WPCOMMENTS_URL')) {
    define('WPCOMMENTS_URL', 'https://example.test/wp-content/plugins/wpcomments/');
}
if (!defined('WPCOMMENTS_VERSION')) {
    define('WPCOMMENTS_VERSION', '2.0.1');
}
if (!defined('WPCOMMENTS_IS_NETWORK')) {
    define('WPCOMMENTS_IS_NETWORK', false);
}
if (!defined('WPCOMMENTS_DB_VERSION')) {
    define('WPCOMMENTS_DB_VERSION', 2);
}
if (!defined('NONCE_SALT')) {
    define('NONCE_SALT', 'static-analysis-only');
}

if (!class_exists('WP_CLI', false)) {
    /**
     * Static-analysis-only WP_CLI stub.
     */
    class WP_CLI {
        /**
         * @param string|WP_Error $message Error message.
         * @param bool|int        $exit    Whether to exit.
         * @return void
         */
        public static function error($message, $exit = true): void {}

        /**
         * @param string $message Success message.
         * @return void
         */
        public static function success($message): void {}

        /**
         * @param string $message Line output.
         * @return void
         */
        public static function line($message = ''): void {}

        /**
         * @param string          $name     Command name.
         * @param callable|string $callable Command callback or class name.
         * @param array<mixed>    $args     Optional registration arguments.
         * @return bool
         */
        public static function add_command($name, $callable, $args = array()): bool
        {
            return true;
        }
    }
}
