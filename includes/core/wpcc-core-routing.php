<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 初始化语言配置
 * 使用中心化的语言配置管理
 */
function wpcc_init_languages(): void {
	global $wpcc_langs;

	if ( empty( $wpcc_langs ) ) {
		// 使用中心化的语言配置
		$wpcc_langs = WPCC_Language_Config::get_all_languages();
	}
}

/**
 * 插件核心初始化
 */
function wpcc_init() {
	// 当新版核心 WPCC_Main 存在时，完全交由新内核处理
	if ( class_exists( 'WPCC_Main' ) ) {
		return;
	}
	global $wpcc_options, $wp_rewrite;

	if ( isset( $wpcc_options['wpcc_use_permalink'] ) && $wpcc_options['wpcc_use_permalink'] != 0 && empty( $wp_rewrite->permalink_structure ) ) {
		$wpcc_options['wpcc_use_permalink'] = 0;
		update_wpcc_option( 'wpcc_options', $wpcc_options );
	}

	if ( $wpcc_options['wpcc_use_permalink'] != 0 ) {
		add_filter( 'rewrite_rules_array', 'wpcc_rewrite_rules' );
	}

	// 处理评论提交的转换
	$php_self = isset( $_SERVER['PHP_SELF'] ) ? sanitize_text_field( wp_unslash( $_SERVER['PHP_SELF'] ) ) : '';
	$request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
	
	if ( ( $php_self && ( strpos( $php_self, 'wp-comments-post.php' ) !== false
	       || strpos( $php_self, 'ajax-comments.php' ) !== false
	       || strpos( $php_self, 'comments-ajax.php' ) !== false )
	     ) &&
	     $request_method === 'POST' &&
	     isset( $_POST['variant'] ) && ! empty( $_POST['variant'] )
	) {
		$variant = sanitize_text_field( wp_unslash( $_POST['variant'] ) );
		if ( in_array( $variant, $wpcc_options['wpcc_used_langs'], true ) ) {
			global $wpcc_target_lang;
			$wpcc_target_lang = $variant;
			wpcc_do_conversion();
			return;
		}
	}

	// 修复首页显示Page时的问题
	if ( 'page' == get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
		add_action( 'parse_query', 'wpcc_parse_query_fix' );
	}

	add_action( 'parse_request', 'wpcc_parse_query' );
	add_action( 'template_redirect', 'wpcc_template_redirect', -100 );
	add_action( 'init', function() {
		wpcc_init_languages();
		wpcc_init_modules();
	}, 1 );

	add_filter( 'render_block', 'wpcc_render_no_conversion_block', 5, 2 );
}

/**
 * 向WordPress查询变量中添加variant参数
 */
function wpcc_insert_query_vars( $vars ) {
	array_push( $vars, 'variant' );
	return $vars;
}

/**
 * 修复首页显示Page时繁简转换页的问题
 */
function wpcc_parse_query_fix( $this_WP_Query ) {
	$qv = &$this_WP_Query->query_vars;

	if ( $this_WP_Query->is_home && 'page' == get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
		$_query = wp_parse_args( $this_WP_Query->query );
		if ( isset( $_query['pagename'] ) && '' == $_query['pagename'] ) {
			unset( $_query['pagename'] );
		}
		if ( empty( $_query ) || ! array_diff( array_keys( $_query ), array(
				'preview', 'page', 'paged', 'cpage', 'variant'
			) ) ) {
			$this_WP_Query->is_page = true;
			$this_WP_Query->is_home = false;
			$qv['page_id'] = get_option( 'page_on_front' );
			if ( ! empty( $qv['paged'] ) ) {
				$qv['page'] = $qv['paged'];
				unset( $qv['paged'] );
			}
		}
	}

	// 其他查询修复逻辑...
	return $this_WP_Query;
}

/**
 * 解析当前请求，获取目标语言
 */
