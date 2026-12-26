<?php
/**
 * Help tab view: 帮助 (Wenpai_Admin_UI::help_page + affiliated_plugins wp-china-yes only).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Help tab.
 *
 * @param array<string, mixed> $ctx View context.
 * @return void
 */
function wpcc_render_view_help( array $ctx ): void {
	$display = $ctx['display'];
	$snap    = WPCC_Suite_Integration::collect_diagnostics_snapshot();

	$lang_names = array(
		'zh-cn'   => '简体中文',
		'zh-tw'   => '台灣正體',
		'zh-hk'   => '港澳繁體',
		'zh-hans' => '简体中文（国际）',
		'zh-hant' => '繁體中文（國際）',
		'zh-sg'   => '马新简体',
		'zh-jp'   => '日式汉字',
	);
	$variant_labels = array();
	foreach ( $snap['enabled_variants'] as $code ) {
		$variant_labels[] = $lang_names[ $code ] ?? $code;
	}
	$variants_text = ! empty( $variant_labels )
		? implode( ' · ', $variant_labels )
		: __( '未启用', 'wp-chinese-converter' );

	$quick_links = array(
		array(
			'icon'  => 'sparkle',
			'title' => __( '实时试译台', 'wp-chinese-converter' ),
			'desc'  => __( '对比双引擎与地区习惯用词差异', 'wp-chinese-converter' ),
			'href'  => WPCC_Suite_Integration::settings_url( array( 'tab' => 'converter' ) ),
		),
	);

	if ( ! $display['hide_links'] && '' !== $display['docs_url'] ) {
		$quick_links[] = array(
			'icon'     => 'external',
			'title'    => __( '使用文档', 'wp-chinese-converter' ),
			'desc'     => __( '查阅配置指南、重写规则与词表手册', 'wp-chinese-converter' ),
			'href'     => $display['docs_url'],
			'target'   => '_blank',
			'official' => true,
		);
	}

	if ( ! $display['hide_links'] && '' !== $display['feedback_url'] ) {
		$quick_links[] = array(
			'icon'     => 'feedback',
			'title'    => __( '问题反馈', 'wp-chinese-converter' ),
			'desc'     => __( '提交词表修订、主题兼容或功能建议', 'wp-chinese-converter' ),
			'href'     => $display['feedback_url'],
			'target'   => '_blank',
			'official' => true,
		);
	}

	$meta_parts = array();
	if ( '' !== $snap['wp_version'] ) {
		$meta_parts[] = 'WP ' . $snap['wp_version'];
	}
	$meta_parts[] = 'PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
	$meta_parts[] = 'WPCC ' . $snap['version'];
	$meta_parts[] = 'opencc' === $snap['engine'] ? 'OpenCC' : 'MediaWiki';

	$copy_lines = array(
		$display['plugin_name'] . ' ' . $snap['version'],
		'WordPress: ' . ( '' !== $snap['wp_version'] ? $snap['wp_version'] : 'unknown' ),
		'PHP: ' . $snap['php_version'],
		'Engine: ' . $snap['engine'] . ( $snap['opencc_available'] ? ' (opencc ready)' : ' (mediawiki fallback)' ),
		'Languages: ' . implode( ', ', $snap['enabled_variants'] ),
		'Permalink: ' . $snap['permalink_mode'],
		'Cache Addon: ' . ( $snap['cache_addon'] ? 'on' : 'off' ),
		'Object Cache: ' . ( $snap['object_cache'] ? 'external' : 'default' ),
	);

	Wenpai_Admin_Shell::page_head( __( '帮助', 'wp-chinese-converter' ) );

	echo '<div class="wenpai-stack">';

	Wenpai_Admin_UI::help_page(
		array(
			'slug'             => WPCC_Suite_Integration::SLUG,
			'whitelabel'       => $display['whitelabel'],
			'quick_links'      => $quick_links,
			'telemetry_opt_in' => class_exists( 'WPCC_Telemetry', false ) ? WPCC_Telemetry::help_page_config( $display ) : array(),
			'groups'      => array(
				array(
					'title' => __( '常见问题', 'wp-chinese-converter' ),
					'desc'  => __( '多语言地址 404、双引擎选型、代码保护、缓存配合与文章原文恢复', 'wp-chinese-converter' ),
					'icon'  => 'help',
					'open'  => true,
					'steps' => array(
						array(
							'title' => __( '开启路径前缀或后缀后，访问繁简页面出现 404 怎么办？', 'wp-chinese-converter' ),
							'body'  => __( '请确认 WordPress「设置 · 固定链接」未设为朴素模式，随后在「维护工具 · 缓存与维护」中点击「刷新多语言重写规则」即可恢复。', 'wp-chinese-converter' ),
						),
						array(
							'title' => __( 'OpenCC 词汇级引擎与 MediaWiki 字符级引擎该如何选择？', 'wp-chinese-converter' ),
							'body'  => __( '面向两岸三地读者的资讯站与文档站推荐在「译词与语种」选用 OpenCC 词汇级引擎（可识别软件与軟體等地区习惯词并支持日式汉字）；需通过 wp-content/extra_zhconversion.php 挂载自定义替换表时可选 MediaWiki 字符级引擎。', 'wp-chinese-converter' ),
						),
						array(
							'title' => __( '如何防止代码块、专有品牌词或日文段落被转换？', 'wp-chinese-converter' ),
							'body'  => __( '在「转换规则 · 排除与落库」中添加需跳过的网页标签（如 pre, code）并开启「保护日语标记段落」；单篇正文局部可使用 [wpcc_nc]...[/wpcc_nc] 短代码或区块编辑器「不转换容器」区块。', 'wp-chinese-converter' ),
						),
						array(
							'title' => __( '启用静态页面缓存插件时应如何配合？', 'wp-chinese-converter' ),
							'body'  => __( '建议在「转换规则 · 链接与识别」选用路径前缀或路径后缀，使各语言版本拥有独立地址与缓存副本，并在「维护工具 · 缓存与维护」保持「页面缓存插件联动清理」开启。', 'wp-chinese-converter' ),
						),
						array(
							'title' => __( '开启「保存文章时直接转换入库」后能否恢复原文？', 'wp-chinese-converter' ),
							'body'  => __( '可以。插件在写入转换结果前会自动保存原始标题与正文备份，随时可在文章编辑页恢复转换前的原文。', 'wp-chinese-converter' ),
						),
					),
				),
			),
			'diagnostics' => array(
				'title'     => __( '环境与支持信息', 'wp-chinese-converter' ),
				'desc'      => __( '独立运行时可复制以下脱敏环境摘要用于排障；安装文派叶子后自动由中枢统一汇总。', 'wp-chinese-converter' ),
				'meta'      => implode( ' · ', $meta_parts ),
				'icon'      => 'info',
				'items'     => array(
					array(
						'label' => __( '插件版本', 'wp-chinese-converter' ),
						'value' => $display['plugin_name'] . ' ' . $snap['version'],
					),
					array(
						'label' => __( '转换引擎', 'wp-chinese-converter' ),
						'value' => $snap['engine_label'],
						'tone'  => ( 'opencc' === $snap['engine'] && ! $snap['opencc_available'] ) ? 'warn' : 'ok',
					),
					array(
						'label' => __( '启用语种', 'wp-chinese-converter' ),
						'value' => $variants_text,
					),
					array(
						'label' => __( '链接格式', 'wp-chinese-converter' ),
						'value' => $snap['permalink_label'],
					),
				),
				'copy_text' => implode( "\n", $copy_lines ),
			),
		)
	);

	Wenpai_Admin_UI::affiliated_plugins(
		array(
			'current_slug'    => WPCC_Suite_Integration::SLUG,
			'title'           => __( '文派生态联动插件', 'wp-chinese-converter' ),
			'only'            => array( 'wp-china-yes', 'wpmind', 'wpsss', 'wpbridge' ),
			'show_all_drawer' => false,
			'show_partners'   => false,
			'whitelabel'      => $display['whitelabel'],
			'synergies'       => array(
				'wp-china-yes' => __( '提供官方更新加速、品牌白标与全站诊断汇总', 'wp-chinese-converter' ),
				'wpmind'       => __( '提供 AI 语境地区词表校对与歧义词消歧建议', 'wp-chinese-converter' ),
				'wpsss'        => __( '将多地区站点媒体静态资源分发至对象存储与 CDN', 'wp-chinese-converter' ),
				'wpbridge'     => __( '提供文派生态插件与商业包的多源自动更新通道', 'wp-chinese-converter' ),
			),
		)
	);

	echo '</div>';
}
