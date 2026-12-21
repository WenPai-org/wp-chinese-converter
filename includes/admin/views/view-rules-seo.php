<?php
/**
 * Tab 2 subview: 收录与地图 (seo).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render Subview 3: 收录与地图.
 *
 * @param array<string, mixed> $options Current wpcc_options.
 * @return void
 */
function wpcc_render_rules_seo( array $options ): void {
	$hreflang_on   = ! isset( $options['wpcc_enable_hreflang_tags'] ) || ! empty( $options['wpcc_enable_hreflang_tags'] );
	$x_default_on  = ! isset( $options['wpcc_enable_hreflang_x_default'] ) || ! empty( $options['wpcc_enable_hreflang_x_default'] );
	$x_default     = isset( $options['wpcc_hreflang_x_default'] ) ? (string) $options['wpcc_hreflang_x_default'] : 'zh-cn';
	$meta_conv     = ! isset( $options['wpcc_enable_meta_conversion'] ) || ! empty( $options['wpcc_enable_meta_conversion'] );
	$schema_conv   = ! isset( $options['wpcc_enable_schema_conversion'] ) || ! empty( $options['wpcc_enable_schema_conversion'] );
	$use_sitemap   = ! empty( $options['wpcco_use_sitemap'] );
	$sitemap_types = isset( $options['wpcco_sitemap_post_type'] ) ? (string) $options['wpcco_sitemap_post_type'] : 'post,page';
	$used_langs    = isset( $options['wpcc_used_langs'] ) && is_array( $options['wpcc_used_langs'] ) && ! empty( $options['wpcc_used_langs'] )
		? $options['wpcc_used_langs']
		: array( 'zh-cn', 'zh-tw' );
	$site_base     = rtrim( function_exists( 'home_url' ) ? (string) home_url( '/' ) : 'https://blog.wenpai.org', '/' );

	$lang_names = array(
		'zh-cn'   => array( '简体中文', 'zh-CN' ),
		'zh-tw'   => array( '台灣正體', 'zh-TW' ),
		'zh-hk'   => array( '港澳繁體', 'zh-HK' ),
		'zh-hans' => array( '简体中文（国际）', 'zh-Hans' ),
		'zh-hant' => array( '繁體中文（國際）', 'zh-Hant' ),
		'zh-sg'   => array( '马新简体', 'zh-SG' ),
		'zh-jp'   => array( '日式汉字', 'zh-JP' ),
	);

	$seo_plugins = WPCC_Suite_Integration::detect_seo_plugins();
	$seo_pill    = ! empty( $seo_plugins )
		? Wenpai_Admin_UI::pill_html(
			array(
				'text'  => implode( ' / ', $seo_plugins ) . ' ' . __( '已联动', 'wp-chinese-converter' ),
				'state' => 'ok',
			)
		)
		: Wenpai_Admin_UI::pill_html(
			array(
				'text'  => __( '未检测到第三方收录插件（使用 WordPress 原生输出）', 'wp-chinese-converter' ),
				'state' => 'mute',
			)
		);

	$x_choices = array();
	foreach ( $used_langs as $code ) {
		$x_choices[ $code ] = isset( $lang_names[ $code ] ) ? $lang_names[ $code ][0] . ' (' . $code . ')' : $code;
	}
	if ( ! isset( $x_choices[ $x_default ] ) ) {
		$x_default = (string) key( $x_choices );
	}

	$hreflang_lines = array();
	if ( $hreflang_on ) {
		foreach ( $used_langs as $code ) {
			$bcp              = $lang_names[ $code ][1] ?? $code;
			$hreflang_lines[] = '<link rel="alternate" hreflang="' . $bcp . '" href="' . $site_base . '/' . $code . '/hello-world/" />';
		}
		if ( $x_default_on ) {
			$hreflang_lines[] = '<link rel="alternate" hreflang="x-default" href="' . $site_base . '/' . $x_default . '/hello-world/" />';
		}
	} else {
		$hreflang_lines[] = '<!-- ' . __( '已关闭多语言关联标记输出', 'wp-chinese-converter' ) . ' -->';
	}

	$action = WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'seo' ) );
	echo '<form id="wpcc-form-seo" class="wenpai-stack" method="post" action="' . esc_url( $action ) . '">';
	if ( function_exists( 'wp_nonce_field' ) ) {
		wp_nonce_field( 'wpcc_save_settings', 'wpcc_settings_nonce' );
	}
	echo '<input type="hidden" name="wpcco_submitted" value="1">';
	echo '<input type="hidden" name="wpcc_form_section" value="seo">';

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '多语言收录标记与元数据', 'wp-chinese-converter' ),
			'icon'  => 'search',
			'tip'   => __( '向搜索引擎声明各中文变体页面的对应关系，并同步转换网页标题、社交摘要与结构化数据。', 'wp-chinese-converter' ),
		)
	);

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helpers.
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '输出多语言关联标记', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_enable_hreflang_tags', $hreflang_on, 'wpcc-field-hreflang' ),
		__( '当站点启用至少 2 种中文变体时，在页面头部自动输出 hreflang 标记，帮助搜索引擎识别简繁对应关系。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-hreflang'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '包含默认回退标记', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_enable_hreflang_x_default', $x_default_on, 'wpcc-field-xdefault-on' ),
		__( '向未命中具体中文地区的搜索引擎与访客声明 x-default 默认语言页面。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-xdefault-on'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '默认回退指向语种', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::select_control( 'wpcc_hreflang_x_default', $x_default, $x_choices, 'wpcc-field-xdefault' ),
		__( '选择作为 x-default 回退地址的目标中文变体。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-xdefault'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '同步转换网页标题与摘要', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_enable_meta_conversion', $meta_conv, 'wpcc-field-meta-conv' ),
		__( '对主流收录插件输出的页面标题、描述与社交分享卡片文字同步执行简繁转换。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-meta-conv'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '同步转换结构化数据', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_enable_schema_conversion', $schema_conv, 'wpcc-field-schema-conv' ),
		__( '递归转换页面头部 JSON-LD 结构化数据中的中文文本字段。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-schema-conv'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '收录插件自动协同', 'wp-chinese-converter' ),
		$seo_pill,
		__( '自动识别站点已启用的 Yoast SEO、RankMath 与 All in One SEO，无需额外配置。', 'wp-chinese-converter' )
	);

	$code_preview = '<div class="wpcc-pre-wrap" id="wpcc-hreflang-code-wrap" data-site-base="' . esc_attr( $site_base ) . '" data-enabled-langs="' . esc_attr( implode( ',', $used_langs ) ) . '">'
		. Wenpai_Admin_UI::code_block_html(
			array(
				'lang' => 'html',
				'copy' => true,
				'code' => implode( "\n", $hreflang_lines ),
			)
		)
		. '</div>';

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '头部标记输出预览', 'wp-chinese-converter' ),
		$code_preview,
		__( '随上方开关与默认回退语种实时更新，方便核对注入页面头部的标记内容。', 'wp-chinese-converter' )
	);
	Wenpai_Admin_UI::card_close();

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '多语言 XML 站点地图', 'wp-chinese-converter' ),
			'icon'  => 'cloud',
			'tip'   => __( '为每个已启用中文变体生成独立的 XML 站点地图索引，可直接提交至各搜索引擎站长平台。', 'wp-chinese-converter' ),
		)
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '生成多语言 XML 站点地图', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcco_use_sitemap', $use_sitemap, 'wpcc-field-sitemap' ),
		__( '为每种已启用中文变体独立输出 XML 索引与分页地图，方便向各搜索引擎分语言提交。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-sitemap'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '纳入地图的内容类型', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::text_control( 'wpcco_sitemap_post_type', $sitemap_types, 'post,page', 'wpcc-field-sitemap-types' ),
		__( '填入以英文逗号分隔的公开内容类型别名，例如 post,page,product。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-sitemap-types'
	);

	$urls_html = '<div class="wpcc-url-list">';
	foreach ( $used_langs as $code ) {
		$name       = $lang_names[ $code ][0] ?? $code;
		$sm_url     = $site_base . '/' . $code . '/wp-sitemap.xml';
		$urls_html .= '<div class="wpcc-url-item">';
		$urls_html .= '<span class="wpcc-url-item__name">' . esc_html( $name ) . '</span>';
		$urls_html .= Wenpai_Admin_UI::code_inline_html(
			array(
				'code'   => $sm_url,
				'button' => array(
					'label'      => __( '复制', 'wp-chinese-converter' ),
					'done_label' => __( '已复制', 'wp-chinese-converter' ),
				),
			)
		);
		$urls_html .= '</div>';
	}
	$urls_html .= '</div>';

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '分语种地图地址', 'wp-chinese-converter' ),
		$urls_html,
		__( '按当前已启用语种自动生成的站点地图入口地址。', 'wp-chinese-converter' )
	);
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

	Wenpai_Admin_UI::card_foot(
		array(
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
			'form'         => 'wpcc-form-seo',
			'message'      => __( '有未保存的收录与站点地图更改', 'wp-chinese-converter' ),
			'submit_label' => __( '保存设置', 'wp-chinese-converter' ),
		)
	);
}
