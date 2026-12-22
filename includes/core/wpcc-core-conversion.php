<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 核心转换函数
 */
function zhconversion( ?string $str, ?string $variant = null ): string {
	global $wpcc_options, $wpcc_langs;
	wpcc_init_languages();

	if ( $str === null || $str === '' ) {
		return $str;
	}

	if ( $variant === null ) {
		$variant = $GLOBALS['wpcc_target_lang'];
	}

	if ( $variant == false ) {
		return $str;
	}

	if ( !isset( $wpcc_langs[ $variant ] ) ) {
		return $str;
	}

	$converter = WPCC_Converter_Factory::get_converter();
	$engine = $converter->get_engine_name();

	// 检查与当前转换引擎绑定的缓存，避免切换引擎后复用旧结果。
	$cached_result = WPCC_Conversion_Cache::get_cached_conversion( $str, $variant, $engine );
	if ( $cached_result !== null ) {
		return $cached_result;
	}

	return WPCC_Exception_Handler::safe_execute(
		function() use ( $str, $variant, $converter, $engine ) {
			$result = $converter->convert( $str, $variant );
			
			// 将结果存入缓存
			if ( $result !== $str ) { // 只缓存真正有变化的转换
				WPCC_Conversion_Cache::set_cached_conversion( $str, $variant, $result, $engine );
			}
			
			return $result;
		},
		$str, // 降级值：返回原文本
		"zhconversion_{$variant}"
	);
}

/**
 * 带排除标记的转换函数
 */
function zhconversion2( $str, $variant = null ) {
	global $wpcc_options, $wpcc_langs;

	wpcc_init_languages();

	if ( $variant === null ) {
		$variant = $GLOBALS['wpcc_target_lang'];
	}
	if ( $variant == false ) {
		return $str;
	}

	if ( !isset( $wpcc_langs[ $variant ] ) || !isset( $wpcc_langs[ $variant ][0] ) || !is_callable( $wpcc_langs[ $variant ][0] ) ) {
		return $str;
	}

	// 兜底：如未加保护标记，则在转换前为“不转换内容”区块添加保护标记
	$str = wpcc_protect_no_conversion_blocks( $str );

	return limit_zhconversion( $str, $wpcc_langs[ $variant ][0] );
}

/**
 * 各种特定语言的转换函数
 */
function zhconversion_hant( ?string $str ): string {
	if ( $str === null || $str === '' ) {
		return $str ?? '';
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-hant' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_hant Error: ' . $e->getMessage() );
		return $str;
	}
}

function zhconversion_hans( $str ) {
	if ( $str === null || $str === '' ) {
		return $str;
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-hans' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_hans Error: ' . $e->getMessage() );
		return $str;
	}
}

function zhconversion_cn( $str ) {
	if ( $str === null || $str === '' ) {
		return $str;
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-cn' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_cn Error: ' . $e->getMessage() );
		return $str;
	}
}

function zhconversion_tw( $str ) {
	if ( $str === null || $str === '' ) {
		return $str;
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-tw' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_tw Error: ' . $e->getMessage() );
		return $str;
	}
}

function zhconversion_jp( $str ) {
	if ( $str === null || $str === '' ) {
		return $str;
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-jp' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_jp Error: ' . $e->getMessage() );
		return $str;
	}
}

function zhconversion_hk( $str ) {
	if ( $str === null || $str === '' ) {
		return $str;
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-hk' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_hk Error: ' . $e->getMessage() );
		return $str;
	}
}

function zhconversion_sg( $str ) {
	if ( $str === null || $str === '' ) {
		return $str;
	}
	try {
		$converter = WPCC_Converter_Factory::get_converter();
		return $converter->convert( $str, 'zh-sg' );
	} catch ( Exception $e ) {
		error_log( 'WPCC zhconversion_sg Error: ' . $e->getMessage() );
		return $str;
	}
}

/**
 * 递归转换数组
 */
function zhconversion_deep( $value ) {
	$value = is_array( $value ) ? array_map( 'zhconversion_deep', $value ) : zhconversion( $value );
	return $value;
}

