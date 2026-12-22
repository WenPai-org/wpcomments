<?php
/**
 * Deterministic zero-PII fixture catalog for WPComments (DEMO-STD-2026-21).
 *
 * @package WPComments\Demo
 */

namespace WPComments\Demo;

use WPComments\WPComments_Multisite_Store;
use WPComments\WPComments_Telemetry;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class DemoCatalog {

	/**
	 * Site options tracked in backup snapshot.
	 *
	 * @return string[]
	 */
	public static function tracked_site_options(): array {
		return array_merge(
			array_keys( WPComments_Multisite_Store::defaults() ),
			array(
				'wpcomments_private_comment_options',
				'wpcomments_comment_limiter_options',
				'wpcomments_report_threshold',
				'wpcomments_frequently_replies',
				WPComments_Multisite_Store::STORE_OPTION,
				WPComments_Telemetry::OPT_IN_OPTION,
			)
		);
	}

	/**
	 * Network site options tracked in backup snapshot.
	 *
	 * @return string[]
	 */
	public static function tracked_network_options(): array {
		return array_merge(
			array_keys( WPComments_Multisite_Store::defaults() ),
			array(
				'wpcomments_network_enabled',
				'wpcomments_network_enforce',
				'wpcomments_network_controlled_options',
				'wpcomments_allow_site_override',
				WPComments_Multisite_Store::STORE_OPTION,
				'wenpai_core_hide_subsite_menu_wpcomments',
			)
		);
	}

	/**
	 * Return deterministic zero-PII fixture definition for a target state.
	 *
	 * @param string $state One of: empty, demo, error, multisite.
	 * @return array<string, mixed>
	 */
	public static function fixture_for_state( string $state ): array {
		$base = WPComments_Multisite_Store::defaults();
		if ( 'empty' === $state ) {
			return array(
				'site'  => $base,
				'stats' => array(
					'active' => true,
					'state'  => 'empty',
				),
			);
		}

		if ( 'error' === $state ) {
			return array(
				'site'  => array_merge(
					$base,
					array(
						'wpcomments_enable_validation'      => 1,
						'wpcomments_enable_report_comments' => 1,
						'wpcomments_report_threshold'       => 3,
					)
				),
				'stats' => array(
					'active'       => true,
					'state'        => 'error',
					'notice_level' => 'warn',
					'notice_text'  => __( '演示故障态：检测到举报防刷数据表尚未完成结构升级，后台已降级使用内存计数保护（无外部请求模拟）。', 'wpcomments' ),
				),
			);
		}

		if ( 'multisite' === $state ) {
			$net = array_merge(
				$base,
				array(
					'wpcomments_enable_validation'           => 1,
					'wpcomments_enable_remove_website_field' => 1,
					'wpcomments_enable_role_badge'           => 1,
					'wpcomments_enable_report_comments'      => 1,
					'wpcomments_report_retention_days'       => 90,
				)
			);
			return array(
				'site'            => $net,
				'network'         => $net,
				'locked'          => array(
					'wpcomments_disable_comments',
					'wpcomments_enable_validation',
					'wpcomments_enable_remove_website_field',
				),
				'blog_2_override' => array(
					'wpcomments_enable_sticky_comments' => 1,
					'wpcomments_report_retention_days'  => 30,
				),
				'stats'           => array(
					'active' => true,
					'state'  => 'multisite',
				),
			);
		}

		return array(
			'site'  => array_merge(
				$base,
				array(
					'wpcomments_enable_validation'           => 1,
					'wpcomments_enable_remove_website_field' => 1,
					'wpcomments_enable_private_comments'     => 1,
					'wpcomments_enable_comment_limiter'      => 1,
					'wpcomments_enable_role_badge'           => 1,
					'wpcomments_enable_report_comments'      => 1,
					'wpcomments_enable_frequently_replies'   => 1,
					'wpcomments_enable_moderation_info'      => 1,
					'wpcomments_enable_sticky_comments'      => 1,
					'wpcomments_report_threshold'            => 3,
					'wpcomments_comment_limiter_options'     => array(
						'minimum_characters'   => 10,
						'maximum_characters'   => 800,
						'minimum_message'      => '评论内容请不少于 10 个字。',
						'maximum_message'      => '评论内容请控制在 800 字以内。',
						'enable_admin_feature' => 'yes',
					),
					'wpcomments_frequently_replies'          => array(
						array(
							'title'   => '感谢反馈',
							'content' => '感谢您的详实反馈，我们已记录并排入近期迭代计划。',
						),
						array(
							'title'   => '文档指引',
							'content' => '相关配置步骤可参考文派官方文档中心的操作说明。',
						),
					),
				)
			),
			'stats' => array(
				'active' => true,
				'state'  => 'demo',
			),
		);
	}
}
