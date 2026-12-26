<?php
/**
 * Tab 1 view: 译词与语种 (converter).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render one language toggle + inline frontend label input row.
 *
 * @param array<string, mixed> $lang Language row spec.
 * @return string
 */
function wpcc_render_lang_row_html( array $lang ): string {
	$code      = (string) $lang['code'];
	$name      = (string) $lang['name'];
	$tip_name  = (string) $lang['tip_name'];
	$tip_val   = (string) $lang['tip_val'];
	$checked   = ! empty( $lang['checked'] );
	$disabled  = ! empty( $lang['disabled'] );
	$note      = isset( $lang['note'] ) ? (string) $lang['note'] : '';
	$note_id   = isset( $lang['note_id'] ) ? (string) $lang['note_id'] : '';
	$switch_id = 'wpcc-lang-' . $code;
	$input_id  = 'wpcc-label-' . $code;

	if ( class_exists( 'Wenpai_Admin_Settings', false ) && method_exists( 'Wenpai_Admin_Settings', 'switch_html' ) ) {
		$sw = Wenpai_Admin_Settings::switch_html(
			array(
				'id'      => $switch_id,
				'name'    => 'wpcc_options[wpcc_used_langs][]',
				'value'   => $code,
				'checked' => $checked && ! $disabled,
				'on'      => '',
				'off'     => '',
			)
		);
	} else {
		$sw = '<input type="checkbox" id="' . esc_attr( $switch_id ) . '" name="wpcc_options[wpcc_used_langs][]" value="' . esc_attr( $code ) . '"' . ( $checked && ! $disabled ? ' checked' : '' ) . '>';
	}
	$extra_attr = ' data-wpcc-lang-toggle="' . esc_attr( $code ) . '"' . ( $disabled ? ' disabled' : '' );
	$sw         = str_replace( '<input type="checkbox"', '<input type="checkbox"' . $extra_attr, $sw );

	$row_cls = 'wpcc-lang-row' . ( $disabled ? ' is-disabled' : '' );
	$h       = '<div class="' . esc_attr( $row_cls ) . '" data-wpcc-lang-item="' . esc_attr( $code ) . '">';
	$h      .= '<div class="wpcc-lang-row__lead">' . $sw;
	$h      .= '<div class="wpcc-lang-row__meta">';
	$h      .= '<label class="wpcc-lang-row__name" for="' . esc_attr( $switch_id ) . '">' . esc_html( $name ) . '</label>';
	$h      .= '<span class="wpcc-lang-row__code">' . esc_html( $code ) . '</span>';
	if ( '' !== $note ) {
		$h .= '<span class="wpcc-lang-row__note"' . ( '' !== $note_id ? ' id="' . esc_attr( $note_id ) . '"' : '' ) . '>' . esc_html( $note ) . '</span>';
	}
	$h .= '</div></div>';
	$h .= '<div class="wpcc-lang-row__label">';
	$h .= '<label class="wpcc-lang-row__label-hint" for="' . esc_attr( $input_id ) . '">' . esc_html__( '前台名称', 'wp-chinese-converter' ) . '</label>';
	$h .= '<input class="wpcc-app-short-input" type="text" id="' . esc_attr( $input_id ) . '" name="wpcc_options[' . esc_attr( $tip_name ) . ']" value="' . esc_attr( $tip_val ) . '" data-wpcc-lang-label="' . esc_attr( $code ) . '">';
	$h .= '</div></div>';
	return $h;
}

/**
 * Render Tab 1: 译词与语种.
 *
 * @param array<string, mixed> $ctx View context.
 * @return void
 */