/**
 * 兜底保护 - 为“不转换内容”区块添加注释标记
 */
function wpcc_protect_no_conversion_blocks( $str ) {
	// 若内容中不存在可识别的不转换占位（data 属性或指定类），则无需处理
	$has_data_attr = preg_match( '/data-wpcc-no-conversion=("|\')true\1/i', $str );
	$has_nc_class = preg_match( '/wpcc-no-conversion-(content|wrapper)/i', $str );
	if ( ! $has_data_attr && ! $has_nc_class ) {
		return $str;
	}
	
	$wrap_whole_callback = function( $matches ) {
		$id = wpcc_id();
		return '<!--wpcc_NC' . $id . '_START-->' . $matches[0] . '<!--wpcc_NC' . $id . '_END-->';
	};
	
	$wrap_inner_callback = function( $matches ) {
		$id = wpcc_id();
		$open = $matches[1];
		$inner = $matches[2];
		$close = $matches[3];
		return $open . '<!--wpcc_NC' . $id . '_START-->' . $inner . '<!--wpcc_NC' . $id . '_END-->' . $close;
	};
	
	// 优先：包裹 .wpcc-no-conversion-content 内部
	$str = preg_replace_callback( '/(<div[^>]*class="[^"]*wpcc-no-conversion-content[^"]*"[^>]*>)([\s\S]*?)(<\/div>)/i', $wrap_inner_callback, $str );
	// 兜底：包裹外层 wrapper 或 data 属性
	$str = preg_replace_callback( '/<div[^>]*class="[^"]*wpcc-no-conversion-wrapper[^"]*"[^>]*>[\s\S]*?<\/div>/i', $wrap_whole_callback, $str );
	$str = preg_replace_callback( '/<[^>]*data-wpcc-no-conversion="true"[^>]*>[\s\S]*?<\/[a-zA-Z0-9]+>/i', $wrap_whole_callback, $str );
	
	return $str;
}

/**
 * 有限转换函数 - 不转换指定标签内的内容
 */

function limit_zhconversion( $str, $function ) {
if ( $m = preg_split( '/(<!--wpc(?:c|s)_NC([a-zA-Z0-9]*)_START-->)(.*?)(<!--wpc(?:c|s)_NC\2_END-->)/s', $str, - 1, PREG_SPLIT_DELIM_CAPTURE ) ) {
		$r = '';
		$count = 0;
		foreach ( $m as $v ) {
			$count ++;
			if ( $count % 5 == 1 ) {
				$r .= $function ( $v );
			} else if ( $count % 5 == 4 ) {
				$r .= $v;
			}
		}
		return $r;
	} else {
		return $function( $str );
	}
}

/**
 * 转换到多种语言并返回数组
 */
function zhconversion_all( $str, $langs = array( 'zh-tw', 'zh-cn', 'zh-hk', 'zh-sg', 'zh-hans', 'zh-hant' ) ) {
	global $wpcc_langs;
	$return = array();
	foreach ( $langs as $value ) {
		if ( ! isset( $wpcc_langs[ $value ] ) ) {
			continue;
		}
		$tmp = $wpcc_langs[ $value ][0] ( $str );
		if ( $tmp != $str ) {
			$return[] = $tmp;
		}
	}
	return array_unique( $return );
}


/**
 * 载入转换表
 */
function wpcc_load_conversion_table() {
	global $wpcc_options;
	if ( ! empty( $wpcc_options['wpcc_no_conversion_ja'] ) || ! empty( $wpcc_options['wpcc_no_conversion_tag'] ) ) {
		if ( ! function_exists( 'str_get_html' ) ) {
			require_once __DIR__ . '/simple_html_dom.php';
		}
	}

	global $zh2Hans;
	if ( $zh2Hans == false ) {
		global $zh2Hant, $zh2TW, $zh2CN, $zh2SG, $zh2HK;
		require_once __DIR__ . '/ZhConversion.php';
		if ( file_exists( WP_CONTENT_DIR . '/extra_zhconversion.php' ) ) {
			require_once( WP_CONTENT_DIR . '/extra_zhconversion.php' );
		}
	}
}

