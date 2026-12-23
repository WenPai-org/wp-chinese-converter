<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 输出导航选择器
 */
function wpcc_output_navi( $args = '', $isReturn = false ) {
	global $wpcc_target_lang, $wpcc_noconversion_url, $wpcc_langs_urls, $wpcc_langs, $wpcc_options;
	if ( function_exists( 'wp_enqueue_script' ) && function_exists( 'wp_script_is' ) && wp_script_is( 'wpcc-block-script', 'registered' ) ) {
		wp_enqueue_script( 'wpcc-block-script' );
	}
	wpcc_init_languages();

	$parsed_args = wp_parse_args( $args, array( 'mode' => 'normal', 'echo' => 1 ) );
	$mode        = $parsed_args['mode'];
	$echo        = $parsed_args['echo'];
	if ( $mode == 'wrap' ) {
		wpcc_output_navi2();
		return;
	}

	// 计算“不转换”标签
	if ( ! empty( $wpcc_options['nctip'] ) ) {
		$noconverttip = $wpcc_options['nctip'];
	} else {
		$locale = str_replace( '_', '-', strtolower( get_locale() ) );
		$noconverttip = in_array( $locale, array( 'zh-hant', 'zh-tw', 'zh-hk', 'zh-mo' ) ) ? '不转换' : '不转换';
	}
	if ( $wpcc_target_lang ) {
		$noconverttip = zhconversion( $noconverttip );
	}

	// 计算“不转换”链接（必要时注入 zh 哨兵以覆盖浏览器/Cookie 策略）
	if ( ( ! empty($wpcc_options['wpcc_browser_redirect']) && $wpcc_options['wpcc_browser_redirect'] == 2 ) ||
	     ( ! empty($wpcc_options['wpcc_use_cookie_variant']) && $wpcc_options['wpcc_use_cookie_variant'] == 2 ) ) {
		$default_url = $wpcc_target_lang ? wpcc_link_conversion( $wpcc_noconversion_url, 'zh' ) : $wpcc_noconversion_url;
		if ( ! empty($wpcc_options['wpcc_use_permalink']) && is_home() && ! is_paged() ) {
			$default_url = trailingslashit( $default_url );
		}
	} else {
		$default_url = $wpcc_noconversion_url;
	}

    // 展示形式：优先使用新字段 wpcc_translate_type，兼容旧字段 wpcc_flag_option
    $wpcc_translate_type = $wpcc_options['wpcc_translate_type'] ?? ($wpcc_options['wpcc_flag_option'] ?? 0);

	$html = "\n" . '<div id="wpcc_widget_inner"><!--wpcc_NC_START-->' . "\n";

	// 统一语义：1 = 平铺，0 = 下拉
	if ( $wpcc_translate_type == 1 ) {
		$__nofollow = ( preg_match( '/\/zh\//i', $default_url ) || preg_match( '/(?:[?&])variant=zh(?:&|$)/i', $default_url ) ) ? ' rel="nofollow"' : '';
		$html .= '<span id="wpcc_original_link" class="' . ( $wpcc_target_lang == false ? 'wpcc_current_lang' : 'wpcc_lang' ) . '"><a class="wpcc_link"' . $__nofollow . ' href="' . esc_url( $default_url ) . '" title="' . esc_attr( $noconverttip ) . '" langvar="">' . esc_html( $noconverttip ) . '</a></span>' . "\n";

		foreach ( $wpcc_langs_urls as $key => $value ) {
			if ( !isset( $wpcc_langs[ $key ] ) || !isset( $wpcc_langs[ $key ][1] ) || !isset( $wpcc_langs[ $key ][2] ) ) {
				continue;
			}
			$tip = ! empty( $wpcc_options[ $wpcc_langs[ $key ][1] ] ) ? $wpcc_options[ $wpcc_langs[ $key ][1] ] : $wpcc_langs[ $key ][2];
			if ( $wpcc_target_lang ) {
				$tip = zhconversion( $tip );
			}
			$safe_key = esc_attr( $key );
			$html .= '<span id="wpcc_' . $safe_key . '_link" class="' . ( $wpcc_target_lang == $key ? 'wpcc_current_lang' : 'wpcc_lang' ) . '"><a class="wpcc_link" rel="nofollow" href="' . esc_url( $value ) . '" title="' . esc_attr( $tip ) . '" langvar="' . $safe_key . '">' . esc_html( $tip ) . '</a></span>' . "\n";
		}
	} else if ( $wpcc_translate_type == 0 ) {
		$checkSelected = function ( $selected_lang ) use ( $wpcc_target_lang ) {
			return $selected_lang == $wpcc_target_lang ? 'selected' : '';
		};
		$html .= '<select id="wpcc_translate_type" value="' . esc_attr( (string) $wpcc_translate_type ) . '" onchange="wpccRedirectToPage(this)">';
		$html .= '<option id="wpcc_original_link" value="" ' . $checkSelected( '' ) . '>' . esc_html( $noconverttip ) . '</option>';
		foreach ( $wpcc_langs_urls as $key => $value ) {
			if ( !isset( $wpcc_langs[ $key ] ) || !isset( $wpcc_langs[ $key ][1] ) || !isset( $wpcc_langs[ $key ][2] ) ) {
				continue;
			}
			$tip = ! empty( $wpcc_options[ $wpcc_langs[ $key ][1] ] ) ? $wpcc_options[ $wpcc_langs[ $key ][1] ] : $wpcc_langs[ $key ][2];
			if ( $wpcc_target_lang ) {
				$tip = zhconversion( $tip );
			}
			$safe_key = esc_attr( $key );
			$html .= '<option id="wpcc_' . $safe_key . '_link" class="' . esc_attr( $wpcc_target_lang == $key ? 'wpcc_current_lang' : 'wpcc_lang' ) . '" value="' . $safe_key . '" ' . $checkSelected( $key ) . '>' . esc_html( $tip ) . '</option>';
		}
		$html .= '</select>';
	}

	$html .= '<!--wpcc_NC_END--></div>' . "\n";

	if ( ! $echo || $isReturn ) {
		return $html;
	}
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Navigation markup is assembled above from context-escaped URLs, attributes, and labels.
	echo $html;
}

