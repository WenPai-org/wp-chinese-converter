<?php
/**
 * Tab 3 view: 维护工具 (subnav: tools / migration).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render Tab 3: 维护工具.
 *
 * @param array<string, mixed> $ctx View context.
 * @return void
 */
function wpcc_render_view_tools( array $ctx ): void {
	$sub = (string) ( $ctx['sub'] ?? 'tools' );

	Wenpai_Admin_Shell::page_head( __( '维护工具', 'wp-chinese-converter' ) );

	echo '<div class="wenpai-stack">';

	Wenpai_Admin_UI::subnav(
		array(
			'current' => $sub,
			'label'   => __( '维护工具分区', 'wp-chinese-converter' ),
			'items'   => array(
				array(
					'id'    => 'tools',
					'label' => __( '缓存与维护', 'wp-chinese-converter' ),
					'url'   => WPCC_Suite_Integration::settings_url( array( 'tab' => 'tools', 'sub' => 'tools' ) ),
				),
				array(
					'id'    => 'migration',
					'label' => __( '备份与重置', 'wp-chinese-converter' ),
					'url'   => WPCC_Suite_Integration::settings_url( array( 'tab' => 'tools', 'sub' => 'migration' ) ),
				),
			),
		)
	);

	WPCC_Admin_Renderer::render_notice( $ctx );

	if ( 'migration' === $sub ) {
		wpcc_render_tools_migration();
	} else {
		wpcc_render_tools_maintenance( $ctx['options'] );
	}

	echo '</div>';
}

/**
 * Subview 1: 缓存与维护 (tools).
 *
 * @param array<string, mixed> $options Current wpcc_options.
 * @return void
 */
