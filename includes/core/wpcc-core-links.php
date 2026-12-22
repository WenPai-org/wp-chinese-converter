<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 设置各语言版本的URL
 */
function set_wpcc_langs_urls() {
	global $wpcc_langs_urls, $wpcc_options, $wpcc_noconversion_url;
	
	if ( ! $wpcc_langs_urls ) {
		$permalinks_enabled = (string) get_option( 'permalink_structure' ) !== '';
		$style = (int) ( $wpcc_options['wpcc_use_permalink'] ?? 0 );
		$style_effective = $permalinks_enabled ? $style : 0;
		
		if ( $wpcc_noconversion_url == get_option( 'home' ) . '/' && $style_effective ) {
			foreach ( $wpcc_options['wpcc_used_langs'] as $value ) {
				$wpcc_langs_urls[ $value ] = trailingslashit( $wpcc_noconversion_url . $value );
			}
		} else {
			foreach ( $wpcc_options['wpcc_used_langs'] as $value ) {
				$wpcc_langs_urls[ $value ] = wpcc_link_conversion( $wpcc_noconversion_url, $value );
			}
		}
	}
}

/**
 * 获取当前页面原始URL
 */
function wpcc_get_noconversion_url() {
	global $wpcc_options;
	$reg = implode( '|', array_map( 'preg_quote', $wpcc_options['wpcc_used_langs'] ) );
	
	$protocol = is_ssl() ? 'https://' : 'http://';
	$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	
	$tmp = trim( strtolower( remove_query_arg( 'variant', $protocol . $host . $uri ) ) );

	if ( preg_match( '/^(.*)\/(' . $reg . '|zh|zh-reset)(\/.*)?$/', $tmp, $matches ) ) {
		$tmp = user_trailingslashit( trailingslashit( $matches[1] ) . ltrim( $matches[3] ?? '', '/' ) );
		if ( $tmp == get_option( 'home' ) ) {
			$tmp .= '/';
		}
	}

	return $tmp;
}

/**
 * 转换链接到指定语言版本
 */
function wpcc_link_conversion( $link, $variant = null ) {
	global $wpcc_options;

	if ( ! is_string( $link ) || '' === $link ) {
		return $link;
	}
	
	static $wpcc_wp_home;
	if ( empty( $wpcc_wp_home ) ) {
		$wpcc_wp_home = home_url();
	}
	
	if ( $variant === null ) {
		$variant = $GLOBALS['wpcc_target_lang'];
	}
	if ( $variant == false ) {
		return $link;
	}
	
	$style = (int) ( $wpcc_options['wpcc_use_permalink'] ?? 0 );
	$permalinks_enabled = (string) get_option( 'permalink_structure' ) !== '';
	
	// Split path and query
	$qpos = strpos( $link, '?' );
	$path = $qpos !== false ? substr( $link, 0, $qpos ) : $link;
	$qs   = $qpos !== false ? substr( $link, $qpos ) : '';
	
	// Detect existing variant in path; if present, strip duplicate query param if any
	$enabled = isset( $wpcc_options['wpcc_used_langs'] ) && is_array( $wpcc_options['wpcc_used_langs'] ) ? $wpcc_options['wpcc_used_langs'] : [];
	$variant_regex = '#/(?:' . implode( '|', array_map( 'preg_quote', $enabled ) ) . '|zh|zh-reset)(/|$)#i';
	$path_only = wp_parse_url( $path, PHP_URL_PATH );
	if ( $path_only === null ) { $path_only = $path; }
	if ( preg_match( $variant_regex, $path_only ) ) {
		if ( $qpos !== false ) {
			$qs = preg_replace( '/([?&])variant=[^&]*(&|$)/', '$1', $qs );
			$qs = rtrim( $qs, '?&' );
			if ( $qs && $qs[0] !== '?' ) { $qs = '?' . ltrim( $qs, '?' ); }
		}
		return $path . $qs;
	}
	
	// 当 WP 未启用固定链接时，强制使用查询参数，避免 /zh-xx/ 404
	if ( ! $permalinks_enabled || $style === 0 ) {
		return add_query_arg( 'variant', $variant, $link );
	}
	
	if ( $style === 1 ) {
		// suffix style
		return user_trailingslashit( trailingslashit( $path ) . $variant ) . $qs;
	}
	
	// prefix style (2)
	if ( is_multisite() && wpcc_mobile_exist( 'network' ) ) {
		$sites = get_sites();
		foreach ( $sites as $site ) {
			if ( '/' == $site->path ) {
				continue;
			}
			$path_seg = str_replace( '/', '', $site->path );
			$sub_url = "$site->domain/$path_seg";
			if ( false !== strpos( $path, $sub_url ) ) {
				return str_replace( $sub_url, "$sub_url/$variant", $path ) . $qs;
			}
		}
	}
	
	return str_replace( $wpcc_wp_home, "$wpcc_wp_home/$variant", $path ) . $qs;
}

