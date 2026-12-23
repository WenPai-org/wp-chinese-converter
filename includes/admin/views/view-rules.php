<?php
/**
 * Tab 2 view: 转换规则 (subnav: routing / exclusions / seo).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/view-rules-exclusions.php';
require_once __DIR__ . '/view-rules-seo.php';

/**
 * Render Tab 2: 转换规则.
 *
 * @param array<string, mixed> $ctx View context.
 * @return void
 */
function wpcc_render_view_rules( array $ctx ): void {
	$sub = (string) ( $ctx['sub'] ?? 'routing' );

	Wenpai_Admin_Shell::page_head( __( '转换规则', 'wp-chinese-converter' ) );

	echo '<div class="wenpai-stack">';

	Wenpai_Admin_UI::subnav(
		array(
			'current' => $sub,
			'label'   => __( '转换规则分区', 'wp-chinese-converter' ),
			'items'   => array(
				array(
					'id'    => 'routing',
					'label' => __( '链接与识别', 'wp-chinese-converter' ),
					'url'   => WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'routing' ) ),
				),
				array(
					'id'    => 'exclusions',
					'label' => __( '排除与落库', 'wp-chinese-converter' ),
					'url'   => WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'exclusions' ) ),
				),
				array(
					'id'    => 'seo',
					'label' => __( '收录与地图', 'wp-chinese-converter' ),
					'url'   => WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'seo' ) ),
				),
			),
		)
	);

	WPCC_Admin_Renderer::render_notice( $ctx );

	if ( 'exclusions' === $sub ) {
		wpcc_render_rules_exclusions( $ctx['options'] );
	} elseif ( 'seo' === $sub ) {
		wpcc_render_rules_seo( $ctx['options'] );
	} else {
		wpcc_render_rules_routing( $ctx['options'], isset( $ctx['display'] ) && is_array( $ctx['display'] ) ? $ctx['display'] : array() );
	}

	echo '</div>';
}

/**
 * Subview 1: 链接与识别 (routing).
 *
 * @param array<string, mixed> $options Current wpcc_options.
 * @return void
 */