function wpcc_render_tools_maintenance( array $options ): void {
	$cache_addon_on = ! isset( $options['wpcc_enable_cache_addon'] ) || ! empty( $options['wpcc_enable_cache_addon'] );
	$cache_plugins  = WPCC_Suite_Integration::detect_cache_plugins();
	$obj_cache      = function_exists( 'wp_using_ext_object_cache' ) && (bool) wp_using_ext_object_cache();
	$action_url     = WPCC_Suite_Integration::settings_url( array( 'tab' => 'tools', 'sub' => 'tools' ) );

	echo '<form id="wpcc-form-tools" method="post" action="' . esc_url( $action_url ) . '">';
	if ( function_exists( 'wp_nonce_field' ) ) {
		wp_nonce_field( 'wpcc_save_settings', 'wpcc_settings_nonce' );
	}
	echo '<input type="hidden" name="wpcco_submitted" value="1">';
	echo '<input type="hidden" name="wpcc_form_section" value="tools">';

	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '缓存兼容与运行环境', 'wp-chinese-converter' ),
			'icon'  => 'server',
			'tip'   => __( '与页面静态缓存及对象缓存协同工作，防止简繁版本串页。', 'wp-chinese-converter' ),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'         => 'refresh',
			'title'        => __( '页面缓存插件联动清理', 'wp-chinese-converter' ),
			'tip'          => __( '语言配置变更时自动通知 WP Super Cache、WP Rocket、LiteSpeed Cache、W3 Total Cache、WP Fastest Cache、Autoptimize 与 Jetpack Boost 清理缓存。', 'wp-chinese-converter' ),
			'control_html' => WPCC_Admin_Renderer::switch_control( 'wpcc_enable_cache_addon', $cache_addon_on, 'wpcc-field-cache-addon' ),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'  => 'cloud',
			'title' => __( '已识别的页面缓存插件', 'wp-chinese-converter' ),
			'tip'   => __( '自动检测当前站点已启用的静态缓存插件并挂载切语清理动作。', 'wp-chinese-converter' ),
			'pill'  => ! empty( $cache_plugins )
				? array(
					'text'  => implode( ' / ', $cache_plugins ) . ' ' . __( '已协同', 'wp-chinese-converter' ),
					'state' => 'ok',
				)
				: array(
					'text'  => __( '未检测到第三方页面缓存插件', 'wp-chinese-converter' ),
					'state' => 'mute',
				),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'  => 'flash',
			'title' => __( '转换片段对象缓存', 'wp-chinese-converter' ),
			'tip'   => __( '优先复用站点 Redis 或 Memcached 持久对象缓存保存高频转换结果，未启用外部对象缓存时自动使用临时缓存。', 'wp-chinese-converter' ),
			'pill'  => $obj_cache
				? array(
					'text'  => __( '外部对象缓存已就绪', 'wp-chinese-converter' ),
					'state' => 'ok',
				)
				: array(
					'text'  => __( '数据库临时缓存模式', 'wp-chinese-converter' ),
					'state' => 'mute',
				),
		)
	);
	Wenpai_Admin_UI::card_foot(
		array(
			'actions' => array(
				array(
					'label'   => __( '保存缓存设置', 'wp-chinese-converter' ),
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
			'form'         => 'wpcc-form-tools',
			'message'      => __( '有未保存的缓存联动更改', 'wp-chinese-converter' ),
			'submit_label' => __( '保存缓存设置', 'wp-chinese-converter' ),
		)
	);

	// Card 2: 站点维护操作 (all 4 real backend maintenance AJAX actions wired).
	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '站点维护操作', 'wp-chinese-converter' ),
			'icon'  => 'tools',
			'class' => 'wenpai-measure-wide',
			'tip'   => __( '修改站点固定链接结构、更新自定义词表或清理长期运行碎片后，可在此执行对应维护操作。', 'wp-chinese-converter' ),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'         => 'link',
			'title'        => __( '刷新多语言重写规则', 'wp-chinese-converter' ),
			'desc'         => __( '当路径前缀页面或多语言站点地图出现 404 时重新生成路由规则。', 'wp-chinese-converter' ),
			'control_html' => Wenpai_Admin_UI::button_html(
				array(
					'label'   => __( '立即刷新', 'wp-chinese-converter' ),
					'variant' => 'secondary',
					'size'    => 'sm',
					'attrs'   => array(
						'data-wpcc-tool-action' => 'wpcc_flush_rewrite_rules',
						'data-wpcc-tool-out'    => 'wpcc-tool-result',
					),
				)
			),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'         => 'refresh',
			'title'        => __( '清除转换结果缓存', 'wp-chinese-converter' ),
			'desc'         => __( '清空已缓存的简繁转换文本片段，使最新词表与排除规则立即生效。', 'wp-chinese-converter' ),
			'control_html' => Wenpai_Admin_UI::button_html(
				array(
					'label'   => __( '清除缓存', 'wp-chinese-converter' ),
					'variant' => 'secondary',
					'size'    => 'sm',
					'attrs'   => array(
						'data-wpcc-tool-action' => 'wpcc_clear_cache',
						'data-wpcc-tool-out'    => 'wpcc-tool-result',
					),
				)
			),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'         => 'sparkle',
			'title'        => __( '预热常用词转换缓存', 'wp-chinese-converter' ),
			'desc'         => __( '预先生成常见界面词汇与短句的转换结果，缩短访客首次访问响应耗时。', 'wp-chinese-converter' ),
			'control_html' => Wenpai_Admin_UI::button_html(
				array(
					'label'   => __( '预热缓存', 'wp-chinese-converter' ),
					'variant' => 'secondary',
					'size'    => 'sm',
					'attrs'   => array(
						'data-wpcc-tool-action' => 'wpcc_preload_conversions',
						'data-wpcc-tool-out'    => 'wpcc-tool-result',
					),
				)
			),
		)
	);
	Wenpai_Admin_UI::row(
		array(
			'icon'         => 'server',
			'title'        => __( '整理配置表存储碎片', 'wp-chinese-converter' ),
			'desc'         => __( '优化选项数据表碎片并刷新缓存（需 WordPress 6.2+，建议低峰期执行）。', 'wp-chinese-converter' ),
			'control_html' => Wenpai_Admin_UI::button_html(
				array(
					'label'   => __( '执行整理', 'wp-chinese-converter' ),
					'variant' => 'secondary',
					'size'    => 'sm',
					'attrs'   => array(
						'data-wpcc-tool-action' => 'wpcc_optimize_database',
						'data-wpcc-tool-out'    => 'wpcc-tool-result',
					),
				)
			),
		)
	);
	echo '<p class="wpcc-inline-receipt" id="wpcc-tool-result" role="status" aria-live="polite" hidden></p>';
	Wenpai_Admin_UI::card_close();
}

/**
 * Subview 2: 备份与重置 (migration).
 *
 * @return void
 */
