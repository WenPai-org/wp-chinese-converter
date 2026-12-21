<?php
/**
 * Tab 2 subview: 排除与落库 (exclusions).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render Subview 2: 排除与落库.
 *
 * @param array<string, mixed> $options Current wpcc_options.
 * @return void
 */
function wpcc_render_rules_exclusions( array $options ): void {
	$no_conv_tag = isset( $options['wpcc_no_conversion_tag'] ) ? (string) $options['wpcc_no_conversion_tag'] : '';
	$no_conv_ja  = ! empty( $options['wpcc_no_conversion_ja'] );
	$fullpage    = ! empty( $options['wpcc_use_fullpage_conversion'] );
	$qtag        = ! empty( $options['wpcc_no_conversion_qtag'] );
	$post_conv   = ! empty( $options['wpcc_enable_post_conversion'] );
	$post_target = isset( $options['wpcc_post_conversion_target'] ) ? (string) $options['wpcc_post_conversion_target'] : 'zh-cn';
	$active_tags = array_map( 'trim', explode( ',', $no_conv_tag ) );
	$action      = WPCC_Suite_Integration::settings_url( array( 'tab' => 'rules', 'sub' => 'exclusions' ) );

	echo '<form id="wpcc-form-exclusions" class="wenpai-stack" method="post" action="' . esc_url( $action ) . '">';
	if ( function_exists( 'wp_nonce_field' ) ) {
		wp_nonce_field( 'wpcc_save_settings', 'wpcc_settings_nonce' );
	}
	echo '<input type="hidden" name="wpcco_submitted" value="1">';
	echo '<input type="hidden" name="wpcc_form_section" value="exclusions">';

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '内容排除与保护规则', 'wp-chinese-converter' ),
			'icon'  => 'shield-check',
			'tip'   => __( '保护代码片段、技术专有名词与外语节点免受简繁转换影响。', 'wp-chinese-converter' ),
		)
	);

	$tag_ctl  = WPCC_Admin_Renderer::text_control( 'wpcc_no_conversion_tag', $no_conv_tag, 'pre, code, pre.wp-block-code', 'wpcc-field-no-conv-tag' );
	$tag_ctl .= '<div class="wpcc-chips wpcc-chips--below" role="group" aria-label="' . esc_attr__( '常用排除标签点选', 'wp-chinese-converter' ) . '">';
	$tag_ctl .= '<span class="wpcc-chips__label">' . esc_html__( '常用标签', 'wp-chinese-converter' ) . '</span>';
	foreach ( array( 'pre', 'code', 'pre.wp-block-code', 'kbd', 'samp' ) as $chip ) {
		$cls      = 'wpcc-chips__btn' . ( in_array( $chip, $active_tags, true ) ? ' is-active' : '' );
		$tag_ctl .= '<button type="button" class="' . esc_attr( $cls ) . '" data-wpcc-tag-chip="' . esc_attr( $chip ) . '">' . esc_html( $chip ) . '</button>';
	}
	$tag_ctl .= '</div>';

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helpers.
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '跳过转换的网页标签', 'wp-chinese-converter' ),
		$tag_ctl,
		__( '填入以英文逗号分隔的 HTML 标签名或样式选择器，匹配区域内的代码与术语保持原文。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-no-conv-tag'
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '保护日语标记段落', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_no_conversion_ja', $no_conv_ja, 'wpcc-field-no-conv-ja' ),
		__( '自动跳过带有 lang="ja" 属性的网页节点，防止日文汉字被误转为简繁体。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-no-conv-ja'
	);

	$inline_protect = Wenpai_Admin_UI::code_inline_html(
		array(
			'code'   => '[wpcc_nc]保留原文片段[/wpcc_nc]',
			'button' => array(
				'label'      => __( '复制短代码', 'wp-chinese-converter' ),
				'done_label' => __( '已复制', 'wp-chinese-converter' ),
			),
		)
	);
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '正文局部保护方式', 'wp-chinese-converter' ),
		$inline_protect,
		__( '单篇文章内需要保留原文的词句，可在区块编辑器插入「不转换容器」区块（wpcc/no-conversion），或使用右侧短代码包裹。', 'wp-chinese-converter' )
	);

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

	$adv_html  = WPCC_Admin_Renderer::aligned_field_row(
		__( '整页输出缓冲转换', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_use_fullpage_conversion', $fullpage, 'wpcc-field-fullpage' ),
		__( '开启后将转换整页输出内容（覆盖页眉、侧栏等主题模板文字），会小幅增加内存开销。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-fullpage'
	);
	$adv_html .= WPCC_Admin_Renderer::aligned_field_row(
		__( '经典编辑器快捷按钮', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_no_conversion_qtag', $qtag, 'wpcc-field-qtag' ),
		__( '在经典编辑器文本模式工具栏显示「不转换」按钮，便于快速包裹保护短代码。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-qtag'
	);
	$adv_html .= WPCC_Admin_Renderer::aligned_field_row(
		__( '保存文章时直接转换入库', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_enable_post_conversion', $post_conv, 'wpcc-field-post-conv' ),
		'',
		__( '开启后发布或更新文章会直接把标题与正文转换为目标语种写入数据库；转换前自动留存原文历史备份，可在文章编辑页侧边栏预览差异并一键恢复。', 'wp-chinese-converter' ),
		'',
		false,
		'wpcc-field-post-conv'
	);
	$adv_html .= WPCC_Admin_Renderer::aligned_field_row(
		__( '入库目标语种', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::select_control(
			'wpcc_post_conversion_target',
			$post_target,
			array(
				'zh-cn'   => '简体中文 (zh-cn)',
				'zh-tw'   => '台灣正體 (zh-tw)',
				'zh-hk'   => '港澳繁體 (zh-hk)',
				'zh-hans' => '简体中文·国际 (zh-hans)',
				'zh-hant' => '繁體中文·國際 (zh-hant)',
				'zh-sg'   => '马新简体 (zh-sg)',
				'zh-jp'   => '日式汉字 (zh-jp)',
			),
			'wpcc-field-post-target'
		),
		'',
		__( '仅在开启上方入库转换开关后生效。', 'wp-chinese-converter' ),
		'',
		false,
		'wpcc-field-post-target'
	);
	// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

	Wenpai_Admin_UI::disclosure(
		array(
			'title'        => __( '高级转换范围与入库规则', 'wp-chinese-converter' ),
			'meta'         => __( '整页缓冲 · 快捷按钮 · 保存入库', 'wp-chinese-converter' ),
			'icon'         => 'feather',
			'open'         => $fullpage || $qtag || $post_conv,
			'control_html' => $adv_html,
		)
	);

	echo '</form>';

	Wenpai_Admin_UI::savebar(
		array(
			'form'         => 'wpcc-form-exclusions',
			'message'      => __( '有未保存的排除与落库规则更改', 'wp-chinese-converter' ),
			'submit_label' => __( '保存设置', 'wp-chinese-converter' ),
		)
	);
}
