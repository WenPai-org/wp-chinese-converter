<?php
/**
 * Multisite M1 UI helpers & .wenpai-app Network Admin governance view for WPCC (MULTISITE-STD-2026-20).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class WPCC_Multisite_UI {

	public const SAVE_ACTION  = 'wpcc_save_m1_network';
	public const NONCE_ACTION = 'wpcc_m1_network_nonce';

	/**
	 * Resolve field provenance on subsite admin views.
	 *
	 * @param string $key Field key in `wpcc_options`.
	 * @return string 'constant'|'network_locked'|'site_override'|'network_default'
	 */
	public static function field_provenance( string $key ): string {
		$consts = WPCC_Multisite_Store::constant_map();
		if ( isset( $consts[ $key ] ) && defined( $consts[ $key ] ) ) {
			return 'constant';
		}
		if ( WPCC_Multisite_Store::is_key_locked( $key ) ) {
			return 'network_locked';
		}
		$site_raw = function_exists( 'get_option' ) ? get_option( 'wpcc_options', null ) : null;
		if ( ! is_array( $site_raw ) || ! array_key_exists( $key, $site_raw ) ) {
			return 'network_default';
		}
		$net = WPCC_Multisite_Store::get_network_defaults();
		if ( $site_raw[ $key ] !== ( $net[ $key ] ?? null ) ) {
			return 'site_override';
		}
		return 'network_default';
	}

	/**
	 * Summarize locked, inherited, and overridden counts across lockable keys.
	 *
	 * @param array<int, string> $keys Target keys.
	 * @return array{locked: int, inherited: int, overridden: int}
	 */
	public static function provenance_summary( array $keys = array() ): array {
		$target = array() !== $keys ? $keys : WPCC_Multisite_Store::lockable_keys();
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
	 * Render multisite_scope_banner in Network Admin or subsite `.wenpai-app`.
	 *
	 * @param bool               $is_network True when rendering Network Admin.
	 * @param array<int, string> $keys       Optional keys for provenance summary.
	 * @return void
	 */
	public static function render_scope_banner( bool $is_network, array $keys = array() ): void {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return;
		}
		if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'multisite_scope_banner' ) ) {
			return;
		}
		if ( $is_network ) {
			Wenpai_Admin_UI::multisite_scope_banner( array( 'scope' => 'network' ) );
			return;
		}
		$summary = self::provenance_summary( $keys );
		$net_url = function_exists( 'network_admin_url' )
			? network_admin_url( 'settings.php?page=wpcc-network' )
			: '';
		Wenpai_Admin_UI::multisite_scope_banner(
			array(
				'scope'           => 'site',
				'locked_count'    => $summary['locked'],
				'inherited_count' => $summary['inherited'],
				'network_url'     => $net_url,
			)
		);
	}

	/**
	 * Render field provenance badge pill HTML for subsite rows.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public static function provenance_badge_html( string $key ): string {
		if ( '' === $key || ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return '';
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return '';
		}
		if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'field_provenance_badge_html' ) ) {
			return '';
		}
		$source = self::field_provenance( $key );
		$labels = array(
			'constant'        => __( '由 wp-config.php 锁定', 'wp-chinese-converter' ),
			'network_locked'  => __( '全网锁定', 'wp-chinese-converter' ),
			'network_default' => __( '继承全网', 'wp-chinese-converter' ),
			'site_override'   => __( '子站自定义', 'wp-chinese-converter' ),
		);
		return Wenpai_Admin_UI::field_provenance_badge_html(
			$source,
			array(
				'label'     => $labels[ $source ] ?? '',
				'field_key' => $key,
			)
		);
	}

	/**
	 * Render inline network lock toggle HTML for Network Admin rows.
	 *
	 * @param string $key      Field key.
	 * @param bool   $disabled Whether disabled.
	 * @return string
	 */
	public static function network_lock_toggle_html( string $key, bool $disabled = false ): string {
		if ( '' === $key || ! in_array( $key, WPCC_Multisite_Store::lockable_keys(), true ) ) {
			return '';
		}
		if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'network_lock_toggle_html' ) ) {
			return '';
		}
		$locked = in_array( $key, WPCC_Multisite_Store::get_locked_keys(), true );
		return Wenpai_Admin_UI::network_lock_toggle_html(
			$key,
			$locked,
			'_wenpai_locked_keys[]',
			array( 'disabled' => $disabled )
		);
	}

	/**
	 * Enrich an aligned_field_row HTML fragment with subsite provenance badges or Network Admin lock toggles.
	 *
	 * @param string $row_html   Rendered aligned_field_row HTML.
	 * @param string $field_key  Resolved wpcc_options field key.
	 * @param bool   $is_network Whether rendering in Network Admin.
	 * @return string
	 */
	public static function enrich_field_row( string $row_html, string $field_key, bool $is_network = false ): string {
		if ( '' === $field_key || ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return $row_html;
		}
		if ( ! in_array( $field_key, WPCC_Multisite_Store::lockable_keys(), true ) ) {
			return $row_html;
		}
		if ( $is_network ) {
			$toggle = self::network_lock_toggle_html( $field_key );
			if ( '' !== $toggle && '</div></div>' === substr( $row_html, -12 ) ) {
				return substr( $row_html, 0, -12 ) . ' ' . $toggle . '</div></div>';
			}
			return $row_html;
		}

		$badge = self::provenance_badge_html( $field_key );
		if ( '' !== $badge ) {
			$pos = strpos( $row_html, '</div><div class="field-ctl">' );
			if ( false !== $pos ) {
				$row_html = substr( $row_html, 0, $pos ) . ' ' . $badge . substr( $row_html, $pos );
			}
		}
		if ( WPCC_Multisite_Store::is_key_locked( $field_key ) ) {
			$patched  = preg_replace( '/<(input|select|textarea)\b(?![^>]*\bdisabled=)/i', '<$1 disabled="disabled"', $row_html );
			$row_html = is_string( $patched ) ? $patched : $row_html;
		}
		return $row_html;
	}

	/**
	 * Render `.wenpai-app` Network Admin M1 governance page (`settings.php?page=wpcc-network`).
	 *
	 * @return void
	 */
	public static function render_network_page(): void {
		require_once __DIR__ . '/views/class-wpcc-admin-renderer.php';
		$display  = WPCC_Suite_Integration::display();
		$defaults = WPCC_Multisite_Store::get_network_defaults();
		$net_url  = function_exists( 'network_admin_url' ) ? network_admin_url( 'settings.php?page=wpcc-network' ) : 'settings.php?page=wpcc-network';
		$act_url  = function_exists( 'network_admin_url' ) ? network_admin_url( 'edit.php?action=' . self::SAVE_ACTION ) : 'edit.php?action=' . self::SAVE_ACTION;

		$shell = array(
			'slug'           => WPCC_Suite_Integration::SLUG,
			'name'           => $display['brand'],
			'mark_html'      => WPCC_Admin_Renderer::brand_mark_svg(),
			'home_url'       => $net_url,
			'current'        => 'network',
			'row_icon_style' => 'bare',
			'whitelabel'     => $display['whitelabel'],
			'tabs'           => array(
				array(
					'id'        => 'network',
					'label'     => __( '文派多站点默认策略', 'wp-chinese-converter' ),
					'url'       => $net_url,
					'icon_html' => WPCC_Admin_Renderer::translate_icon_svg(),
				),
			),
			'version'        => $display['plugin_name'] . ' ' . ( defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2' ),
		);
		if ( ! $display['hide_links'] && '' !== $display['docs_url'] ) {
			$shell['doc_url']   = $display['docs_url'];
			$shell['doc_label'] = __( '使用文档', 'wp-chinese-converter' );
		}

		Wenpai_Admin_Shell::open( $shell );
		Wenpai_Admin_Shell::page_head(
			__( '文派多站点网络设置', 'wp-chinese-converter' ),
			__( '统一配置全网中文简繁转换默认策略、字段锁定与子站菜单可见性。', 'wp-chinese-converter' )
		);

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only status flag.
		if ( isset( $_GET['updated'] ) && 'true' === sanitize_key( wp_unslash( (string) $_GET['updated'] ) ) ) {
			Wenpai_Admin_UI::notice(
				array(
					'level' => 'ok',
					'text'  => __( '文派多站点默认策略与字段锁定设置已保存。', 'wp-chinese-converter' ),
				)
			);
		}

		self::render_scope_banner( true );

		echo '<form class="wenpai-stack" method="post" action="' . esc_url( $act_url ) . '">';
		if ( function_exists( 'wp_nonce_field' ) ) {
			wp_nonce_field( self::NONCE_ACTION, '_wpnonce' );
		}
		echo '<input type="hidden" name="_wenpai_hide_subsite_menu_present" value="1">';

		Wenpai_Admin_UI::card_open(
			array(
				'title' => __( '全网默认转换引擎与路由策略', 'wp-chinese-converter' ),
				'icon'  => 'equalizer',
			)
		);

		$engine   = ( isset( $defaults['wpcc_engine'] ) && 'opencc' === $defaults['wpcc_engine'] ) ? 'opencc' : 'mediawiki';
		$perm     = (string) ( (int) ( $defaults['wpcc_use_permalink'] ?? 0 ) );
		$search   = (string) ( (int) ( $defaults['wpcc_search_conversion'] ?? 1 ) );
		$hreflang = ! empty( $defaults['wpcc_enable_hreflang_tags'] );
		$cache_on = ! empty( $defaults['wpcc_enable_cache_addon'] );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside WPCC_Admin_Renderer and Wenpai_Admin_UI helpers.
		echo WPCC_Admin_Renderer::aligned_field_row(
			__( '全网默认转换引擎', 'wp-chinese-converter' ),
			WPCC_Admin_Renderer::seg_radio_control(
				'wpcc_engine',
				$engine,
				array(
					'opencc'    => __( 'OpenCC 词汇级', 'wp-chinese-converter' ),
					'mediawiki' => __( 'MediaWiki 字符级', 'wp-chinese-converter' ),
				)
			),
			__( '作为新开子站点与未自定义子站点的默认词库引擎；勾选锁定全网后禁止子站覆盖。', 'wp-chinese-converter' ),
			'',
			'',
			false,
			'',
			'wpcc_engine',
			true
		);
		echo WPCC_Admin_Renderer::aligned_field_row(
			__( '全网默认语言链接格式', 'wp-chinese-converter' ),
			WPCC_Admin_Renderer::seg_radio_control(
				'wpcc_use_permalink',
				$perm,
				array(
					'0' => __( '查询参数', 'wp-chinese-converter' ),
					'1' => __( '路径后缀', 'wp-chinese-converter' ),
					'2' => __( '路径前缀', 'wp-chinese-converter' ),
				)
			),
			'',
			'',
			'',
			false,
			'',
			'wpcc_use_permalink',
			true
		);
		echo WPCC_Admin_Renderer::aligned_field_row(
			__( '全网默认站内搜索互通', 'wp-chinese-converter' ),
			WPCC_Admin_Renderer::seg_radio_control(
				'wpcc_search_conversion',
				$search,
				array(
					'0' => __( '关闭', 'wp-chinese-converter' ),
					'1' => __( '仅转换页开启', 'wp-chinese-converter' ),
					'2' => __( '全站开启', 'wp-chinese-converter' ),
				)
			),
			'',
			'',
			'',
			false,
			'',
			'wpcc_search_conversion',
			true
		);
		echo WPCC_Admin_Renderer::aligned_field_row(
			__( '全网默认输出 hreflang 标签', 'wp-chinese-converter' ),
			WPCC_Admin_Renderer::switch_control( 'wpcc_enable_hreflang_tags', $hreflang, 'wpcc-net-hreflang' ),
			'',
			'',
			'',
			false,
			'wpcc-net-hreflang',
			'wpcc_enable_hreflang_tags',
			true
		);
		echo WPCC_Admin_Renderer::aligned_field_row(
			__( '全网默认启用页面缓存联动', 'wp-chinese-converter' ),
			WPCC_Admin_Renderer::switch_control( 'wpcc_enable_cache_addon', $cache_on, 'wpcc-net-cache-addon' ),
			'',
			'',
			'',
			false,
			'wpcc-net-cache-addon',
			'wpcc_enable_cache_addon',
			true
		);
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( method_exists( 'Wenpai_Admin_UI', 'network_hide_subsite_menu_row' ) ) {
			Wenpai_Admin_UI::network_hide_subsite_menu_row(
				array(
					'name'    => '_wenpai_hide_subsite_menu',
					'checked' => WPCC_Multisite_Store::is_subsite_menu_hidden(),
				)
			);
		}

		Wenpai_Admin_UI::card_foot(
			array(
				'actions' => array(
					array(
						'label'   => __( '保存全网策略', 'wp-chinese-converter' ),
						'type'    => 'submit',
						'variant' => 'primary',
					),
				),
			)
		);
		Wenpai_Admin_UI::card_close();
		echo '</form>';
		Wenpai_Admin_Shell::close( $shell );
	}

	/**
	 * Process Network Admin M1 governance form submission.
	 *
	 * @param array<string, mixed>|null $post_override Optional test payload.
	 * @return bool
	 */
	public static function handle_network_save( ?array $post_override = null ): bool {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
			if ( null === $post_override && function_exists( 'wp_die' ) ) {
				wp_die( esc_html__( '您没有权限修改文派多站点网络设置。', 'wp-chinese-converter' ), 403 );
			}
			return false;
		}
		if ( null === $post_override && function_exists( 'check_admin_referer' ) ) {
			check_admin_referer( self::NONCE_ACTION, '_wpnonce' );
		}

		$post = null !== $post_override ? $post_override : wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- verified above and sanitized below.
		$raw  = isset( $post['wpcc_options'] ) && is_array( $post['wpcc_options'] ) ? $post['wpcc_options'] : array();

		$current = WPCC_Multisite_Store::get_network_defaults();
		$values  = array(
			'wpcc_engine'               => isset( $raw['wpcc_engine'] ) && 'opencc' === $raw['wpcc_engine'] ? 'opencc' : 'mediawiki',
			'wpcc_use_permalink'        => isset( $raw['wpcc_use_permalink'] ) && in_array( (int) $raw['wpcc_use_permalink'], array( 0, 1, 2 ), true ) ? (int) $raw['wpcc_use_permalink'] : 0,
			'wpcc_search_conversion'    => isset( $raw['wpcc_search_conversion'] ) && in_array( (int) $raw['wpcc_search_conversion'], array( 0, 1, 2 ), true ) ? (int) $raw['wpcc_search_conversion'] : 1,
			'wpcc_enable_hreflang_tags' => ! empty( $raw['wpcc_enable_hreflang_tags'] ) ? 1 : 0,
			'wpcc_enable_cache_addon'   => ! empty( $raw['wpcc_enable_cache_addon'] ) ? 1 : 0,
		);
		if ( isset( $raw['wpcc_used_langs'] ) && is_array( $raw['wpcc_used_langs'] ) ) {
			$values['wpcc_used_langs'] = array_values(
				array_intersect(
					array_map( 'sanitize_key', $raw['wpcc_used_langs'] ),
					array( 'zh-cn', 'zh-tw', 'zh-hk', 'zh-hans', 'zh-hant', 'zh-sg', 'zh-jp' )
				)
			);
		}
		WPCC_Multisite_Store::save_network_values( array_merge( $current, $values ) );

		if ( isset( $post['_wenpai_hide_subsite_menu_present'] ) ) {
			WPCC_Multisite_Store::set_subsite_menu_hidden( ! empty( $post['_wenpai_hide_subsite_menu'] ) );
		}
		$locked = isset( $post['_wenpai_locked_keys'] ) && is_array( $post['_wenpai_locked_keys'] )
			? array_map( 'sanitize_key', $post['_wenpai_locked_keys'] )
			: array();
		WPCC_Multisite_Store::set_locked_keys( $locked );

		if ( null === $post_override && function_exists( 'wp_safe_redirect' ) && function_exists( 'network_admin_url' ) ) {
			wp_safe_redirect( add_query_arg( array( 'page' => 'wpcc-network', 'updated' => 'true' ), network_admin_url( 'settings.php' ) ) );
			exit;
		}
		return true;
	}
}