function wpcc_render_tools_migration(): void {
	$post_url = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : 'admin-post.php';

	// Card 1: Export settings JSON.
	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '导出设置', 'wp-chinese-converter' ),
			'sub'   => __( '将当前全部转换规则与语种配置导出为 JSON 备份文件，便于迁移至其他站点。', 'wp-chinese-converter' ),
			'icon'  => 'download',
			'class' => 'wenpai-tool-card wenpai-tool-card--export',
			'attrs' => array( 'id' => 'wpcc-tools-export' ),
		)
	);
	echo '<form method="post" action="' . esc_url( $post_url ) . '">';
	echo '<input type="hidden" name="action" value="wpcc_export_settings">';
	if ( function_exists( 'wp_create_nonce' ) ) {
		echo '<input type="hidden" name="wpcc_export_nonce" value="' . esc_attr( wp_create_nonce( 'wpcc_export_settings' ) ) . '">';
	}
	Wenpai_Admin_UI::card_foot(
		array(
			'actions' => array(
				array(
					'label'   => __( '导出 JSON 文件', 'wp-chinese-converter' ),
					'type'    => 'submit',
					'variant' => 'secondary',
				),
			),
		)
	);
	echo '</form>';
	Wenpai_Admin_UI::card_close();

	// Card 2: Import settings JSON (with confirmation gate).
	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '导入设置', 'wp-chinese-converter' ),
			'sub'   => __( '上传从本插件导出的 JSON 备份文件并覆盖当前配置，系统会自动校验并过滤非法字段。', 'wp-chinese-converter' ),
			'icon'  => 'cloud',
			'class' => 'wenpai-tool-card wenpai-tool-card--import',
			'attrs' => array( 'id' => 'wpcc-tools-import' ),
		)
	);
	echo '<form method="post" action="' . esc_url( $post_url ) . '" enctype="multipart/form-data">';
	echo '<input type="hidden" name="action" value="wpcc_import_settings">';
	if ( function_exists( 'wp_create_nonce' ) ) {
		echo '<input type="hidden" name="wpcc_import_nonce" value="' . esc_attr( wp_create_nonce( 'wpcc_import_settings' ) ) . '">';
	}
	echo '<div class="field wenpai-field--center"><label class="field-label" for="wpcc-import-file">' . esc_html__( '备份文件', 'wp-chinese-converter' ) . '</label>';
	echo '<div class="field-ctl"><input id="wpcc-import-file" type="file" name="wpcc_settings_file" accept=".json,application/json"></div></div>';
	Wenpai_Admin_UI::gate(
		array(
			'name'    => 'wpcc_import_confirm',
			'label'   => __( '我已确认使用上传的 JSON 备份覆盖当前设置', 'wp-chinese-converter' ),
			'text_id' => 'wpcc-import-gate',
		)
	);
	Wenpai_Admin_UI::card_foot(
		array(
			'actions' => array(
				array(
					'label'      => __( '导入设置', 'wp-chinese-converter' ),
					'type'       => 'submit',
					'variant'    => 'primary',
					'need_apply' => true,
					'attrs'      => array( 'aria-describedby' => 'wpcc-import-gate' ),
				),
			),
		)
	);
	echo '</form>';
	Wenpai_Admin_UI::card_close();

	// Card 3: Reset to defaults (with confirmation gate).
	Wenpai_Admin_UI::card_open(
		array(
			'title' => __( '恢复默认设置', 'wp-chinese-converter' ),
			'sub'   => __( '将所有语种、链接与排除选项恢复为初始默认值，文章正文与历史备份不受影响。', 'wp-chinese-converter' ),
			'icon'  => 'info',
			'state' => 'bad',
			'class' => 'wenpai-tool-card wenpai-tool-card--reset',
		)
	);
	echo '<form method="post" action="' . esc_url( $post_url ) . '">';
	echo '<input type="hidden" name="action" value="wpcc_reset_defaults">';
	echo '<input type="hidden" name="wpcc_reset_defaults" value="1">';
	if ( function_exists( 'wp_create_nonce' ) ) {
		echo '<input type="hidden" name="wpcc_reset_nonce" value="' . esc_attr( wp_create_nonce( 'wpcc_reset_defaults' ) ) . '">';
	}
	Wenpai_Admin_UI::gate(
		array(
			'name'    => 'wpcc_reset_confirm',
			'label'   => __( '我已确认将全部转换选项恢复为默认值', 'wp-chinese-converter' ),
			'text_id' => 'wpcc-reset-gate',
			'note'    => __( '建议先在上方导出 JSON 备份，以便随时还原。', 'wp-chinese-converter' ),
		)
	);
	Wenpai_Admin_UI::card_foot(
		array(
			'actions' => array(
				array(
					'label'      => __( '恢复默认设置', 'wp-chinese-converter' ),
					'type'       => 'submit',
					'variant'    => 'danger',
					'need_apply' => true,
					'attrs'      => array( 'aria-describedby' => 'wpcc-reset-gate' ),
				),
			),
		)
	);
	echo '</form>';
	Wenpai_Admin_UI::card_close();

	// Folded Danger Zone: Uninstall cleanup gate (NO modal).
	$uninstall_nonce = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( 'wpcc_uninstall' ) : '';
	$danger_html     = '<form method="post" action="' . esc_url( $post_url ) . '">'
		. '<input type="hidden" name="action" value="wpcc_uninstall_cleanup">'
		. '<input type="hidden" name="wpcc_uninstall_nonce" value="' . esc_attr( $uninstall_nonce ) . '">'
		. Wenpai_Admin_UI::gate_html(
			array(
				'name'    => 'wpcco_uninstall_confirm',
				'label'   => __( '我已确认清空本插件配置并准备停用', 'wp-chinese-converter' ),
				'text_id' => 'wpcc-uninstall-gate',
				'note'    => __( '删除本插件保存的全部转换设置并清空多语言路由规则，文章正文与转换前历史备份不受影响。', 'wp-chinese-converter' ),
			)
		)
		. '<div class="wpcc-danger-submit">'
		. Wenpai_Admin_UI::button_html(
			array(
				'label'      => __( '清空配置并重置路由规则', 'wp-chinese-converter' ),
				'type'       => 'submit',
				'variant'    => 'danger',
				'need_apply' => true,
				'attrs'      => array( 'aria-describedby' => 'wpcc-uninstall-gate' ),
			)
		)
		. '</div></form>';

	Wenpai_Admin_UI::disclosure(
		array(
			'title'        => __( '停用前清空插件配置', 'wp-chinese-converter' ),
			'meta'         => __( '高风险操作 · 行内确认', 'wp-chinese-converter' ),
			'icon'         => 'warn',
			'state'        => 'bad',
			'control_html' => $danger_html,
		)
	);

	// Folded Developer Reference: wpcc/v1 REST endpoints + extra_zhconversion.php.
	$rest_table = '<div class="wenpai-table-wrap wpcc-nowrap-table">'
		. Wenpai_Admin_UI::table_html(
			array(
				'columns' => array(
					__( '请求路径', 'wp-chinese-converter' ),
					__( '功能说明', 'wp-chinese-converter' ),
					__( '权限', 'wp-chinese-converter' ),
				),
				'rows'    => array(
					array( 'POST /wp-json/wpcc/v1/convert', __( '转换单条中文文本（单次上限 100 KB）', 'wp-chinese-converter' ), __( '管理员 / 应用密码', 'wp-chinese-converter' ) ),
					array( 'POST /wp-json/wpcc/v1/batch-convert', __( '批量转换多条文本（单次最多 100 条 / 500 KB）', 'wp-chinese-converter' ), __( '管理员 / 应用密码', 'wp-chinese-converter' ) ),
					array( 'GET /wp-json/wpcc/v1/engines', __( '查询当前站点可用的转换引擎清单', 'wp-chinese-converter' ), __( '管理员 / 应用密码', 'wp-chinese-converter' ) ),
					array( 'GET /wp-json/wpcc/v1/languages', __( '查询支持的 7 种中文变体清单', 'wp-chinese-converter' ), __( '管理员 / 应用密码', 'wp-chinese-converter' ) ),
					array( 'GET /wp-json/wpcc/v1/status', __( '获取当前生效引擎、已启用语种与版本状态', 'wp-chinese-converter' ), __( '管理员 / 应用密码', 'wp-chinese-converter' ) ),
				),
			)
		)
		. '</div>';

	$dict_code = '<div class="wpcc-code-preview">'
		. Wenpai_Admin_UI::code_block_html(
			array(
				'lang' => 'php',
				'copy' => true,
				'code' => "<?php\n// 文件位置：wp-content/extra_zhconversion.php（仅 MediaWiki 字符级引擎加载）\n\$zh2TW['开源社区'] = '開源社群';\n\$zh2HK['服务器']   = '伺服器';",
			)
		)
		. '</div>';

	Wenpai_Admin_UI::disclosure(
		array(
			'title'        => __( '开放接口与自定义词表参考', 'wp-chinese-converter' ),
			'meta'         => __( '5 个 REST 接口 · 词表扩展', 'wp-chinese-converter' ),
			'icon'         => 'info',
			'body_html'    => $rest_table,
			'control_html' => $dict_code,
		)
	);
}