/**
 * 修改重写规则
 */
function wpcc_rewrite_rules( $rules ) {
	global $wpcc_options;
	$reg = implode( '|', $wpcc_options['wpcc_used_langs'] );
	$rules2 = array();

	if ( $wpcc_options['wpcc_use_permalink'] == 1 ) {
		foreach ( $rules as $key => $value ) {
			if ( strpos( $key, 'trackback' ) !== false || strpos( $key, 'print' ) !== false || strpos( $value, 'lang=' ) !== false ) {
				continue;
			}
			if ( substr( $key, -3 ) == '/?$' ) {
				if ( ! preg_match_all( '/\$matches\[(\d+)\]/', $value, $matches, PREG_PATTERN_ORDER ) ) {
					continue;
				}
				$number = count( $matches[0] ) + 1;
				$rules2[ substr( $key, 0, -3 ) . '/(' . $reg . '|zh|zh-reset)/?$' ] = $value . '&variant=$matches[' . $number . ']';
			}
		}
	} else {
		foreach ( $rules as $key => $value ) {
			if ( strpos( $key, 'trackback' ) !== false || strpos( $key, 'print' ) !== false || strpos( $value, 'lang=' ) !== false ) {
				continue;
			}
			if ( substr( $key, -3 ) == '/?$' ) {
				$rules2[ '(' . $reg . '|zh|zh-reset)/' . $key ] = preg_replace_callback( '/\$matches\[(\d+)\]/', '_wpcc_permalink_preg_callback', $value ) . '&variant=$matches[1]';
			}
		}
	}

	$rules2[ '^(' . $reg . '|zh|zh-reset)/?$' ] = 'index.php?variant=$matches[1]';
	return array_merge( $rules2, $rules );
}

/**
 * URL重写回调函数
 */
function _wpcc_permalink_preg_callback( $matches ) {
	return '$matches[' . ( intval( $matches[1] ) + 1 ) . ']';
}


/**
 * 修复链接转换
 */
function wpcc_fix_link_conversion( $link ) {
	global $wpcc_options;
	if ( $wpcc_options['wpcc_use_permalink'] == 1 ) {
		if ( $flag = strstr( $link, '#' ) ) {
			$link = substr( $link, 0, - strlen( $flag ) );
		}
		// 动态语言集
		$langs = method_exists( 'WPCC_Language_Config', 'get_valid_language_codes' ) ? WPCC_Language_Config::get_valid_language_codes() : array( 'zh-cn','zh-tw','zh-hk','zh-hans','zh-hant','zh-sg','zh-jp' );
		$reg = implode( '|', array_map( 'preg_quote', $langs ) );
		if ( preg_match( '/^(.*\/)(' . $reg . '|zh|zh-reset)\/(.+)$/', $link, $tmp ) ) {
			return user_trailingslashit( $tmp[1] . trailingslashit( $tmp[3] ) . $tmp[2] ) . $flag;
		}
		return $link . $flag;
	} else if ( $wpcc_options['wpcc_use_permalink'] == 0 ) {
		if ( preg_match( '/^(.*)\?variant=([-a-zA-Z]+)\/(.*)$/', $link, $tmp ) ) {
			return add_query_arg( 'variant', $tmp[2], trailingslashit( $tmp[1] ) . $tmp[3] );
		}
		return $link;
	} else {
		return $link;
	}
}