/**
 * 另一种导航输出方式
 */
function wpcc_output_navi2() {
	global $wpcc_target_lang, $wpcc_noconversion_url, $wpcc_langs_urls, $wpcc_options;

	if ( ( ! empty($wpcc_options['wpcc_browser_redirect']) && $wpcc_options['wpcc_browser_redirect'] == 2 ) && $wpcc_target_lang ||
	     ( ! empty($wpcc_options['wpcc_use_cookie_variant']) && $wpcc_options['wpcc_use_cookie_variant'] == 2 ) && $wpcc_target_lang ) {
		$default_url = wpcc_link_conversion( $wpcc_noconversion_url, 'zh' );
		if ( ! empty($wpcc_options['wpcc_use_permalink']) && is_home() && ! is_paged() ) {
			$default_url = trailingslashit( $default_url );
		}
	} else {
		$default_url = $wpcc_noconversion_url;
	}

	$html = "\n" . '<div id="wpcc_widget_inner"><!--wpcc_NC_START-->' . "\n";
	$__nofollow2 = ( preg_match( '/\/zh\//i', $default_url ) || preg_match( '/(?:[?&])variant=zh(?:&|$)/i', $default_url ) ) ? ' rel="nofollow"' : '';
	$html .= '<span id="wpcc_original_link" class="' . ( $wpcc_target_lang == false ? 'wpcc_current_lang' : 'wpcc_lang' ) . '"><a class="wpcc_link"' . $__nofollow2 . ' href="' . esc_url( $default_url ) . '" title="' . esc_html( '不转换' ) . '">' . esc_html( '不转换' ) . '</a></span>' . "\n";
	$html .= '<span id="wpcc_cn_link" class="' . ( $wpcc_target_lang == 'zh-cn' ? 'wpcc_current_lang' : 'wpcc_lang' ) . '"><a class="wpcc_link" rel="nofollow" href="' . esc_url( $wpcc_langs_urls['zh-cn'] ) . '" title="' . esc_html( '大陆简体' ) . '">' . esc_html( '大陆简体' ) . '</a></span>' . "\n";
	$html .= '<span id="wpcc_tw_link" class="' . ( $wpcc_target_lang == 'zh-tw' ? 'wpcc_current_lang' : 'wpcc_lang' ) . '"><a class="wpcc_link" rel="nofollow" href="' . esc_url( $wpcc_langs_urls['zh-tw'] ) . '" title="' . esc_html( '台湾正体' ) . '">' . esc_html( '台湾正体' ) . '</a></span>' . "\n";
	$html .= '<!--wpcc_NC_END--></div>' . "\n";
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Navigation markup is assembled above from context-escaped URLs and fixed labels.
	echo $html;
}

