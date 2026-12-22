<?php
/**
 * WenPai Cloud Bridge self-updater adapter for WPComments.
 *
 * Delegates update checks, plugin details modal formatting, SHA-256 / Ed25519
 * integrity verification, and negative caching to
 * `\WenPai\PluginCore\Updater\UpdaterClient` while preserving the global
 * `\WPComments_Updater` contract and `wpcomments_updater_override` /
 * `wenpai_updater_override` cooperative takeover hooks.
 *
 * @package  WPComments
 * @requires WordPress 5.9+
 * @requires PHP 7.4+
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'WPComments_Updater' ) ) {
	return;
}

/**
 * Thin global adapter wrapping `\WenPai\PluginCore\Updater\UpdaterClient`.
 */
class WPComments_Updater {

	const VERSION         = '2.0.0';
	const API_URL         = 'https://updates.wenpai.net/api/v1';
	const PLUGIN_HOME_URL = 'https://wpcy.com/wpcomments';

	/**
	 * Plugin basename (`wpcomments/wpcomments.php`).
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Plugin directory slug (`wpcomments`).
	 *
	 * @var string
	 */
	private $slug;

	/**
	 * Current installed version.
	 *
	 * @var string
	 */
	private $version;

	/**
	 * Underlying Plugin Core UpdaterClient instance.
	 *
	 * @var \WenPai\PluginCore\Updater\UpdaterClient|null
	 */
	private $client = null;

	/**
	 * Whether WordPress update hooks were registered.
	 *
	 * @var bool
	 */
	private $registered = false;

	/**
	 * Initialize updater and attach WordPress hooks unless overridden.
	 *
	 * @param string               $plugin_file Plugin basename.
	 * @param string               $version     Installed plugin version.
	 * @param array<string, mixed> $options     Optional UpdaterClient overrides (e.g. transport, plugins_root).
	 */
	public function __construct( string $plugin_file, string $version, array $options = array() ) {
		$this->plugin_file = ltrim( $plugin_file, '/\\' );
		$dir               = dirname( $this->plugin_file );
		$this->slug        = ( '' !== $dir && '.' !== $dir ) ? $dir : 'wpcomments';
		$this->version     = $version;

		self::ensure_core_loaded();

		if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			$defaults = array(
				'slug'            => $this->slug,
				'home_url'        => self::PLUGIN_HOME_URL,
				'api_url'         => self::API_URL,
				'override_filter' => 'wpcomments_updater_override',
				'brand_callback'  => array( __CLASS__, 'resolve_whitelabel_brand' ),
			);
			if ( defined( 'WPCOMMENTS_PATH' ) ) {
				$defaults['plugins_root'] = dirname( rtrim( (string) WPCOMMENTS_PATH, '/\\' ) );
			}

			$this->client     = new \WenPai\PluginCore\Updater\UpdaterClient(
				$this->plugin_file,
				$this->version,
				array_merge( $defaults, $options )
			);
			$this->registered = $this->client->register();
			return;
		}

		$is_overridden = false;
		if ( function_exists( 'apply_filters' ) ) {
			$is_overridden = (bool) apply_filters( 'wpcomments_updater_override', false, $this->slug, $this->plugin_file );
			if ( ! $is_overridden ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
				$is_overridden = (bool) apply_filters( 'wenpai_updater_override', false, $this->slug, $this->plugin_file );
			}
		}

		if ( ! $is_overridden && function_exists( 'add_filter' ) ) {
			add_filter( 'update_plugins_updates.wenpai.net', array( $this, 'check_update' ), 10, 4 );
			add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
			$this->registered = true;
		}
	}

	/**
	 * Ensure bundled WenPai Plugin Core is registered and booted when available.
	 *
	 * @return void
	 */
	public static function ensure_core_loaded(): void {
		if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
			return;
		}
		$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
		if ( is_readable( $core_loader ) ) {
			require_once $core_loader;
		}
		if ( ! class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
			wenpai_plugin_core_boot();
		}
	}

	/**
	 * Resolve active whitelabel brand name from WPComments_Suite_Integration when loaded.
	 *
	 * @return string
	 */
	public static function resolve_whitelabel_brand(): string {
		if ( class_exists( '\WPComments\WPComments_Suite_Integration', false ) ) {
			$display = \WPComments\WPComments_Suite_Integration::display();
			if ( ! empty( $display['whitelabel'] ) && ! empty( $display['brand'] ) && is_string( $display['brand'] ) ) {
				return trim( $display['brand'] );
			}
			return '';
		}
		if ( function_exists( 'apply_filters' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite hook.
			$filtered = apply_filters( 'wenpai_plugin_display', array(), 'wpcomments' );
			if ( is_array( $filtered ) && ! empty( $filtered['brand'] ) && is_string( $filtered['brand'] ) ) {
				$brand = trim( $filtered['brand'] );
				if ( '' !== $brand && '文派评论' !== $brand && 'WPComments' !== $brand ) {
					return $brand;
				}
			}
		}
		return '';
	}

	/**
	 * Expose underlying Plugin Core UpdaterClient instance.
	 *
	 * @return \WenPai\PluginCore\Updater\UpdaterClient|null
	 */
	public function client(): ?\WenPai\PluginCore\Updater\UpdaterClient {
		return $this->client;
	}

	/**
	 * Whether update hooks were registered (false when yielded to override filter).
	 *
	 * @return bool
	 */
	public function is_registered(): bool {
		return $this->registered;
	}

	/**
	 * Check for plugin updates via Update URI (`update_plugins_updates.wenpai.net`).
	 *
	 * @param array<string, mixed>|object|false $update      Existing update payload.
	 * @param array<string, mixed>              $plugin_data Local plugin header data.
	 * @param string                            $plugin_file Plugin basename.
	 * @param string[]                          $locales     Installed locales.
	 * @return array<string, mixed>|object|false
	 */
	public function check_update( $update, array $plugin_data, string $plugin_file, array $locales ) {
		if ( $plugin_file !== $this->plugin_file || null === $this->client ) {
			return $update;
		}
		if ( ! isset( $plugin_data['Version'] ) || '' === trim( (string) $plugin_data['Version'] ) ) {
			$plugin_data['Version'] = $this->version;
		}
		return $this->client->check_update( $update, $plugin_data, $plugin_file, $locales );
	}

	/**
	 * Plugin details modal metadata (`plugins_api`).
	 *
	 * @param false|object|array<string, mixed> $result Existing result.
	 * @param string                            $action API action.
	 * @param object                            $args   Request arguments.
	 * @return false|object|array<string, mixed>
	 */
	public function plugin_info( $result, string $action, object $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || $args->slug !== $this->slug || null === $this->client ) {
			return $result;
		}
		return $this->client->plugin_info( $result, $action, $args );
	}
}