/**
 * 取消链接转换
 */
function wpcc_cancel_link_conversion( $link ) {
	global $wpcc_options;
	if ( $wpcc_options['wpcc_use_permalink'] ) {
		$langs = method_exists( 'WPCC_Language_Config', 'get_valid_language_codes' ) ? WPCC_Language_Config::get_valid_language_codes() : array( 'zh-cn','zh-tw','zh-hk','zh-hans','zh-hant','zh-sg','zh-jp' );
		$reg = implode( '|', array_map( 'preg_quote', $langs ) );
		if ( preg_match( '/^(.*\/)(' . $reg . '|zh|zh-reset)\/(.+)$/', $link, $tmp ) ) {
			return $tmp[1] . $tmp[3];
		}
		return $link;
	} else {
		if ( preg_match( '/^(.*)\?variant=[-a-zA-Z]+\/(.*)$/', $link, $tmp ) ) {
			return trailingslashit( $tmp[1] ) . $tmp[2];
		}
		return $link;
	}
}

/**
 * 修复分页链接
 */
function wpcc_pagenum_link_fix( $link ) {
	global $wpcc_target_lang, $wpcc_options;
	global $paged;
	
	// 检查配置是否存在
	if ( ! is_array( $wpcc_options ) || ! isset( $wpcc_options['wpcc_use_permalink'] ) || $wpcc_options['wpcc_use_permalink'] != 1 ) {
		return $link;
	}

	if ( preg_match( '/^(.*)\/page\/\d+\/' . $wpcc_target_lang . '\/page\/(\d+)\/?$/', $link, $tmp ) ||
	     preg_match( '/^(.*)\/' . $wpcc_target_lang . '\/page\/(\d+)\/?$/', $link, $tmp ) ) {
		return user_trailingslashit( $tmp[1] . '/page/' . $tmp[2] . '/' . $wpcc_target_lang );
	} else if ( preg_match( '/^(.*)\/page\/(\d+)\/' . $wpcc_target_lang . '\/?$/', $link, $tmp ) && $tmp[2] == 2 && $paged == 2 ) {
		if ( $tmp[1] == get_option( 'home' ) ) {
			return $tmp[1] . '/' . $wpcc_target_lang . '/';
		}
		return user_trailingslashit( $tmp[1] . '/' . $wpcc_target_lang );
	}
	return $link;
}

/**
 * 取消错误重定向
 */
function wpcc_cancel_incorrect_redirect( $redirect_to, $redirect_from ) {
	global $wp_rewrite;
	// 动态语言集
	$langs = method_exists( 'WPCC_Language_Config', 'get_valid_language_codes' ) ? WPCC_Language_Config::get_valid_language_codes() : array( 'zh-cn','zh-tw','zh-hk','zh-hans','zh-hant','zh-sg','zh-jp' );
	$reg = implode( '|', array_map( 'preg_quote', $langs ) );
	if ( preg_match( '/^.*\/(?:' . $reg . '|zh|zh-reset)\/? .+$/x', $redirect_to ) ) {
		if ( ( $wp_rewrite->use_trailing_slashes && substr( $redirect_from, - 1 ) != '/' ) ||
		     ( ! $wp_rewrite->use_trailing_slashes && substr( $redirect_from, - 1 ) == '/' )
		) {
			return user_trailingslashit( $redirect_from );
		}
		return false;
	}
	return $redirect_to;
}

/**
 * 自动转换链接
 */
function wpcc_link_conversion_auto( $link, $variant = null ) {
	global $wpcc_target_lang, $wpcc_direct_conversion_flag, $wpcc_options;

	if ( $link == home_url( '' ) ) {
		$link .= '/';
	}
	if ( ! $wpcc_target_lang || $wpcc_direct_conversion_flag ) {
		return $link;
	} else {
		if ( $link == home_url( '/' ) && ! empty( $wpcc_options['wpcc_use_permalink'] ) ) {
			return trailingslashit( wpcc_link_conversion( $link ) );
		}
		return wpcc_link_conversion( $link );
	}
}