function wpcc_render_view_converter( array $ctx ): void {
	$options        = $ctx['options'];
	$engine         = isset( $options['wpcc_engine'] ) && 'opencc' === $options['wpcc_engine'] ? 'opencc' : 'mediawiki';
	$opencc_ready   = class_exists( 'Overtrue\\PHPOpenCC\\OpenCC' );
	$used_langs     = isset( $options['wpcc_used_langs'] ) && is_array( $options['wpcc_used_langs'] ) ? $options['wpcc_used_langs'] : array( 'zh-cn', 'zh-tw' );
	$show_more      = ! empty( $options['wpcc_show_more_langs'] );
	$translate_type = isset( $options['wpcc_translate_type'] ) ? (int) $options['wpcc_translate_type'] : (int) ( $options['wpcc_flag_option'] ?? 0 );
	$translate_str  = 1 === $translate_type ? '1' : '0';
	$nctip          = isset( $options['nctip'] ) ? (string) $options['nctip'] : '';

	Wenpai_Admin_Shell::page_head(
		__( '译词与语种', 'wp-chinese-converter' ),
		__( '即时试译地区词，配置引擎、语种与切换器。', 'wp-chinese-converter' )
	);

	echo '<div class="wenpai-stack">';
	WPCC_Admin_Renderer::render_notice( $ctx );

	// Card 1: 地区词实时试译台 (1120px full-width, wired to POST /wp-json/wpcc/v1/convert).
	$engine_pill = Wenpai_Admin_UI::pill_html(
		array(
			'text'  => 'opencc' === $engine ? __( 'OpenCC 词汇级', 'wp-chinese-converter' ) : __( 'MediaWiki 字符级', 'wp-chinese-converter' ),
			'state' => ( 'opencc' === $engine && ! $opencc_ready ) ? 'warn' : 'ok',
			'attrs' => array( 'id' => 'wpcc-bench-engine-pill' ),
		)
	);
	Wenpai_Admin_UI::card_open(
		array(
			'title'             => __( '地区词实时试译', 'wp-chinese-converter' ),
			'icon'              => 'sparkle',
			'tile'              => false,
			'tip'               => __( '输入任意中文句子或点选例句，直接调用当前站点的真实转换引擎对比各语种输出；与下方转换引擎及启用语种实时联动。', 'wp-chinese-converter' ),
			'head_actions_html' => $engine_pill,
		)
	);
	?>
	<div class="wpcc-bench" id="wpcc-workbench">
		<div class="wpcc-bench__bar">
			<div class="wpcc-chips" role="group" aria-label="<?php esc_attr_e( '试译示例句子', 'wp-chinese-converter' ); ?>">
				<span class="wpcc-chips__label"><?php esc_html_e( '示例句子', 'wp-chinese-converter' ); ?></span>
				<button type="button" class="wpcc-chips__btn is-active" data-wpcc-sample="software"><?php esc_html_e( '信息技术用语', 'wp-chinese-converter' ); ?></button>
				<button type="button" class="wpcc-chips__btn" data-wpcc-sample="hardware"><?php esc_html_e( '硬件与网络用语', 'wp-chinese-converter' ); ?></button>
				<button type="button" class="wpcc-chips__btn" data-wpcc-sample="protected"><?php esc_html_e( '含局部保护片段', 'wp-chinese-converter' ); ?></button>
			</div>
			<div class="wpcc-bench__legend" aria-hidden="true">
				<span class="wpcc-bench__legend-item"><i class="wpcc-bench__swatch wpcc-bench__swatch--phrase"></i><?php esc_html_e( '地区词替换', 'wp-chinese-converter' ); ?></span>
				<span class="wpcc-bench__legend-item"><i class="wpcc-bench__swatch wpcc-bench__swatch--nc"></i><?php esc_html_e( '原样保留', 'wp-chinese-converter' ); ?></span>
			</div>
		</div>
		<textarea class="wpcc-bench__input" id="wpcc-bench-input" aria-label="<?php esc_attr_e( '试译输入文本', 'wp-chinese-converter' ); ?>"><?php echo esc_textarea( '这套开源软件支持高并发服务器部署，默认开启缓存与数据库优化，自动同步配置文件。' ); ?></textarea>
		<p class="wpcc-bench__status" id="wpcc-bench-status" role="status" aria-live="polite" hidden></p>
		<div class="wpcc-bench__grid" id="wpcc-bench-grid"></div>
	</div>
	<?php
	Wenpai_Admin_UI::card_close();

	// Card 2: 转换引擎与目标语种.
	$form_action = WPCC_Suite_Integration::settings_url( array( 'tab' => 'converter' ) );
	echo '<form id="wpcc-form-converter" method="post" action="' . esc_url( $form_action ) . '">';
	if ( function_exists( 'wp_nonce_field' ) ) {
		wp_nonce_field( 'wpcc_save_settings', 'wpcc_settings_nonce' );
	}
	echo '<input type="hidden" name="wpcco_submitted" value="1">';
	echo '<input type="hidden" name="wpcc_form_section" value="converter">';

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '转换引擎与目标语种', 'wp-chinese-converter' ),
			'icon'  => 'equalizer',
			'tile'  => false,
			'tip'   => __( '设定前台实时转换所使用的词库引擎、对外开放的中文变体以及语言切换器的展示方式。', 'wp-chinese-converter' ),
		)
	);

	$engine_tip = $opencc_ready
		? __( 'OpenCC 支持两岸三地习惯用词替换与日式汉字（当前主机词库已就绪）；MediaWiki 按字符映射表转换，零外部扩展依赖。', 'wp-chinese-converter' )
		: __( 'OpenCC 支持两岸三地习惯用词替换与日式汉字（当前环境未检测到 OpenCC 词库，将自动回退 MediaWiki 字符级转换）。', 'wp-chinese-converter' );

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside WPCC_Admin_Renderer helpers.
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '转换引擎', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::seg_radio_control(
			'wpcc_engine',
			$engine,
			array(
				'opencc'    => __( 'OpenCC 词汇级', 'wp-chinese-converter' ),
				'mediawiki' => __( 'MediaWiki 字符级', 'wp-chinese-converter' ),
			)
		),
		$engine_tip
	);

	$core_langs = array(
		array( 'code' => 'zh-cn', 'name' => '简体中文', 'tip_name' => 'cntip', 'tip_val' => (string) ( $options['cntip'] ?? '简体' ), 'checked' => in_array( 'zh-cn', $used_langs, true ) ),
		array( 'code' => 'zh-tw', 'name' => '台灣正體', 'tip_name' => 'twtip', 'tip_val' => (string) ( $options['twtip'] ?? '繁体' ), 'checked' => in_array( 'zh-tw', $used_langs, true ) ),
		array( 'code' => 'zh-hk', 'name' => '港澳繁體', 'tip_name' => 'hktip', 'tip_val' => (string) ( $options['hktip'] ?? '港澳' ), 'checked' => in_array( 'zh-hk', $used_langs, true ) ),
	);
	$core_html  = '<div class="wpcc-lang-box">';
	foreach ( $core_langs as $lang ) {
		$core_html .= wpcc_render_lang_row_html( $lang );
	}
	$core_html .= '</div>';

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '常用中文变体', 'wp-chinese-converter' ),
		$core_html,
		__( '勾选需要在前台开放切换的语种，并可自定义每项在语言切换器中显示的名称。', 'wp-chinese-converter' )
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '启用国际与异体变体', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_show_more_langs', $show_more, 'wpcc-show-more-langs' ),
		__( '开启后可额外启用国际简体、国际繁体、马新简体与日式汉字；关闭时仅保留常用三地变体。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-show-more-langs'
	);

	$jp_disabled = 'opencc' !== $engine;
	$more_langs  = array(
		array( 'code' => 'zh-hans', 'name' => '简体中文（国际）', 'tip_name' => 'hanstip', 'tip_val' => (string) ( $options['hanstip'] ?? '简体' ), 'checked' => in_array( 'zh-hans', $used_langs, true ) ),
		array( 'code' => 'zh-hant', 'name' => '繁體中文（國際）', 'tip_name' => 'hanttip', 'tip_val' => (string) ( $options['hanttip'] ?? '繁体' ), 'checked' => in_array( 'zh-hant', $used_langs, true ) ),
		array( 'code' => 'zh-sg', 'name' => '马新简体', 'tip_name' => 'sgtip', 'tip_val' => (string) ( $options['sgtip'] ?? '马新' ), 'checked' => in_array( 'zh-sg', $used_langs, true ) ),
		array(
			'code'     => 'zh-jp',
			'name'     => '日式汉字',
			'tip_name' => 'jptip',
			'tip_val'  => (string) ( $options['jptip'] ?? '日式' ),
			'checked'  => in_array( 'zh-jp', $used_langs, true ),
			'disabled' => $jp_disabled,
			'note'     => $jp_disabled ? __( '已禁用：需切换为 OpenCC 词汇级引擎后启用', 'wp-chinese-converter' ) : __( '仅 OpenCC 引擎支持', 'wp-chinese-converter' ),
			'note_id'  => 'wpcc-jp-engine-note',
		),
	);
	$more_html   = '<div class="wpcc-lang-box">';
	foreach ( $more_langs as $lang ) {
		$more_html .= wpcc_render_lang_row_html( $lang );
	}
	$more_html .= '</div>';

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '国际与异体变体', 'wp-chinese-converter' ),
		$more_html,
		__( '面向跨区域华语读者或日文新字体转换需求；日式汉字依赖 OpenCC 词汇级引擎。', 'wp-chinese-converter' ),
		'',
		'wpcc-more-langs-row',
		! $show_more
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '前台切换器样式', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::seg_radio_control(
			'wpcc_translate_type',
			$translate_str,
			array(
				'1' => __( '横排链接', 'wp-chinese-converter' ),
				'0' => __( '下拉菜单', 'wp-chinese-converter' ),
			)
		),
		__( '控制短代码、语言切换器区块与经典小工具在前台输出时的呈现形态。', 'wp-chinese-converter' )
	);

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '恢复原文按钮名称', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::text_control( 'nctip', $nctip, __( '不转换', 'wp-chinese-converter' ), 'wpcc-field-nctip' ),
		__( '访客点击该项后回到站点原始语言内容；留空时默认显示「不转换」。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-nctip'
	);

	$switcher_stage  = '<div class="wpcc-switcher-stage">';
	$switcher_stage .= '<div id="wpcc-switcher-preview"></div>';
	$switcher_stage .= Wenpai_Admin_UI::code_inline_html(
		array(
			'code'   => '[wp-chinese-converter]',
			'button' => array(
				'label'      => __( '复制短代码', 'wp-chinese-converter' ),
				'done_label' => __( '已复制', 'wp-chinese-converter' ),
			),
		)
	);
	$switcher_stage .= '</div>';

	echo WPCC_Admin_Renderer::aligned_field_row(
		__( '切换器预览与嵌入', 'wp-chinese-converter' ),
		$switcher_stage,
		__( '支持在区块编辑器插入「语言切换器」「转换状态」区块，在经典小工具区添加「文派译词」小工具，或在模板中粘贴右侧短代码。', 'wp-chinese-converter' )
	);

	$display       = isset( $ctx['display'] ) && is_array( $ctx['display'] ) ? $ctx['display'] : array();
	$whitelabel    = ! empty( $display['whitelabel'] );
	$wpmind_active = WPCC_Settings_IO::is_required_plugin_active( 'wpmind' );
	$ai_proof_on   = ! empty( $options['wpcc_wpmind_context_proofread'] );

	echo '<div class="wpcc-s2-field' . ( $wpmind_active ? '' : ' is-disabled' ) . '" data-wenpai-requires-plugin="wpmind" data-wenpai-plugin-locked="' . ( $wpmind_active ? '0' : '1' ) . '">';
	echo WPCC_Admin_Renderer::aligned_field_row(
		__( 'AI 语境地区词表校对与歧义词消歧建议', 'wp-chinese-converter' ),
		WPCC_Admin_Renderer::switch_control( 'wpcc_wpmind_context_proofread', $ai_proof_on, 'wpcc-field-wpmind-context-proofread', ! $wpmind_active ),
		__( '借助文派心思模型路由，校对地区习惯词与歧义字。', 'wp-chinese-converter' ),
		'',
		'',
		false,
		'wpcc-field-wpmind-context-proofread'
	);
	Wenpai_Admin_UI::unlock_gate(
		array(
			'requires_plugin' => 'wpmind',
			'feature_desc'    => __( '启用文派心思后解锁地区习惯词与歧义字校对。', 'wp-chinese-converter' ),
			'active_desc'     => __( '已联动文派心思，语境校对路由已就绪。', 'wp-chinese-converter' ),
			'manage_label'    => __( '打开设置', 'wp-chinese-converter' ),
			'inline'          => true,
			'whitelabel'      => $whitelabel,
		)
	);
	echo '</div>';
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
			'form'         => 'wpcc-form-converter',
			'message'      => __( '有未保存的语种与引擎更改', 'wp-chinese-converter' ),
			'submit_label' => __( '保存设置', 'wp-chinese-converter' ),
		)
	);

	// Card 3: 按站点场景套用预设 (folded disclosure, 2x2 grid, inline confirmation, wired to WPCC_Presets).
	$presets_data = array(
		array(
			'slug' => 'content_site',
			'name' => __( '内容资讯站', 'wp-chinese-converter' ),
			'desc' => __( '启用 OpenCC 词汇级转换、简繁双语、全站搜索互通与多语言站点地图', 'wp-chinese-converter' ),
		),
		array(
			'slug' => 'corporate',
			'name' => __( '企业官网', 'wp-chinese-converter' ),
			'desc' => __( '启用 MediaWiki 字符级转换、简繁双语与多语言站点地图，保持展示稳定', 'wp-chinese-converter' ),
		),
		array(
			'slug' => 'docs',
			'name' => __( '技术文档站', 'wp-chinese-converter' ),
			'desc' => __( '启用 OpenCC 词汇级转换，自动跳过代码块、键盘指令标签与日语段落', 'wp-chinese-converter' ),
		),
		array(
			'slug' => 'performance',
			'name' => __( '高性能轻量', 'wp-chinese-converter' ),
			'desc' => __( '启用 MediaWiki 字符级转换，关闭搜索扩展与整页输出缓冲，降低资源开销', 'wp-chinese-converter' ),
		),
	);

	$presets_ctl = '<div class="wpcc-preset-grid">';
	foreach ( $presets_data as $p ) {
		$presets_ctl .= '<div class="wpcc-preset-card" data-wpcc-preset="' . esc_attr( $p['slug'] ) . '">';
		$presets_ctl .= '<div class="wpcc-preset-card__top">';
		$presets_ctl .= '<div class="wpcc-preset-card__body">';
		$presets_ctl .= '<span class="wpcc-preset-card__title">' . esc_html( $p['name'] ) . '</span>';
		$presets_ctl .= '<span class="wpcc-preset-card__desc">' . esc_html( $p['desc'] ) . '</span>';
		$presets_ctl .= '</div>';
		$presets_ctl .= Wenpai_Admin_UI::button_html(
			array(
				'label'   => __( '套用预设', 'wp-chinese-converter' ),
				'variant' => 'secondary',
				'size'    => 'sm',
				'attrs'   => array( 'data-wpcc-preset-open' => '1' ),
			)
		);
		$presets_ctl .= '</div>';
		$presets_ctl .= '<div class="wpcc-preset-card__confirm" data-wpcc-preset-confirm hidden>';
		$presets_ctl .= '<span>' . esc_html__( '将覆盖当前转换引擎与对应规则，确定套用？', 'wp-chinese-converter' ) . '</span>';
		$presets_ctl .= '<span class="wpcc-preset-card__actions">';
		$presets_ctl .= Wenpai_Admin_UI::button_html(
			array(
				'label'   => __( '确定套用', 'wp-chinese-converter' ),
				'variant' => 'primary',
				'size'    => 'xs',
				'attrs'   => array( 'data-wpcc-preset-apply' => $p['slug'] ),
			)
		);
		$presets_ctl .= Wenpai_Admin_UI::button_html(
			array(
				'label'   => __( '取消', 'wp-chinese-converter' ),
				'variant' => 'ghost',
				'size'    => 'xs',
				'attrs'   => array( 'data-wpcc-preset-cancel' => '1' ),
			)
		);
		$presets_ctl .= '</span></div></div>';
	}
	$presets_ctl .= '</div>';
	$presets_ctl .= '<p class="wpcc-inline-receipt" id="wpcc-preset-receipt" role="status" aria-live="polite" hidden></p>';

	Wenpai_Admin_UI::disclosure(
		array(
			'title'        => __( '按站点场景套用预设', 'wp-chinese-converter' ),
			'meta'         => __( '内容站 · 企业站 · 技术文档 · 高性能', 'wp-chinese-converter' ),
			'icon'         => 'tools',
			'control_html' => $presets_ctl,
		)
	);

	echo '</div>';
}