function wpcc_parse_query( $query ) {
	if ( is_robots() ) {
		return;
	}

	global $wpcc_target_lang, $wpcc_redirect_to, $wpcc_noconversion_url, $wpcc_options, $wpcc_direct_conversion_flag;

	// 标记 AJAX/REST/wc-ajax 请求，跳过转换避免干扰 JSON 响应
	$is_ajax = wp_doing_ajax();
	$is_rest = defined('REST_REQUEST') && REST_REQUEST;
	$is_wc_ajax = isset( $_REQUEST['wc-ajax'] ) && is_string( $_REQUEST['wc-ajax'] ) && '' !== sanitize_key( wp_unslash( $_REQUEST['wc-ajax'] ) );
	$wpcc_direct_conversion_flag = (bool) ( $is_ajax || $is_rest || $is_wc_ajax );

	if ( ! is_404() ) {
		$wpcc_noconversion_url = wpcc_get_noconversion_url();
	} else {
		$wpcc_noconversion_url = get_option( 'home' ) . '/';
		$wpcc_target_lang = false;
		return;
	}

	$request_lang = isset( $query->query_vars['variant'] ) ? sanitize_text_field( $query->query_vars['variant'] ) : '';
	$cookie_lang = isset( $_COOKIE[ 'wpcc_variant_' . COOKIEHASH ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ 'wpcc_variant_' . COOKIEHASH ] ) ) : '';

	if ( $request_lang && in_array( $request_lang, $wpcc_options['wpcc_used_langs'], true ) ) {
		$wpcc_target_lang = $request_lang;
	} else {
		$wpcc_target_lang = false;
	}

	// 处理重定向逻辑
	if ( ! $wpcc_target_lang ) {
		if ( $request_lang == 'zh' && ! is_admin() ) {
			if ( $wpcc_options['wpcc_use_cookie_variant'] != 0 ) {
				setcookie( 'wpcc_variant_' . COOKIEHASH, 'zh', [
					'expires'  => time() + 30000000,
					'path'     => COOKIEPATH,
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				] );
			} else {
				setcookie( 'wpcc_is_redirect_' . COOKIEHASH, '1', [
					'expires'  => 0,
					'path'     => COOKIEPATH,
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				] );
			}
			header( 'Location: ' . $wpcc_noconversion_url );
			die();
		}

		// Cookie和浏览器语言检测逻辑...
	}

	// 搜索转换逻辑
	if ( $wpcc_options['wpcc_search_conversion'] == 2 ||
	     ( $wpcc_target_lang && $wpcc_options['wpcc_search_conversion'] == 1 )
	) {
		wpcc_apply_filter_search_rule();
	}

	// 设置Cookie
	if ( $wpcc_target_lang && $wpcc_options['wpcc_use_cookie_variant'] != 0 && $cookie_lang != $wpcc_target_lang ) {
		setcookie( 'wpcc_variant_' . COOKIEHASH, $wpcc_target_lang, [
			'expires'  => time() + 30000000,
			'path'     => COOKIEPATH,
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		] );
	}
}

/**
 * 模板重定向处理 - 核心转换逻辑
 */
function wpcc_template_redirect() {
	global $wpcc_noconversion_url, $wpcc_langs_urls, $wpcc_options, $wpcc_target_lang, $wpcc_redirect_to, $wpcc_direct_conversion_flag;

	// 若是 AJAX/REST/wc-ajax 等非 HTML 响应，直接跳过所有转换，避免破坏 JSON/片段
	if ( $wpcc_direct_conversion_flag ) {
		return;
	}

	set_wpcc_langs_urls();

	if ( ! is_404() && $wpcc_redirect_to && ! is_admin() ) {
		setcookie( 'wpcc_is_redirect_' . COOKIEHASH, '1', [
			'expires'  => 0,
			'path'     => COOKIEPATH,
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		] );
		wp_safe_redirect( $wpcc_langs_urls[ $wpcc_redirect_to ], 302 );
	}

	if ( ! $wpcc_target_lang ) {
		return;
	}

	// 添加评论表单语言参数
	add_action( 'comment_form', 'wpcc_modify_comment_form' );

	wpcc_do_conversion();
}

/**
 * Add the selected language to comment submissions.
 */
function wpcc_modify_comment_form() {
	global $wpcc_target_lang;
	echo '<input type="hidden" name="variant" value="' . esc_attr( (string) $wpcc_target_lang ) . '" />';
}

