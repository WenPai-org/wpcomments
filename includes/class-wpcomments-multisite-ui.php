<?php
/**
 * Multisite M1 UI helpers for WPComments (MULTISITE-STD-2026-20).
 *
 * Renders wenpai-admin-ui v0.16.2 scope banners, field provenance badges, and inline lock toggles.
 *
 * @package WPComments
 */

namespace WPComments;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class WPComments_Multisite_UI {

	/**
	 * Resolve field provenance source for subsite display.
	 *
	 * @param string $key Option key.
	 * @return string 'constant'|'network_locked'|'site_override'|'network_default'
	 */
	public static function field_provenance( string $key ): string {
		$consts = WPComments_Multisite_Store::constant_map();
		if ( isset( $consts[ $key ] ) && defined( $consts[ $key ] ) ) {
			return 'constant';
		}
		if ( WPComments_Multisite_Store::is_key_locked( $key ) ) {
			return 'network_locked';
		}

		$store    = WPComments_Multisite_Store::store();
		$site_raw = null !== $store ? $store->read_raw( false ) : array();
		if ( array_key_exists( $key, $site_raw ) ) {
			return 'site_override';
		}

		$sentinel = '__wpcomments_opt_missing__';
		$site_val = function_exists( 'get_option' ) ? get_option( $key, $sentinel ) : $sentinel;
		$net_val  = function_exists( 'get_site_option' ) ? get_site_option( $key, $sentinel ) : $sentinel;
		if ( $sentinel !== $site_val && ( $sentinel === $net_val || (string) $site_val !== (string) $net_val ) ) {
			return 'site_override';
		}
		return 'network_default';
	}

	/**
	 * Summarize locked, inherited, and overridden counts for a set of keys.
	 *
	 * @param array<int, string> $keys Option keys.
	 * @return array{locked: int, inherited: int, overridden: int}
	 */
	public static function provenance_summary( array $keys = array() ): array {
		$target = array() !== $keys ? $keys : array_keys( WPComments_Multisite_Store::defaults() );
		$counts = array(
			'locked'     => 0,
			'inherited'  => 0,
			'overridden' => 0,
		);
		foreach ( $target as $key ) {
			$src = self::field_provenance( (string) $key );
			if ( 'constant' === $src || 'network_locked' === $src ) {
				++$counts['locked'];
			} elseif ( 'site_override' === $src ) {
				++$counts['overridden'];
			} else {
				++$counts['inherited'];
			}
		}
		return $counts;
	}

	/**
	 * Render multisite_scope_banner when running in a multisite network.
	 *
	 * @param bool               $is_network True when rendering Network Admin.
	 * @param array<int, string> $keys       Optional keys on active tab.
	 * @param string             $tab        Current tab slug.
	 * @return void
	 */
	public static function render_scope_banner( bool $is_network, array $keys = array(), string $tab = 'basic' ): void {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return;
		}
		if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'multisite_scope_banner' ) ) {
			return;
		}

		if ( $is_network ) {
			\Wenpai_Admin_UI::multisite_scope_banner(
				array(
					'scope' => 'network',
				)
			);
			return;
		}

		$net_tab = in_array( $tab, array( 'basic', 'features', 'management', 'notifications' ), true ) ? $tab : 'network';
		$summary = self::provenance_summary( $keys );
		\Wenpai_Admin_UI::multisite_scope_banner(
			array(
				'scope'           => 'site',
				'locked_count'    => $summary['locked'],
				'inherited_count' => $summary['inherited'],
				'network_url'     => WPComments_Suite_Integration::network_settings_url( array( 'tab' => $net_tab ) ),
			)
		);
	}

	/**
	 * Render field provenance badge pill HTML for subsite rows.
	 *
	 * @param string $key Option key.
	 * @return string
	 */
	public static function provenance_badge_html( string $key ): string {
		if ( '' === $key || ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return '';
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return '';
		}
		if ( ! array_key_exists( $key, WPComments_Multisite_Store::defaults() ) ) {
			return '';
		}
		if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'field_provenance_badge_html' ) ) {
			return '';
		}

		$source = self::field_provenance( $key );
		$labels = array(
			'constant'        => __( '由 wp-config.php 锁定', 'wpcomments' ),
			'network_locked'  => __( '全网锁定', 'wpcomments' ),
			'network_default' => __( '继承全网', 'wpcomments' ),
			'site_override'   => __( '子站自定义', 'wpcomments' ),
		);
		return \Wenpai_Admin_UI::field_provenance_badge_html(
			$source,
			array(
				'label'     => isset( $labels[ $source ] ) ? $labels[ $source ] : '',
				'field_key' => $key,
			)
		);
	}

	/**
	 * Render inline network lock toggle HTML for Network Admin rows.
	 *
	 * @param string $key      Option key.
	 * @param bool   $disabled Whether disabled.
	 * @return string
	 */
	public static function network_lock_toggle_html( string $key, bool $disabled = false ): string {
		if ( '' === $key || ! array_key_exists( $key, WPComments_Multisite_Store::defaults() ) ) {
			return '';
		}
		if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'network_lock_toggle_html' ) ) {
			return '';
		}
		$locked = in_array( $key, WPComments_Multisite_Store::get_locked_keys(), true );
		return \Wenpai_Admin_UI::network_lock_toggle_html(
			$key,
			$locked,
			'_wenpai_locked_keys[]',
			array( 'disabled' => $disabled )
		);
	}
}
