<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 执行转换
 */
function wpcc_do_conversion() {
	// 当新版核心 WPCC_Main 存在时，跳过旧版全页面转换与过滤器，避免重复执行
	if ( class_exists( 'WPCC_Main' ) ) {
		return;
	}
	global $wpcc_direct_conversion_flag, $wpcc_options;
	
	// 若是 AJAX/REST/wc-ajax 等非 HTML 响应，直接跳过所有转换，避免破坏 JSON/片段
	if ( $wpcc_direct_conversion_flag ) {
		return;
	}
	
	wpcc_load_conversion_table();

	add_action( 'wp_head', 'wpcc_header' );


	if ( ! $wpcc_direct_conversion_flag ) {
		remove_action( 'wp_head', 'rel_canonical' );
		add_action( 'wp_head', 'wpcc_rel_canonical' );

		add_filter( 'post_link', 'wpcc_link_conversion' );
		add_filter( 'month_link', 'wpcc_link_conversion' );
		add_filter( 'day_link', 'wpcc_link_conversion' );
		add_filter( 'year_link', 'wpcc_link_conversion' );
		add_filter( 'page_link', 'wpcc_link_conversion' );
		add_filter( 'tag_link', 'wpcc_link_conversion' );
		add_filter( 'author_link', 'wpcc_link_conversion' );
		add_filter( 'category_link', 'wpcc_link_conversion' );
		add_filter( 'feed_link', 'wpcc_link_conversion' );
		add_filter( 'attachment_link', 'wpcc_link_conversion' );
		add_filter( 'search_feed_link', 'wpcc_link_conversion' );

		add_filter( 'category_feed_link', 'wpcc_fix_link_conversion' );
		add_filter( 'tag_feed_link', 'wpcc_fix_link_conversion' );
		add_filter( 'author_feed_link', 'wpcc_fix_link_conversion' );
		add_filter( 'post_comments_feed_link', 'wpcc_fix_link_conversion' );
		add_filter( 'get_comments_pagenum_link', 'wpcc_fix_link_conversion' );
		add_filter( 'get_comment_link', 'wpcc_fix_link_conversion' );

		add_filter( 'attachment_link', 'wpcc_cancel_link_conversion' );
		add_filter( 'trackback_url', 'wpcc_cancel_link_conversion' );

		add_filter( 'get_pagenum_link', 'wpcc_pagenum_link_fix' );
		add_filter( 'redirect_canonical', 'wpcc_cancel_incorrect_redirect', 10, 2 );
	}

	if ( ! empty( $wpcc_options['wpcc_no_conversion_ja'] ) || ! empty( $wpcc_options['wpcc_no_conversion_tag'] ) ) {
		add_filter( 'the_content', 'wpcc_no_conversion_filter', 15 );
		add_filter( 'the_content_rss', 'wpcc_no_conversion_filter', 15 );
	}

	// 为了让“全页面转换”模式也能正确排除“不转换”片段，先把注释标记包裹的内容替换为持久性包装（不被压缩器移除）
	add_filter( 'the_content', 'wpcc_wrap_nc_markers', 1 );
	add_filter( 'the_excerpt', 'wpcc_wrap_nc_markers', 1 );
	
	if ( $wpcc_options['wpcc_use_fullpage_conversion'] == 1 ) {
		@ob_start( 'wpcc_ob_callback' );
		return;
	}

	add_filter( 'the_content', 'zhconversion2', 20 );
	add_filter( 'the_content_rss', 'zhconversion2', 20 );
	add_filter( 'the_excerpt', 'zhconversion2', 20 );
	add_filter( 'the_excerpt_rss', 'zhconversion2', 20 );

	add_filter( 'the_title', 'zhconversion' );
	add_filter( 'comment_text', 'zhconversion' );
	add_filter( 'bloginfo', 'zhconversion' );
	add_filter( 'the_tags', 'zhconversion_deep' );
	add_filter( 'term_links-post_tag', 'zhconversion_deep' );
	add_filter( 'wp_tag_cloud', 'zhconversion' );
	add_filter( 'the_category', 'zhconversion' );
	add_filter( 'list_cats', 'zhconversion' );
	add_filter( 'category_description', 'zhconversion' );
	add_filter( 'single_cat_title', 'zhconversion' );
	add_filter( 'single_post_title', 'zhconversion' );
	add_filter( 'bloginfo_rss', 'zhconversion' );
	add_filter( 'the_title_rss', 'zhconversion' );
	add_filter( 'comment_text_rss', 'zhconversion' );
}

/**
 * 输出头部信息
 */
