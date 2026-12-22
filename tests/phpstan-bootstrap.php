<?php

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
defined( 'wpcc_VERSION' ) || define( 'wpcc_VERSION', 'test' );
defined( 'wpcc_DIR_URL' ) || define( 'wpcc_DIR_URL', 'https://example.test/wp-content/plugins/wpcc/' );
defined( 'COOKIEHASH' ) || define( 'COOKIEHASH', 'test' );
defined( 'COOKIEPATH' ) || define( 'COOKIEPATH', '/' );
defined( 'COOKIE_DOMAIN' ) || define( 'COOKIE_DOMAIN', '' );
require_once dirname( __DIR__ ) . '/includes/core/interface-module.php';
require_once dirname( __DIR__ ) . '/includes/core/abstract-module.php';
require_once dirname( __DIR__ ) . '/includes/core/interface-converter.php';

if ( ! function_exists( 'wpcc_mobile_exist' ) ) {
	function wpcc_mobile_exist( $name ) {
		return is_string( $name );
	}
}

// The bundled simple_html_dom implementation is excluded from analysis because
// it is third-party legacy code; declare the only first-party entry point used.
if ( ! function_exists( 'str_get_html' ) ) {
	function str_get_html( $str, $lowercase = true, $forceTagsClosed = true, $target_charset = DEFAULT_TARGET_CHARSET, $stripRN = true ) {
		return false;
	}
}

if ( ! defined( 'DEFAULT_TARGET_CHARSET' ) ) { define( 'DEFAULT_TARGET_CHARSET', 'UTF-8' ); }

if ( ! function_exists( 'wp_register_ability_category' ) ) {
	function wp_register_ability_category( string $slug, array $args = array() ) {
		unset( $slug, $args );
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability_category' ) ) {
	function wp_has_ability_category( string $slug ): bool {
		unset( $slug );
		return false;
	}
}
if ( ! function_exists( 'wp_register_ability' ) ) {
	function wp_register_ability( string $name, array $args = array() ) {
		unset( $name, $args );
		return true;
	}
}
if ( ! function_exists( 'wp_has_ability' ) ) {
	function wp_has_ability( string $name ): bool {
		unset( $name );
		return false;
	}
}
