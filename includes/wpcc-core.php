<?php

/**
 * WP Chinese Converter - Core Functions
 *
 * 包含所有前台转换相关功能
 *
 * @package WPChineseConverter
 * @version 1.4
 */

// 防止直接访问
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// 全局变量初始化
$wpcc_langs = array();

// 短代码：提供 [wpcc_nc]...[/wpcc_nc] 与 [wpcs_nc]...[/wpcs_nc]，在编辑器无法保留注释时作为稳健的占位
add_shortcode( 'wpcc_nc', function( $atts, $content = '' ) {
    return '<span data-wpcc-no-conversion="true">' . $content . '</span>';
} );
add_shortcode( 'wpcs_nc', function( $atts, $content = '' ) {
    return '<span data-wpcc-no-conversion="true">' . $content . '</span>';
} );


require_once __DIR__ . '/core/wpcc-core-routing.php';
require_once __DIR__ . '/core/wpcc-core-links.php';
require_once __DIR__ . '/core/wpcc-core-conversion.php';
require_once __DIR__ . '/core/wpcc-core-widgets-search.php';
require_once __DIR__ . '/core/wpcc-core-output.php';

add_shortcode( 'wp-chinese-converter', 'wp_chinese_converter_shortcode' );
add_filter( "body_class", "wpcc_body_class" );
add_filter( 'language_attributes', 'wpcc_locale' );

// 兜底层兜底：在未启用新内核时，显式将根级变体规则置于顶端，避免 /zh-xx/ 404
if ( ! class_exists( 'WPCC_Main' ) ) {
    add_action( 'init', function() {
        global $wpcc_options;
        if ( empty( $wpcc_options ) || empty( $wpcc_options['wpcc_use_permalink'] ) ) {
            return;
        }
        $enabled = isset( $wpcc_options['wpcc_used_langs'] ) && is_array( $wpcc_options['wpcc_used_langs'] ) ? $wpcc_options['wpcc_used_langs'] : [];
        if ( empty( $enabled ) ) {
            return;
        }
        $reg = implode( '|', array_map( 'preg_quote', $enabled ) );
        if ( function_exists( 'add_rewrite_rule' ) ) {
            // 多次尝试添加规则，确保优先级
            add_rewrite_rule( '^(' . $reg . '|zh|zh-reset)/?$', 'index.php?variant=$matches[1]', 'top' );
            
            // 添加钩子确保规则被正确处理
            add_filter( 'rewrite_rules_array', function( $rules ) use ( $reg ) {
                $new_rules = [];
                $root_rule = '^(' . $reg . '|zh|zh-reset)/?$';
                $new_rules[ $root_rule ] = 'index.php?variant=$matches[1]';
                return array_merge( $new_rules, $rules );
            }, 1 ); // 最高优先级
        }
    }, 1 );
}

// 初始化小部件
if ( ! empty( $wpcc_options ) && is_array( $wpcc_options ) && is_array( $wpcc_options['wpcc_used_langs'] ) ) {
	add_action( 'widgets_init', function () {
		register_widget( 'wpcc_Widget' );
	}, 1 );
}