/**
 * 短码处理函数
 */
function wp_chinese_converter_shortcode(): string {
	set_wpcc_langs_urls();
	return wpcc_output_navi( '', true );
}

/**
 * 小部件类
 */
class wpcc_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'widget_wpcc', 'WP Chinese Converter', [
			'classname'   => 'widget_wpcc',
			'description' => 'WP Chinese Converter Widget'
		] );
	}

	public function widget( $args, $instance ): void {
		extract( $args );
		$title = apply_filters( 'widget_title', $instance['title'] ?? '' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper markup is supplied by the active theme via registered sidebar arguments.
		echo $before_widget;
		if ( $title ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Theme wrappers are trusted sidebar arguments; the title itself is escaped.
			echo $before_title . esc_html( $title ) . $after_title;
		}
		$widget_args = isset( $instance['args'] ) ? sanitize_text_field( $instance['args'] ) : '';
		wpcc_output_navi( $widget_args );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Wrapper markup is supplied by the active theme via registered sidebar arguments.
		echo $after_widget;
	}

	public function update( $new_instance, $old_instance ): array {
		return $new_instance;
	}

	public function form( $instance ): void {
		$title = isset( $instance['title'] ) ? sanitize_text_field( $instance['title'] ) : '';
		$args = isset( $instance['args'] ) ? sanitize_text_field( $instance['args'] ) : '';
		?>
        <p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>">Title: <input class="widefat"
																	 id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"
																	 name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>"
																	 type="text"
																	 value="<?php echo esc_attr( $title ); ?>"/></label>
			<label for="<?php echo esc_attr( $this->get_field_id( 'args' ) ); ?>">Args: <input class="widefat"
																   id="<?php echo esc_attr( $this->get_field_id( 'args' ) ); ?>"
																   name="<?php echo esc_attr( $this->get_field_name( 'args' ) ); ?>"
																   type="text"
																   value="<?php echo esc_attr( $args ); ?>"/></label>
        </p>
		<?php
	}
}

/**
 * 获取浏览器首选语言
 */
function wpcc_get_prefered_language( string $accept_languages, array $target_langs, int $flag = 0 ): string|false {
	$langs = array();
	preg_match_all( '/([a-z]{1,8}(-[a-z]{1,8})?)\s*(;\s*q\s*=\s*(1|0\.[0-9]+))?/i', $accept_languages, $lang_parse );

	if ( count( $lang_parse[1] ) ) {
		$langs = array_combine( $lang_parse[1], $lang_parse[4] );
		foreach ( $langs as $lang => $val ) {
			if ( $val === '' ) {
				$langs[ $lang ] = '1';
			}
		}
		arsort( $langs, SORT_NUMERIC );
		$langs = array_keys( $langs );
		$langs = array_map( 'strtolower', $langs );

		foreach ( $langs as $val ) {
			if ( in_array( $val, $target_langs ) ) {
				return $val;
			}
		}

		if ( $flag ) {
			$array = array( 'zh-hans', 'zh-cn', 'zh-sg', 'zh-my' );
			$a = array_intersect( $array, $target_langs );
			if ( ! empty( $a ) ) {
				$b = array_intersect( $array, $langs );
				if ( ! empty( $b ) ) {
					return current( $a );
				}
			}

			$array = array( 'zh-hant', 'zh-tw', 'zh-hk', 'zh-mo' );
			$a = array_intersect( $array, $target_langs );
			if ( ! empty( $a ) ) {
				$b = array_intersect( $array, $langs );
				if ( ! empty( $b ) ) {
					return current( $a );
				}
			}
		}

		return false;
	}

	return false;
}