function wpcc_header() {
	global $wpcc_target_lang, $wpcc_langs_urls, $wpcc_noconversion_url, $wpcc_direct_conversion_flag;
	
	echo "\n" . '<!-- WP Chinese Converter Plugin Version ' . esc_html( wpcc_VERSION ) . ' -->';
	
	$script_data = array(
		'wpcc_target_lang' => $wpcc_target_lang ? sanitize_key( $wpcc_target_lang ) : '',
		'wpcc_noconversion_url' => $wpcc_noconversion_url ? esc_url_raw( $wpcc_noconversion_url ) : '',
		'wpcc_langs_urls' => array()
	);
	
	if ( is_array( $wpcc_langs_urls ) ) {
		foreach ( $wpcc_langs_urls as $key => $value ) {
			$safe_key = preg_match( '/^[a-z-]+$/', $key ) ? $key : '';
			if ( $safe_key && filter_var( $value, FILTER_VALIDATE_URL ) ) {
				$script_data['wpcc_langs_urls'][ $safe_key ] = esc_url_raw( $value );
			}
		}
	}
	
	echo '<script type="text/javascript">';
	echo '/* <![CDATA[ */';
	echo 'var wpcc_target_lang=' . wp_json_encode( $script_data['wpcc_target_lang'] ) . ';';
	echo 'var wpcc_noconversion_url=' . wp_json_encode( $script_data['wpcc_noconversion_url'] ) . ';';
	echo 'var wpcc_langs_urls=' . wp_json_encode( $script_data['wpcc_langs_urls'] ) . ';';
	echo '/* ]]> */';
	echo '</script>';

	if ( ! $wpcc_direct_conversion_flag ) {
wp_enqueue_script( 'wpcc-search-js', wpcc_DIR_URL . 'assets/js/search-variant.min.js', array(), wpcc_VERSION, false );
	}

	if ( $wpcc_direct_conversion_flag ||
	     ( ( class_exists( 'All_in_One_SEO_Pack' ) || class_exists( 'Platinum_SEO_Pack' ) ) &&
	       ! is_single() && ! is_home() && ! is_page() && ! is_search() )
	) {
		return;
	}
}

/**
 * 输出回调函数
 */
function wpcc_ob_callback( $buffer ) {
	global $wpcc_target_lang, $wpcc_direct_conversion_flag;
	if ( $wpcc_target_lang && ! $wpcc_direct_conversion_flag ) {
		$wpcc_home_url = wpcc_link_conversion_auto( home_url( '/' ) );
		$buffer = preg_replace( '|(<a\s(?!class="wpcc_link")[^<>]*?href=([\'"]))' . preg_quote( esc_url( home_url( '' ) ), '|' ) . '/?(\2[^<>]*?>)|', '\\1' . esc_url( $wpcc_home_url ) . '\\3', $buffer );
	}
	return zhconversion2( $buffer ) . "\n" . '<!-- WP WP Chinese Converter Full Page Converted. Target Lang: ' . $wpcc_target_lang . ' -->';
}

/**
 * 将注释标记包裹的区域转换为持久性 data 包裹，避免被HTML压缩器移除注释
 */
function wpcc_wrap_nc_markers( $content ) {
	if ( empty( $content ) || strpos( $content, 'wpc' ) === false ) {
		return $content;
	}
	$pattern = '/<!--wpc(?:c|s)_NC([a-zA-Z0-9]*)_START-->([\\s\\S]*?)<!--wpc(?:c|s)_NC\1_END-->/i';
	return preg_replace_callback( $pattern, function( $m ) {
		$inner = $m[2];
		return '<span data-wpcc-no-conversion="true">' . $inner . '</span>';
	}, $content );
}

/**
 * 过滤器 - 不转换指定标签内容
 */
function wpcc_no_conversion_filter( $str ) {
	if ( ! is_string( $str ) || '' === $str ) {
		return $str;
	}

	global $wpcc_options;
	$opts = is_array( $wpcc_options ) ? $wpcc_options : array();
	if ( empty( $opts ) && class_exists( 'WPCC_Config', false ) ) {
		$opts = WPCC_Config::get_instance()->get_all_options();
	}

	$query = '';

	if ( ! empty( $opts['wpcc_no_conversion_ja'] ) ) {
		$query .= '*[lang="ja"]';
	}

	if ( ! empty( $opts['wpcc_no_conversion_tag'] ) ) {
		if ( '' !== $query ) {
			$query .= ',';
		}
		$tag_rule = trim( (string) $opts['wpcc_no_conversion_tag'] );
		if ( preg_match( '/^[a-z1-9|]+$/', $tag_rule ) ) {
			$query .= str_replace( '|', ',', $tag_rule );
		} else {
			$query .= $tag_rule;
		}
	}

	if ( '' === $query ) {
		return $str;
	}

	if ( ! function_exists( 'str_get_html' ) ) {
		require_once __DIR__ . '/simple_html_dom.php';
	}

	$html = str_get_html( $str, true, true, DEFAULT_TARGET_CHARSET, false );
	if ( false === $html ) {
		return $str;
	}

	$elements = $html->find( $query );
	if ( ! is_array( $elements ) || count( $elements ) === 0 ) {
		return $str;
	}

	$wrapped = array();
	foreach ( $elements as $element ) {
		$ancestor = $element->parent();
		$nested   = false;
		while ( $ancestor ) {
			if ( in_array( $ancestor, $wrapped, true ) ) {
				$nested = true;
				break;
			}
			$ancestor = $ancestor->parent();
		}
		if ( $nested ) {
			continue;
		}
		$wrapped[]          = $element;
		$id                 = wpcc_id();
		$element->innertext = '<!--wpcc_NC' . $id . '_START-->' . $element->innertext . '<!--wpcc_NC' . $id . '_END-->';
	}

	return (string) $html;
}