function wpcc_render_rules_routing( array $options, array $display = array() ): void {
	$use_permalink = (string) ( (int) ( $options['wpcc_use_permalink'] ?? 0 ) );
	$browser_redir = (string) ( (int) ( $options['wpcc_browser_redirect'] ?? 0 ) );
	$auto_recong   = ! empty( $options['wpcc_auto_language_recong'] );
	$cookie_var    = (string) ( (int) ( $options['wpcc_use_cookie_variant'] ?? 1 ) );
	$search_conv   = (string) ( (int) ( $options['wpcc_search_conversion'] ?? 1 ) );
	$site_base     = rtrim( function_exists( 'home_url' ) ? (string) home_url( '/' ) : 'https://blog.wenpai.org', '/' );

	$sample_tw = '2' === $use_permalink
		? $site_base . '/zh-tw/hello-world/'
		: ( '1' === $use_permalink ? $site_base . '/hello-world/zh-tw/' : $site_base . '/hello-world/?variant=zh-tw' );
	$sample_hk = '2' === $use_permalink
		? $site_base . '/zh-hk/hello-world/'
		: ( '1' === $use_permalink ? $site_base . '/hello-world/zh-hk/' : $site_base . '/hello-world/?variant=zh-hk' );

	$action = WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'routing' ) );
	echo '<form id="wpcc-form-routing" class="wenpai-stack" method="post" action="' . esc_url( $action ) . '">';
	if ( function_exists( 'wp_nonce_field' ) ) {
		wp_nonce_field( 'wpcc_save_settings', 'wpcc_settings_nonce' );
	}
	echo '<input type="hidden" name="wpcco_submitted" value="1">';
	echo '<input type="hidden" name="wpcc_form_section" value="routing">';

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '多语言链接结构', 'wp-chinese-converter' ),
			'icon'  => 'link',
			'tip'   => __( '设置各中文变体页面的对外访问地址形态；配合静态页面缓存时推荐使用路径前缀或路径后缀。', 'wp-chinese-converter' ),
		)
	);

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helpers.
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '语言链接格式', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::seg_radio_control(
			'wpcc_use_permalink',
			$use_permalink,
			array(
				'0' => __( '查询参数', 'wp-chinese-converter' ),
				'1' => __( '路径后缀', 'wp-chinese-converter' ),
				'2' => __( '路径前缀', 'wp-chinese-converter' ),
			)
		),
		__( '保存后自动更新重写规则；若站点尚未开启固定链接，系统会自动回退为查询参数格式。', 'wp-chinese-converter' )
	);

	$url_preview = '<div id="wpcc-url-preview-wrap" data-site-base="' . esc_attr( $site_base ) . '">'
		. Wenpai_Admin_UI::preview_html(
			array(
				'variant' => 'line',
				'rows'    => array(
					array( 'k' => '台灣正體', 'v_html' => '<code id="wpcc-url-preview-tw">' . esc_html( $sample_tw ) . '</code>' ),
					array( 'k' => '港澳繁體', 'v_html' => '<code id="wpcc-url-preview-hk">' . esc_html( $sample_hk ) . '</code>' ),
				),
			)
		)
		. '</div>';

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '链接地址示例', 'wp-chinese-converter' ),
		$url_preview,
		__( '切换上方格式后可在此即时核对生成的文章地址样式。', 'wp-chinese-converter' )
	);
	Wenpai_Admin_UI::card_close();

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '访客语言识别与站内搜索', 'wp-chinese-converter' ),
			'icon'  => 'search',
			'tip'   => __( '为不同中文地区的访客自动呈现匹配的语言版本，并打通简繁双语站内检索。', 'wp-chinese-converter' ),
		)
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '浏览器语言自动适配', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::select_control(
			'wpcc_browser_redirect',
			$browser_redir,
			array(
				'0' => __( '关闭（保持站点原文）', 'wp-chinese-converter' ),
				'2' => __( '按浏览器语言直接转换内容', 'wp-chinese-converter' ),
				'1' => __( '跳转至对应语言变体链接', 'wp-chinese-converter' ),
			),
			'wpcc-field-browser-redirect'
		),
		__( '根据访客浏览器首选语言自动提供对应繁简版本，不会对搜索引擎抓取程序触发跳转。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-browser-redirect'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '相近地区语系自动归并', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_auto_language_recong', $auto_recong, 'wpcc-field-auto-recong' ),
		__( '当访客浏览器为澳门等相近地区编码时，自动匹配站点已启用的繁体或简体版本。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-auto-recong'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '记住访客语言选择', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::select_control(
			'wpcc_use_cookie_variant',
			$cookie_var,
			array(
				'0' => __( '关闭', 'wp-chinese-converter' ),
				'2' => __( '记住选择并直接转换当前页', 'wp-chinese-converter' ),
				'1' => __( '记住选择并跳转至对应语言链接', 'wp-chinese-converter' ),
			),
			'wpcc-field-cookie-variant'
		),
		__( '记录访客在切换器中主动选择的简繁版本，下次回访时自动套用。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-cookie-variant'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '站内搜索繁简互通', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::seg_radio_control(
			'wpcc_search_conversion',
			$search_conv,
			array(
				'0' => __( '关闭', 'wp-chinese-converter' ),
				'1' => __( '仅转换页开启', 'wp-chinese-converter' ),
				'2' => __( '全站开启', 'wp-chinese-converter' ),
			)
		),
		__( '将访客输入的简体或繁体检索词自动扩展为双语匹配，避免因用字差异漏搜文章。', 'wp-chinese-converter' )
	);

	$whitelabel    = ! empty( $display['whitelabel'] );
	$wpcy_active   = WPCC_Settings_IO::is_required_plugin_active( 'wp-china-yes' );
	$wpmind_active = WPCC_Settings_IO::is_required_plugin_active( 'wpmind' );
	$wpcy_sync_on  = ! empty( $options['wpcc_wpcy_suite_sync'] );
	$ai_proof_on   = ! empty( $options['wpcc_wpmind_context_proofread'] );

	echo '<div class="wpcc-s2-field' . ( $wpcy_active ? '' : ' is-disabled' ) . '" data-wenpai-requires-plugin="wp-china-yes" data-wenpai-plugin-locked="' . ( $wpcy_active ? '0' : '1' ) . '">';
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '全套白标交付与全站多语种诊断汇总', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_wpcy_suite_sync', $wpcy_sync_on, 'wpcc-field-wpcy-suite-sync', ! $wpcy_active ),
		__( '启用文派叶子后继承全套白标交付策略并将多语种路由与转换健康状态汇总至全站诊断；OpenCC、MediaWiki、多语言路由与 Sitemap 完全免费。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-wpcy-suite-sync'
	);
	Wenpai_Admin_UI::unlock_gate(
		array(
			'requires_plugin' => 'wp-china-yes',
			'feature_title'   => __( '全套白标交付与全站多语种诊断汇总', 'wp-chinese-converter' ),
			'feature_desc'    => __( '启用文派叶子后统一隐藏官方外链并汇总全站多语种路由诊断；核心转换、URL 路由与 Sitemap 完全免费。', 'wp-chinese-converter' ),
			'inline'          => true,
			'whitelabel'      => $whitelabel,
		)
	);
	echo '</div>';

	echo '<div class="wpcc-s2-field' . ( $wpmind_active ? '' : ' is-disabled' ) . '" data-wenpai-requires-plugin="wpmind" data-wenpai-plugin-locked="' . ( $wpmind_active ? '0' : '1' ) . '">';
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( 'AI 语境地区词表校对与歧义词消歧建议', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_wpmind_context_proofread', $ai_proof_on, 'wpcc-field-rules-wpmind-proofread', ! $wpmind_active ),
		__( '启用文派心思（WPMind）后调用 wpmind_chat() 对地区词表与歧义词提供语境校对建议。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-rules-wpmind-proofread'
	);
	Wenpai_Admin_UI::unlock_gate(
		array(
			'requires_plugin' => 'wpmind',
			'feature_title'   => __( 'AI 语境地区词表校对与歧义词消歧建议', 'wp-chinese-converter' ),
			'feature_desc'    => __( '启用文派心思（WPMind）后复用统一多模型路由进行地区词汇语境校对与歧义消歧。', 'wp-chinese-converter' ),
			'inline'          => true,
			'whitelabel'      => $whitelabel,
		)
	);
	echo '</div>';
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

	Wenpai_Admin_UI::card_foot(
		array(
			'start'   => true,
			'meta'    => __( '自动识别与偏好记忆仅对真实浏览器访客生效，不影响搜索引擎抓取。', 'wp-chinese-converter' ),
			'actions' => array(
				array(
					'label'   => __( '保存设置', 'wp-chinese-converter' ),
					'variant' => 'primary',
					'type'    => 'submit',
				),
			),
		)
	);
	Wenpai_Admin_UI::card_close();
	echo '</form>';

	Wenpai_Admin_UI::savebar(
		array(
			'form'         => 'wpcc-form-routing',
			'message'      => __( '有未保存的链接与识别规则更改', 'wp-chinese-converter' ),
			'submit_label' => __( '保存设置', 'wp-chinese-converter' ),
		)
	);
}
