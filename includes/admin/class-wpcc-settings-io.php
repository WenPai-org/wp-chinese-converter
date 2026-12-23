<?php
/**
 * Settings defaults, sanitization, persistence, and JSON backup IO for WPCC.
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPCC_Settings_IO {

	const MAX_IMPORT_BYTES = 262144;

	/**
	 * Default wpcc_options values.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_options(): array {
		return array(
			'wpcc_used_langs'                => array( 'zh-cn', 'zh-tw' ),
			'cntip'                          => '简体',
			'twtip'                          => '繁体',
			'hktip'                          => '港澳',
			'hanstip'                        => '简体',
			'hanttip'                        => '繁体',
			'sgtip'                          => '马新',
			'jptip'                          => '日式',
			'wpcc_engine'                    => 'mediawiki',
			'wpcc_search_conversion'         => 1,
			'wpcc_use_fullpage_conversion'   => 0,
			'wpcc_browser_redirect'          => 0,
			'wpcc_auto_language_recong'      => 0,
			'wpcc_use_cookie_variant'        => 1,
			'wpcc_no_conversion_tag'         => '',
			'wpcc_no_conversion_ja'          => 0,
			'wpcc_no_conversion_qtag'        => 0,
			'wpcc_enable_post_conversion'    => 0,
			'wpcc_post_conversion_target'    => 'zh-cn',
			'wpcc_use_permalink'             => 0,
			'wpcco_use_sitemap'              => 0,
			'wpcco_sitemap_post_type'        => 'post,page',
			'wpcc_enable_hreflang_tags'      => 1,
			'wpcc_enable_hreflang_x_default' => 1,
			'wpcc_hreflang_x_default'        => 'zh-cn',
			'wpcc_enable_schema_conversion'  => 1,
			'wpcc_enable_meta_conversion'    => 1,
			'wpcc_show_more_langs'           => 0,
			'wpcc_flag_option'               => 1,
			'wpcc_translate_type'            => 0,
			'nctip'                          => '',
			'wpcc_enable_cache_addon'        => 1,
			'wpcc_enable_network_module'     => 0,
			'wpcc_wpcy_suite_sync'           => 0,
			'wpcc_wpmind_context_proofread'  => 0,
		);
	}

	/**
	 * Check whether a required ecosystem hub plugin is active for S2 unlock gate guards.
	 *
	 * @param string $slug Required plugin slug (`wp-china-yes` or `wpmind`).
	 * @return bool
	 */
	public static function is_required_plugin_active( string $slug ): bool {
		if ( class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'is_required_plugin_active' ) ) {
			return (bool) Wenpai_Admin_UI::is_required_plugin_active( $slug );
		}
		$clean  = sanitize_key( $slug );
		$active = false;
		if ( '' !== $clean && function_exists( 'apply_filters' ) ) {
			$active = (bool) apply_filters( 'wenpai_is_' . $clean . '_active', $active, $clean, array() );
			$alt    = str_replace( '-', '_', $clean );
			if ( $alt !== $clean ) {
				$active = (bool) apply_filters( 'wenpai_is_' . $alt . '_active', $active, $clean, array() );
			}
		}
		return $active;
	}

	/**
	 * Valid Chinese variant codes.
	 *
	 * @return string[]
	 */
	public static function valid_language_codes(): array {
		if ( class_exists( 'WPCC_Language_Config', false ) && method_exists( 'WPCC_Language_Config', 'get_valid_language_codes' ) ) {
			return WPCC_Language_Config::get_valid_language_codes();
		}
		return array( 'zh-cn', 'zh-tw', 'zh-hk', 'zh-hans', 'zh-hant', 'zh-sg', 'zh-jp' );
	}

	/**
	 * Sanitize one scalar wpcc_options entry by key.
	 *
	 * @param string $opt_key Option key.
	 * @param string $raw     Raw scalar value.
	 * @return mixed
	 */
	public static function sanitize_scalar( string $opt_key, string $raw ) {
		switch ( $opt_key ) {
			case 'wpcc_no_conversion_tag':
				return trim( sanitize_text_field( $raw ), " \t\n\r\0\x0B,|" );
			case 'nctip':
				return trim( sanitize_text_field( $raw ) );
			case 'wpcco_sitemap_post_type':
				$types = array_filter( array_map( 'sanitize_key', explode( ',', $raw ) ) );
				return implode( ',', array_unique( $types ) );
			case 'wpcc_engine':
				return in_array( $raw, array( 'opencc', 'mediawiki' ), true ) ? $raw : 'mediawiki';
			case 'wpcc_translate_type':
				return 1 === intval( $raw ) ? 1 : 0;
			case 'wpcc_search_conversion':
			case 'wpcc_browser_redirect':
			case 'wpcc_use_cookie_variant':
			case 'wpcc_use_permalink':
				$val = intval( $raw );
				return in_array( $val, array( 0, 1, 2 ), true ) ? $val : 0;
			case 'wpcc_hreflang_x_default':
			case 'wpcc_post_conversion_target':
				$code = sanitize_key( $raw );
				return in_array( $code, self::valid_language_codes(), true ) ? $code : 'zh-cn';
			default:
				return sanitize_text_field( $raw );
		}
	}

	/**
	 * Apply submitted POST fields onto current options (section-scoped or legacy full POST).
	 *
	 * @param array<string, mixed> $current Current options.
	 * @param array<string, mixed> $post    Unslashed POST data.
	 * @return array<string, mixed> Updated options.
	 */
	public static function merge_from_post( array $current, array $post ): array {
		$options = $current;
		$section = isset( $post['wpcc_form_section'] ) && is_scalar( $post['wpcc_form_section'] )
			? sanitize_key( (string) $post['wpcc_form_section'] )
			: '';
		$nested  = isset( $post['wpcc_options'] ) && is_array( $post['wpcc_options'] ) ? $post['wpcc_options'] : array();

		$section_map = array(
			'converter'  => array(
				'checkboxes' => array( 'wpcc_show_more_langs', 'wpcc_wpmind_context_proofread' ),
				'fields'     => array( 'wpcc_engine', 'wpcc_translate_type', 'nctip' ),
				'langs'      => true,
			),
			'routing'    => array(
				'checkboxes' => array( 'wpcc_auto_language_recong', 'wpcc_wpcy_suite_sync', 'wpcc_wpmind_context_proofread' ),
				'fields'     => array( 'wpcc_use_permalink', 'wpcc_browser_redirect', 'wpcc_use_cookie_variant', 'wpcc_search_conversion' ),
				'langs'      => false,
			),
			'exclusions' => array(
				'checkboxes' => array( 'wpcc_no_conversion_ja', 'wpcc_use_fullpage_conversion', 'wpcc_no_conversion_qtag', 'wpcc_enable_post_conversion' ),
				'fields'     => array( 'wpcc_no_conversion_tag', 'wpcc_post_conversion_target' ),
				'langs'      => false,
			),
			'seo'        => array(
				'checkboxes' => array( 'wpcc_enable_hreflang_tags', 'wpcc_enable_hreflang_x_default', 'wpcc_enable_meta_conversion', 'wpcc_enable_schema_conversion', 'wpcco_use_sitemap' ),
				'fields'     => array( 'wpcc_hreflang_x_default', 'wpcco_sitemap_post_type' ),
				'langs'      => false,
			),
			'tools'      => array(
				'checkboxes' => array( 'wpcc_enable_cache_addon' ),
				'fields'     => array(),
				'langs'      => false,
			),
		);

		$all_checkboxes = array(
			'wpcc_use_fullpage_conversion'   => array( 'wpcc_use_fullpage_conversion', 'wpcco_use_fullpage_conversion' ),
			'wpcco_use_sitemap'              => array( 'wpcco_use_sitemap' ),
			'wpcc_auto_language_recong'      => array( 'wpcc_auto_language_recong', 'wpcco_auto_language_recong' ),
			'wpcc_enable_cache_addon'        => array( 'wpcc_enable_cache_addon' ),
			'wpcc_enable_network_module'     => array( 'wpcc_enable_network_module' ),
			'wpcc_enable_hreflang_tags'      => array( 'wpcc_enable_hreflang_tags' ),
			'wpcc_enable_hreflang_x_default' => array( 'wpcc_enable_hreflang_x_default' ),
			'wpcc_enable_schema_conversion'  => array( 'wpcc_enable_schema_conversion' ),
			'wpcc_enable_meta_conversion'    => array( 'wpcc_enable_meta_conversion' ),
			'wpcc_show_more_langs'           => array( 'wpcc_show_more_langs' ),
			'wpcc_no_conversion_qtag'        => array( 'wpcc_no_conversion_qtag' ),
			'wpcc_no_conversion_ja'          => array( 'wpcc_no_conversion_ja' ),
			'wpcc_enable_post_conversion'    => array( 'wpcc_enable_post_conversion' ),
			'wpcc_wpcy_suite_sync'           => array( 'wpcc_wpcy_suite_sync' ),
			'wpcc_wpmind_context_proofread'  => array( 'wpcc_wpmind_context_proofread' ),
		);

		$active_checkboxes = ( '' !== $section && isset( $section_map[ $section ] ) )
			? $section_map[ $section ]['checkboxes']
			: array_keys( $all_checkboxes );

		$gated_plugins = array(
			'wpcc_wpcy_suite_sync'          => 'wp-china-yes',
			'wpcc_wpmind_context_proofread' => 'wpmind',
		);

		foreach ( $active_checkboxes as $opt_key ) {
			if ( ! isset( $all_checkboxes[ $opt_key ] ) ) {
				continue;
			}
			if ( isset( $gated_plugins[ $opt_key ] ) && ! self::is_required_plugin_active( $gated_plugins[ $opt_key ] ) ) {
				$options[ $opt_key ] = ! empty( $current[ $opt_key ] ) ? 1 : 0;
				continue;
			}
			$checked = false;
			foreach ( $all_checkboxes[ $opt_key ] as $post_key ) {
				if ( array_key_exists( $post_key, $nested ) ) {
					$checked = ! empty( $nested[ $post_key ] );
					break;
				}
				if ( isset( $post[ $post_key ] ) && '' !== (string) $post[ $post_key ] && '0' !== (string) $post[ $post_key ] ) {
					$checked = true;
					break;
				}
			}
			$options[ $opt_key ] = $checked ? 1 : 0;
		}

		// Bug Fix #1: accept wpcc_search_conversion as well as legacy wpcco_search_conversion.
		$field_aliases = array(
			'wpcc_translate_type'         => array( 'wpcc_translate_type', 'wpcc_flag_option' ),
			'wpcc_no_conversion_tag'      => array( 'wpcc_no_conversion_tag', 'wpcco_no_conversion_tag' ),
			'nctip'                       => array( 'nctip', 'wpcco_no_conversion_tip' ),
			'wpcc_engine'                 => array( 'wpcc_engine' ),
			'wpcc_search_conversion'      => array( 'wpcc_search_conversion', 'wpcco_search_conversion' ),
			'wpcc_browser_redirect'       => array( 'wpcc_browser_redirect', 'wpcco_browser_redirect' ),
			'wpcc_use_cookie_variant'     => array( 'wpcc_use_cookie_variant', 'wpcco_use_cookie_variant' ),
			'wpcc_use_permalink'          => array( 'wpcc_use_permalink', 'wpcco_use_permalink' ),
			'wpcco_sitemap_post_type'     => array( 'wpcco_sitemap_post_type' ),
			'wpcc_hreflang_x_default'     => array( 'wpcc_hreflang_x_default' ),
			'wpcc_post_conversion_target' => array( 'wpcc_post_conversion_target' ),
		);

		$active_fields = ( '' !== $section && isset( $section_map[ $section ] ) )
			? $section_map[ $section ]['fields']
			: array_keys( $field_aliases );

		foreach ( $active_fields as $opt_key ) {
			$raw = null;
			foreach ( $field_aliases[ $opt_key ] as $post_key ) {
				if ( array_key_exists( $post_key, $nested ) ) {
					$raw = $nested[ $post_key ];
					break;
				}
				if ( isset( $post[ $post_key ] ) ) {
					$raw = $post[ $post_key ];
					break;
				}
			}
			if ( null !== $raw && is_scalar( $raw ) ) {
				$options[ $opt_key ] = self::sanitize_scalar( $opt_key, (string) $raw );
			}
		}

		if ( isset( $options['wpcc_translate_type'] ) ) {
			$options['wpcc_flag_option'] = (int) $options['wpcc_translate_type'];
		}

		$update_langs = ( '' === $section ) || ( isset( $section_map[ $section ] ) && ! empty( $section_map[ $section ]['langs'] ) );
		if ( $update_langs ) {
			$valid_codes = self::valid_language_codes();
			$langs       = array();

			if ( isset( $nested['wpcc_used_langs'] ) && is_array( $nested['wpcc_used_langs'] ) ) {
				foreach ( $nested['wpcc_used_langs'] as $code ) {
					$clean = sanitize_key( (string) $code );
					if ( in_array( $clean, $valid_codes, true ) && ! in_array( $clean, $langs, true ) ) {
						$langs[] = $clean;
					}
				}
			} elseif ( isset( $post['wpcc_used_langs'] ) && is_array( $post['wpcc_used_langs'] ) ) {
				foreach ( $post['wpcc_used_langs'] as $code ) {
					$clean = sanitize_key( (string) $code );
					if ( in_array( $clean, $valid_codes, true ) && ! in_array( $clean, $langs, true ) ) {
						$langs[] = $clean;
					}
				}
			} else {
				foreach ( $valid_codes as $code ) {
					if ( isset( $post[ 'wpcco_variant_' . $code ] ) ) {
						$langs[] = $code;
					}
				}
			}

			$has_legacy_lang = false;
			foreach ( $valid_codes as $code ) {
				if ( isset( $post[ 'wpcco_variant_' . $code ] ) ) {
					$has_legacy_lang = true;
					break;
				}
			}
			if ( '' === $section && empty( $langs ) && ! isset( $nested['wpcc_used_langs'] ) && ! $has_legacy_lang ) {
				$langs = isset( $current['wpcc_used_langs'] ) && is_array( $current['wpcc_used_langs'] ) ? $current['wpcc_used_langs'] : array( 'zh-cn', 'zh-tw' );
			}
			$options['wpcc_used_langs'] = $langs;

			foreach ( array( 'cntip', 'twtip', 'hktip', 'hanstip', 'hanttip', 'sgtip', 'jptip' ) as $tip_key ) {
				$raw_tip = null;
				if ( array_key_exists( $tip_key, $nested ) && is_scalar( $nested[ $tip_key ] ) ) {
					$raw_tip = (string) $nested[ $tip_key ];
				} elseif ( isset( $post[ $tip_key ] ) && is_scalar( $post[ $tip_key ] ) ) {
					$raw_tip = (string) $post[ $tip_key ];
				}
				if ( null !== $raw_tip && '' !== trim( $raw_tip ) ) {
					$options[ $tip_key ] = sanitize_text_field( $raw_tip );
				}
			}
		}

		if ( empty( $options['wpcc_show_more_langs'] ) ) {
			$options['wpcc_used_langs'] = array_values( array_intersect( (array) ( $options['wpcc_used_langs'] ?? array() ), array( 'zh-cn', 'zh-tw', 'zh-hk' ) ) );
		}
		if ( ( $options['wpcc_engine'] ?? 'mediawiki' ) !== 'opencc' ) {
			$options['wpcc_used_langs'] = array_values( array_diff( (array) ( $options['wpcc_used_langs'] ?? array() ), array( 'zh-jp' ) ) );
		}
		if ( empty( $options['wpcc_used_langs'] ) ) {
			$options['wpcc_used_langs'] = array( 'zh-cn' );
		}

		return $options;
	}

	/**
	 * Build standardized JSON export envelope for wpcc_options.
	 *
	 * @param array<string, mixed> $fallback Fallback options.
	 * @return array<string, mixed>
	 */
	public static function export_payload( array $fallback = array() ): array {
		$current = function_exists( 'get_option' ) ? get_option( 'wpcc_options', $fallback ) : $fallback;
		if ( ! is_array( $current ) || empty( $current ) ) {
			$current = ! empty( $fallback ) ? $fallback : self::default_options();
		}
		return array(
			'format'         => 'wenpai-settings',
			'format_version' => 1,
			'option'         => 'wpcc_options',
			'plugin'         => 'wp-chinese-converter',
			'plugin_version' => defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2',
			'exported_at'    => gmdate( 'Y-m-d\TH:i:s\Z' ),
			'values'         => $current,
		);
	}

	/**
	 * Parse and sanitize an imported JSON string.
	 *
	 * @param string $raw_json Raw JSON string.
	 * @return array{ok: bool, message: string, values?: array<string, mixed>}
	 */
	public static function parse_import_json( string $raw_json ): array {
		if ( '' === trim( $raw_json ) ) {
			return array( 'ok' => false, 'message' => __( '导入文件为空，请选择有效的 JSON 备份文件。', 'wp-chinese-converter' ) );
		}
		if ( strlen( $raw_json ) > self::MAX_IMPORT_BYTES ) {
			return array( 'ok' => false, 'message' => __( '导入文件超过 256 KB 上限，已取消导入。', 'wp-chinese-converter' ) );
		}

		$decoded = json_decode( $raw_json, true );
		if ( ! is_array( $decoded ) ) {
			return array( 'ok' => false, 'message' => __( 'JSON 格式无效，无法解析备份文件。', 'wp-chinese-converter' ) );
		}

		if ( isset( $decoded['values'] ) && is_array( $decoded['values'] ) ) {
			if ( isset( $decoded['option'] ) && 'wpcc_options' !== $decoded['option'] ) {
				return array( 'ok' => false, 'message' => __( '该备份文件不属于文派译词，已拒绝导入。', 'wp-chinese-converter' ) );
			}
			$incoming = $decoded['values'];
		} else {
			$incoming = $decoded;
		}

		$defaults    = self::default_options();
		$valid_codes = self::valid_language_codes();
		$bool_keys   = array(
			'wpcc_show_more_langs', 'wpcc_use_fullpage_conversion', 'wpcc_auto_language_recong',
			'wpcc_no_conversion_ja', 'wpcc_no_conversion_qtag', 'wpcc_enable_post_conversion',
			'wpcc_enable_hreflang_tags', 'wpcc_enable_hreflang_x_default', 'wpcc_enable_schema_conversion',
			'wpcc_enable_meta_conversion', 'wpcco_use_sitemap', 'wpcc_enable_cache_addon',
			'wpcc_enable_network_module',
		);

		$clean = array();
		foreach ( $incoming as $key => $val ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}
			if ( 'wpcc_used_langs' === $key && is_array( $val ) ) {
				$langs = array();
				foreach ( $val as $code ) {
					$c = sanitize_key( (string) $code );
					if ( in_array( $c, $valid_codes, true ) && ! in_array( $c, $langs, true ) ) {
						$langs[] = $c;
					}
				}
				if ( ! empty( $langs ) ) {
					$clean[ $key ] = $langs;
				}
			} elseif ( in_array( $key, $bool_keys, true ) ) {
				$clean[ $key ] = ! empty( $val ) ? 1 : 0;
			} elseif ( is_scalar( $val ) ) {
				$clean[ $key ] = self::sanitize_scalar( (string) $key, (string) $val );
			}
		}

		if ( empty( $clean ) ) {
			return array( 'ok' => false, 'message' => __( '备份文件中未检测到可识别的设置项。', 'wp-chinese-converter' ) );
		}

		return array( 'ok' => true, 'message' => __( '已导入备份设置并更新配置。', 'wp-chinese-converter' ), 'values' => $clean );
	}

	/**
	 * Persist options, synchronize WPCC_Config, flush rewrite rules if needed, and fire hooks.
	 *
	 * @param array<string, mixed> $options    New options.
	 * @param array<string, mixed> $prev       Previous options.
	 * @param mixed                $wp_rewrite WP_Rewrite global.
	 * @return void
	 */
	public static function persist( array $options, array $prev, $wp_rewrite ): void {
		global $wpcc_options;
		$wpcc_options = $options;

		if ( function_exists( 'update_wpcc_option' ) ) {
			update_wpcc_option( 'wpcc_options', $options );
		} elseif ( function_exists( 'update_option' ) ) {
			update_option( 'wpcc_options', $options );
		}

		self::sync_config_singleton( $options );

		$old_perm   = (int) ( $prev['wpcc_use_permalink'] ?? 0 );
		$new_perm   = (int) ( $options['wpcc_use_permalink'] ?? 0 );
		$old_langs  = isset( $prev['wpcc_used_langs'] ) && is_array( $prev['wpcc_used_langs'] ) ? $prev['wpcc_used_langs'] : array();
		$new_langs  = isset( $options['wpcc_used_langs'] ) && is_array( $options['wpcc_used_langs'] ) ? $options['wpcc_used_langs'] : array();
		$need_flush = ( $old_perm !== $new_perm ) || ( 0 !== $old_perm && $old_langs !== $new_langs );

		if ( $need_flush && function_exists( 'has_filter' ) && ! has_filter( 'rewrite_rules_array', 'wpcc_rewrite_rules' ) && function_exists( 'wpcc_rewrite_rules' ) ) {
			add_filter( 'rewrite_rules_array', 'wpcc_rewrite_rules' );
		}
		if ( (int) ( $prev['wpcco_use_sitemap'] ?? 0 ) !== (int) ( $options['wpcco_use_sitemap'] ?? 0 ) ) {
			$need_flush = true;
			if ( function_exists( 'delete_option' ) ) {
				delete_option( 'wpcc_sitemap_rewrite_rules_flushed' );
			}
		}
		if ( $need_flush && is_object( $wp_rewrite ) && method_exists( $wp_rewrite, 'flush_rules' ) ) {
			$wp_rewrite->flush_rules();
		}

		if ( function_exists( 'do_action' ) ) {
			do_action( 'wpcc_settings_updated' );
			if ( ( $prev['wpcc_engine'] ?? '' ) !== ( $options['wpcc_engine'] ?? '' ) ) {
				do_action( 'wpcc_engine_switched' );
			}
		}
	}

	/**
	 * Sync updated values into WPCC_Config singleton when loaded.
	 *
	 * @param array<string, mixed> $options Options array.
	 * @return void
	 */
	public static function sync_config_singleton( array $options ): void {
		if ( class_exists( 'WPCC_Config', false ) ) {
			$cfg = WPCC_Config::get_instance();
			foreach ( $options as $k => $v ) {
				$cfg->set_option( (string) $k, $v );
			}
		}
	}
}