/**
 * 获取唯一ID
 */
function wpcc_id() {
	global $_wpcc_id;
	if ( ! is_int( $_wpcc_id ) ) {
		$_wpcc_id = 0;
	}
	return $_wpcc_id++;
}



/**
 * 正确链接标签
 */
function wpcc_rel_canonical() {
	if ( ! is_singular() ) {
		return;
	}
	global $wp_the_query;
	if ( ! $id = $wp_the_query->get_queried_object_id() ) {
		return;
	}
	$link = wpcc_cancel_link_conversion( get_permalink( $id ) );
	printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $link ) );
}

/**
 * body class 过滤器
 */
function wpcc_body_class( $classes ) {
	global $wpcc_target_lang;
	$classes[] = $wpcc_target_lang ? $wpcc_target_lang : "zh";
	return $classes;
}

/**
 * 语言属性过滤器
 */
function wpcc_locale( $output, $doctype = 'html' ) {
	global $wpcc_target_lang, $wpcc_langs, $wp;

	wpcc_init_languages();

	$lang = get_bloginfo( 'language' );

	// 仅在“确实处于变体页面”时才覆盖 <html lang>
	$variant_from_query = '';
	if ( isset( $wp->query_vars['variant'] ) ) {
		$variant_from_query = sanitize_text_field( $wp->query_vars['variant'] );
	}
	$variant_from_path = '';
	$path = isset( $wp->request ) ? $wp->request : '';
	if ( $path && preg_match( '/^(zh-cn|zh-tw|zh-hk|zh-hans|zh-hant|zh-sg|zh|zh-reset)\b/i', $path, $m ) ) {
		$variant_from_path = strtolower( $m[1] );
	}
	$is_variant_request = ( $variant_from_query !== '' ) || ( $variant_from_path !== '' );

	if (
		$wpcc_target_lang &&
		$is_variant_request &&
		strpos( $lang, 'zh-' ) === 0 &&
		isset( $wpcc_langs[ $wpcc_target_lang ] ) &&
		isset( $wpcc_langs[ $wpcc_target_lang ][3] )
	) {
		$lang = $wpcc_langs[ $wpcc_target_lang ][3];
		$output = preg_replace( '/lang=\"[^\"]+\"/', "lang=\"{$lang}\"", $output );
	}
	return $output;
}

/**
 * 处理不转换内容区块
 */
function wpcc_render_no_conversion_block( $block_content, $block ) {
	if ( isset( $block['blockName'] ) && $block['blockName'] === 'wpcc/no-conversion' ) {
		$unique_id = uniqid();
		return '<!--wpcc_NC' . $unique_id . '_START-->' . $block_content . '<!--wpcc_NC' . $unique_id . '_END-->';
	}

	return $block_content;
}

/**
 * 初始化模块
 */
function wpcc_init_modules() {
	$module_manager = WPCC_Module_Manager::get_instance();

	$module_manager->register_module( 'WPCC_Cache_Addon', dirname( __FILE__ ) . '/../modules/wpcc-cache-addon.php' );
	// $module_manager->register_module( 'WPCC_Network', dirname( __FILE__ ) . '/../modules/wpcc-network.php' ); // 已被新的网络设置模块替代
	$module_manager->register_module( 'WPCC_Rest_Api', dirname( __FILE__ ) . '/../modules/wpcc-rest-api.php' );
	$module_manager->register_module( 'WPCC_Modern_Cache', dirname( __FILE__ ) . '/../modules/wpcc-modern-cache.php' );
	$module_manager->register_module( 'WPCC_SEO_Enhancement', dirname( __FILE__ ) . '/../modules/wpcc-seo-enhancement.php' );

	$module_manager->auto_discover_modules();
}

/**
 * 获取语言属性
 */
function variant_attribute( $default = "zh", $variant = false ) {
	global $wpcc_langs;

	wpcc_init_languages();

	if ( ! $variant ) {
		$variant = $GLOBALS['wpcc_target_lang'];
	}
	if ( ! $variant ) {
		return $default;
	}

	if ( !isset( $wpcc_langs[ $variant ] ) || !isset( $wpcc_langs[ $variant ][3] ) ) {
		return $default;
	}

	return $wpcc_langs[ $variant ][3];
}

/**
 * 获取当前语言代码
 */
function variant( $default = false ) {
	global $wpcc_target_lang;
	if ( ! $wpcc_target_lang ) {
		return $default;
	}
	return $wpcc_target_lang;
}

// 注册钩子