/**
 * 判断是否为搜索引擎访问
 */
function wpcc_is_robot(): bool {
	if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
		return true;
	}
	$ua = is_string( $_SERVER['HTTP_USER_AGENT'] )
		? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) )
		: '';

	$robots = array( 'bot', 'spider', 'crawler', 'dig', 'search', 'find' );

	foreach ( $robots as $key => $val ) {
		if ( strstr( $ua, strtoupper( $val ) ) ) {
			return true;
		}
	}

	$browsers = array(
		"compatible; MSIE", "UP.Browser", "Mozilla", "Opera", "NSPlayer", "Avant Browser", "Chrome", "Gecko", "Safari", "Lynx"
	);

	foreach ( $browsers as $key => $val ) {
		if ( strstr( $ua, strtoupper( $val ) ) ) {
			return false;
		}
	}

	return true;
}

/**
 * 应用搜索过滤规则
 */
function wpcc_apply_filter_search_rule() {
	add_filter( 'posts_where', 'wpcc_filter_search_rule', 100 );
	add_filter( 'posts_distinct', 'wpcc_search_distinct' );
}

/**
 * Prevent duplicated posts when converted search terms are combined.
 */
function wpcc_search_distinct() {
	return 'DISTINCT';
}

/**
 * 搜索过滤规则
 */
function wpcc_filter_search_rule( $where ) {
	global $wp_query, $wpdb;
	
	if ( empty( $wp_query->query_vars['s'] ) || empty( $wp_query->query_vars['search_terms'] ) ) {
		return $where;
	}
	
	// 检查是否包含中文字符
	if ( ! preg_match( '/[\x{4e00}-\x{9fff}]+/u', $wp_query->query_vars['s'] ) ) {
		return $where;
	}

	wpcc_load_conversion_table();

	$sql_parts = array();
	$original_parts = array();
	
	foreach ( $wp_query->query_vars['search_terms'] as $term ) {
		// 安全处理搜索词
		$safe_term = sanitize_text_field( $term );
		if ( empty( $safe_term ) ) {
			continue;
		}
		
		// 构建原始搜索条件（用于替换）
		$original_condition = $wpdb->prepare(
			"(({$wpdb->posts}.post_title LIKE %s) OR ({$wpdb->posts}.post_excerpt LIKE %s) OR ({$wpdb->posts}.post_content LIKE %s))",
			'%' . $wpdb->esc_like( $safe_term ) . '%',
			'%' . $wpdb->esc_like( $safe_term ) . '%',
			'%' . $wpdb->esc_like( $safe_term ) . '%'
		);
		$original_parts[] = $original_condition;
		
		// 获取转换后的变体
		$variants = zhconversion_all( $safe_term );
		$variants[] = $safe_term; // 包含原始词
		$variants = array_unique( array_filter( $variants ) );
		
		$variant_conditions = array();
		foreach ( $variants as $variant ) {
			$safe_variant = sanitize_text_field( $variant );
			if ( empty( $safe_variant ) ) {
				continue;
			}
			
			$variant_conditions[] = $wpdb->prepare(
				"({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s)",
				'%' . $wpdb->esc_like( $safe_variant ) . '%',
				'%' . $wpdb->esc_like( $safe_variant ) . '%',
				'%' . $wpdb->esc_like( $safe_variant ) . '%'
			);
		}
		
		if ( ! empty( $variant_conditions ) ) {
			$sql_parts[] = '(' . implode( ' OR ', $variant_conditions ) . ')';
		}
	}

	if ( empty( $sql_parts ) || empty( $original_parts ) ) {
		return $where;
	}
	
	// 安全地替换原始查询
	$original_pattern = implode( ' AND ', $original_parts );
	$replacement_sql = implode( ' AND ', $sql_parts );
	
	$where = str_replace( $original_pattern, $replacement_sql, $where );

	return $where;
}

