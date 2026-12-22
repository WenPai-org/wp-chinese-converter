<?php
/**
 * Deterministic zero-PII fixture catalog for WP Chinese Converter (DEMO-STD-2026-21).
 *
 * @package WPChineseConverter\Demo
 */

namespace WPCC\Demo;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class DemoCatalog {

	public const STATES = array( 'empty', 'demo', 'error', 'multisite' );

	/**
	 * Site options tracked in pre-demo snapshot.
	 *
	 * @return string[]
	 */
	public static function tracked_site_options(): array {
		return array(
			'wpcc_options',
			\WPCC_Multisite_Store::STORE_OPTION,
			\WPCC_Telemetry::OPT_IN_OPTION,
			'wpcc_cache_keys',
			'wpcc_rewrite_autoflush_ts',
			'wpcc_sitemap_rewrite_rules_flushed',
		);
	}

	/**
	 * Network site_options tracked in pre-demo snapshot.
	 *
	 * @return string[]
	 */
	public static function tracked_network_options(): array {
		return array_merge(
			array(
				\WPCC_Multisite_Store::STORE_OPTION,
				\WPCC_Multisite_Store::HIDE_MENU_OPTION,
				'wpcc_network_enabled',
				'wpcc_network_enforce',
				'wpcc_network_controlled_options',
			),
			array_keys( \WPCC_Multisite_Store::LEGACY_NETWORK_MAP )
		);
	}

	/**
	 * Build deterministic fixture payload for a target state.
	 *
	 * @param string $state 'empty'|'demo'|'error'|'multisite'
	 * @return array<string, mixed>
	 */
	public static function fixture_for_state( string $state ): array {
		$defaults = \WPCC_Multisite_Store::defaults();

		switch ( $state ) {
			case 'empty':
				return array(
					'options' => array_merge(
						$defaults,
						array(
							'wpcc_engine'          => 'mediawiki',
							'wpcc_used_langs'      => array(),
							'wpcc_show_more_langs' => 0,
							'wpcc_use_permalink'   => 0,
							'wpcco_use_sitemap'    => 0,
						)
					),
					'stats'   => array(
						'state' => 'empty',
					),
				);

			case 'error':
				return array(
					'options' => array_merge(
						$defaults,
						array(
							'wpcc_engine'          => 'opencc',
							'wpcc_used_langs'      => array(),
							'wpcc_show_more_langs' => 1,
							'wpcc_use_permalink'   => 2,
						)
					),
					'stats'   => array(
						'state'        => 'error',
						'notice_level' => 'warn',
						'notice_text'  => __( '演示状态（待排查）：当前尚未勾选任何启用语种且开启了路径前缀，请勾选目标中文变体并刷新重写规则。', 'wp-chinese-converter' ),
					),
				);

			case 'multisite':
				$net_opts = array_merge(
					$defaults,
					array(
						'wpcc_engine'               => 'opencc',
						'wpcc_used_langs'           => array( 'zh-cn', 'zh-tw', 'zh-hk' ),
						'wpcc_show_more_langs'      => 0,
						'wpcc_use_permalink'        => 2,
						'wpcc_search_conversion'    => 2,
						'wpcc_enable_hreflang_tags' => 1,
						'wpcc_enable_cache_addon'   => 1,
						'cntip'                     => '简体中文',
						'twtip'                     => '台灣正體',
						'hktip'                     => '港澳繁體',
					)
				);
				return array(
					'options'         => $net_opts,
					'network'         => $net_opts,
					'locked'          => array( 'wpcc_engine', 'wpcc_use_permalink' ),
					'blog_2_override' => array(
						'wpcc_translate_type' => 1,
						'nctip'               => '显示原文',
					),
					'stats'           => array(
						'state' => 'multisite',
					),
				);

			case 'demo':
			default:
				return array(
					'options' => array_merge(
						$defaults,
						array(
							'wpcc_engine'                    => 'opencc',
							'wpcc_used_langs'                => array( 'zh-cn', 'zh-tw', 'zh-hk', 'zh-sg' ),
							'wpcc_show_more_langs'           => 1,
							'wpcc_translate_type'            => 1,
							'cntip'                          => '简体中文',
							'twtip'                          => '台灣正體',
							'hktip'                          => '港澳繁體',
							'sgtip'                          => '马新简体',
							'nctip'                          => '原文阅读',
							'wpcc_use_permalink'             => 2,
							'wpcc_browser_redirect'          => 2,
							'wpcc_auto_language_recong'      => 1,
							'wpcc_use_cookie_variant'        => 2,
							'wpcc_search_conversion'         => 2,
							'wpcc_no_conversion_tag'         => 'pre,code,kbd',
							'wpcc_no_conversion_ja'          => 1,
							'wpcc_enable_hreflang_tags'      => 1,
							'wpcc_enable_hreflang_x_default' => 1,
							'wpcc_hreflang_x_default'        => 'zh-cn',
							'wpcco_use_sitemap'              => 1,
							'wpcc_enable_cache_addon'        => 1,
						)
					),
					'stats'   => array(
						'state' => 'demo',
					),
				);
		}
	}
}
