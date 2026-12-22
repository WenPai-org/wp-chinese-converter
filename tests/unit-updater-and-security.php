<?php
/**
 * 离线单元测试：WPCC_Updater（云桥更新器）、wpcc_is_available() 探针与 wpcc_debug() 管理员守卫。
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', true );
}
if ( ! defined( 'wpcc_VERSION' ) ) {
	define( 'wpcc_VERSION', '1.5.2' );
}
if ( ! defined( 'wpcc_DIR_URL' ) ) {
	define( 'wpcc_DIR_URL', '/wp-content/plugins/wp-chinese-converter/' );
}

$GLOBALS['wpcc_test_filters']  = array();
$GLOBALS['wpcc_test_override'] = array();
$GLOBALS['wpcc_test_is_admin'] = false;

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		/** @var string */
		public $code;
		/** @var string */
		public $message;

		public function __construct( string $code = '', string $message = '' ) {
			$this->code    = $code;
			$this->message = $message;
		}
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( $thing ): bool {
		return $thing instanceof WP_Error;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( string $hook, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		$GLOBALS['wpcc_test_filters'][ $hook ][] = array(
			'callback' => $callback,
			'priority' => $priority,
			'args'     => $accepted_args,
		);
		return true;
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( string $hook, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
		return add_filter( $hook, $callback, $priority, $accepted_args );
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( string $hook, $value, ...$args ) {
		unset( $args );
		if ( array_key_exists( $hook, $GLOBALS['wpcc_test_override'] ) ) {
			return $GLOBALS['wpcc_test_override'][ $hook ];
		}
		return $value;
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( string $cap ): bool {
		return $cap === 'manage_options' && ! empty( $GLOBALS['wpcc_test_is_admin'] );
	}
}

if ( ! function_exists( 'is_multisite' ) ) {
	function is_multisite(): bool {
		return false;
	}
}

if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ): string {
		return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ): string {
		return (string) $url;
	}
}

if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ): string {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ): string {
		return trim( strip_tags( (string) $str ) );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( $data, int $options = 0 ): string {
		$encoded = json_encode( $data, $options );
		return is_string( $encoded ) ? $encoded : '';
	}
}

if ( ! function_exists( 'get_category_feed_link' ) ) {
	function get_category_feed_link( int $cat_id ): string {
		return 'https://wenpai.org/cat/' . $cat_id . '/feed/';
	}
}

if ( ! function_exists( 'get_search_feed_link' ) ) {
	function get_search_feed_link( string $q ): string {
		return 'https://wenpai.org/?s=' . rawurlencode( $q ) . '&feed=rss2';
	}
}

require_once dirname( __DIR__ ) . '/includes/class-wpcc-updater.php';
require_once dirname( __DIR__ ) . '/includes/wpcc-admin.php';

$failed = 0;
$assert = static function ( bool $cond, string $label ) use ( &$failed ): void {
	if ( $cond ) {
		echo "ok  {$label}\n";
	} else {
		$failed++;
		fwrite( STDERR, "FAIL {$label}\n" );
	}
};

// 1. 钩子注册与集中更新让位
$GLOBALS['wpcc_test_filters']  = array();
$GLOBALS['wpcc_test_override'] = array();
new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): array {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => '{}',
		);
	}
);
$assert(
	isset( $GLOBALS['wpcc_test_filters']['update_plugins_updates.wenpai.net'] ),
	'registers update_plugins_updates.wenpai.net filter'
);
$assert(
	isset( $GLOBALS['wpcc_test_filters']['plugins_api'] ),
	'registers plugins_api filter'
);

$GLOBALS['wpcc_test_filters']  = array();
$GLOBALS['wpcc_test_override'] = array( 'wpcc_updater_override' => true );
new WPCC_Updater( 'wp-chinese-converter/wp-chinese-converter.php', '1.5.2' );
$assert(
	! isset( $GLOBALS['wpcc_test_filters']['update_plugins_updates.wenpai.net'] ),
	'yields hook registration when wpcc_updater_override is true'
);

$GLOBALS['wpcc_test_filters']  = array();
$GLOBALS['wpcc_test_override'] = array( 'wenpai_updater_override' => true );
new WPCC_Updater( 'wp-chinese-converter/wp-chinese-converter.php', '1.5.2' );
$assert(
	! isset( $GLOBALS['wpcc_test_filters']['update_plugins_updates.wenpai.net'] ),
	'yields hook registration when wenpai_updater_override is true'
);
$GLOBALS['wpcc_test_override'] = array();

// 2. 新版本返回更新对象，剥离损坏 svg
$captured_url = '';
$updater_new  = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function ( string $url, array $args, bool $is_post ) use ( &$captured_url ): array {
		unset( $args );
		$captured_url = ( $is_post ? 'POST ' : 'GET ' ) . $url;
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => json_encode(
				array(
					'plugins' => array(
						'wp-chinese-converter/wp-chinese-converter.php' => array(
							'id'           => 'updates.wenpai.net/wp-chinese-converter',
							'slug'         => 'wp-chinese-converter',
							'version'      => '1.5.3',
							'url'          => 'https://wpcy.com/chinese-converter',
							'package'      => 'https://updates.wenpai.net/download/wp-chinese-converter-1.5.3.zip',
							'icons'        => array(
								'svg' => 'https://updates.wenpai.net/assets/icon.svg',
								'2x'  => 'https://updates.wenpai.net/assets/icon-256x256.png',
							),
							'tested'       => '7.2',
							'requires_php' => '8.1',
						),
					),
				)
			),
		);
	}
);
$res = $updater_new->check_update( false, array(), 'wp-chinese-converter/wp-chinese-converter.php', array( 'zh_CN' ) );
$assert( $captured_url === 'POST https://updates.wenpai.net/api/v1/update-check', 'requests updates.wenpai.net update-check' );
$assert( is_object( $res ) && $res->new_version === '1.5.3', 'newer version returns update object' );
$assert( is_object( $res ) && ! isset( $res->icons['svg'] ) && isset( $res->icons['2x'] ), 'strips broken svg icon while preserving png' );

// 3. 同版本与低版本透传
$updater_same = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): array {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => json_encode( array( 'plugins' => array( 'wp-chinese-converter/wp-chinese-converter.php' => array( 'version' => '1.5.2' ) ) ) ),
		);
	}
);
$assert( $updater_same->check_update( false, array(), 'wp-chinese-converter/wp-chinese-converter.php', array() ) === false, 'same version returns original $update' );

$updater_older = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): array {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => json_encode( array( 'plugins' => array( 'wp-chinese-converter/wp-chinese-converter.php' => array( 'version' => '1.5.1' ) ) ) ),
		);
	}
);
$assert( $updater_older->check_update( false, array(), 'wp-chinese-converter/wp-chinese-converter.php', array() ) === false, 'lower version returns original $update' );

// 4. 非本插件 basename 直接透传且不发 HTTP
$remote_called = false;
$updater_other = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function () use ( &$remote_called ): array {
		$remote_called = true;
		return array( 'response' => array( 'code' => 200 ), 'body' => '{}' );
	}
);
$sentinel = array( 'untouched' => true );
$assert(
	$updater_other->check_update( $sentinel, array(), 'other/other.php', array() ) === $sentinel && $remote_called === false,
	'unrelated plugin basename passes through without HTTP'
);

// 5. WP_Error / HTTP 500 / 坏 JSON 静默降级
$updater_wperr = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): WP_Error {
		return new WP_Error( 'http_request_failed', 'timeout' );
	}
);
$assert( $updater_wperr->check_update( false, array(), 'wp-chinese-converter/wp-chinese-converter.php', array() ) === false, 'WP_Error degrades silently' );

$updater_500 = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): array {
		return array( 'response' => array( 'code' => 500 ), 'body' => 'err' );
	}
);
$assert( $updater_500->check_update( false, array(), 'wp-chinese-converter/wp-chinese-converter.php', array() ) === false, 'HTTP 500 degrades silently' );

$updater_bad_json = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): array {
		return array( 'response' => array( 'code' => 200 ), 'body' => '{broken' );
	}
);
$assert( $updater_bad_json->check_update( false, array(), 'wp-chinese-converter/wp-chinese-converter.php', array() ) === false, 'malformed JSON degrades silently' );

// 6. plugins_api
$updater_info = new WPCC_Updater(
	'wp-chinese-converter/wp-chinese-converter.php',
	'1.5.2',
	static function (): array {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => json_encode(
				array(
					'name'     => 'WP Chinese Converter',
					'slug'     => 'wp-chinese-converter',
					'version'  => '1.5.3',
					'homepage' => 'https://wpcy.com/chinese-converter',
					'tested'   => '7.2',
				)
			),
		);
	}
);
$info = $updater_info->plugin_info( false, 'plugin_information', (object) array( 'slug' => 'wp-chinese-converter' ) );
$assert( is_object( $info ) && $info->slug === 'wp-chinese-converter' && $info->version === '1.5.3', 'plugins_api returns info for wp-chinese-converter' );
$assert( $updater_info->plugin_info( false, 'plugin_information', (object) array( 'slug' => 'other' ) ) === false, 'plugins_api passes through other slug' );

// 7. 负向安全断言：非管理员调用 wpcc_debug() 零输出；管理员调用才输出
$GLOBALS['wpcc_noconversion_url'] = 'https://wenpai.org/';
$GLOBALS['wpcc_target_lang']      = 'zh-tw';
$GLOBALS['wpcc_langs_urls']       = array( 'zh-tw' => 'https://wenpai.org/zh-tw/' );
$GLOBALS['wpcc_debug_data']       = array( 'secret' => 'internal' );
$GLOBALS['wp_rewrite']            = new class() {
	public function rewrite_rules(): array {
		return array( '^zh-tw/?$' => 'index.php?variant=zh-tw' );
	}
};

$GLOBALS['wpcc_test_is_admin'] = false;
ob_start();
wpcc_debug();
$anon_out = (string) ob_get_clean();
$assert( $anon_out === '', 'wpcc_debug() outputs nothing for non-admin / anonymous user' );

$GLOBALS['wpcc_test_is_admin'] = true;
ob_start();
wpcc_debug();
$admin_out = (string) ob_get_clean();
$assert( strpos( $admin_out, 'WP Chinese Converter Plugin Debug Output' ) !== false, 'wpcc_debug() outputs debug info for manage_options admin' );

// 8. 插件头、无前缀清理与 wpcc_is_available() 校验
$main_src  = (string) file_get_contents( dirname( __DIR__ ) . '/wp-chinese-converter.php' );
$admin_src = (string) file_get_contents( dirname( __DIR__ ) . '/includes/wpcc-admin.php' );
$assert( strpos( $main_src, 'Tested up to: 7.2' ) !== false, 'wp-chinese-converter.php declares Tested up to: 7.2' );
$assert( strpos( $main_src, 'Author: 文派开源' ) !== false, 'wp-chinese-converter.php updates Author to 文派开源' );
$assert( strpos( $main_src, 'Author URI: https://wpcy.com' ) !== false, 'wp-chinese-converter.php updates Author URI to wpcy.com' );
$assert( strpos( $main_src, 'Plugin URI: https://wpcy.com/chinese-converter' ) !== false, 'wp-chinese-converter.php updates Plugin URI to wpcy.com/chinese-converter' );
$assert( strpos( $main_src, 'Update URI: https://updates.wenpai.net' ) !== false, 'wp-chinese-converter.php keeps Update URI' );
$assert( strpos( $main_src, 'Plugin Name: 文派译词' ) !== false, 'wp-chinese-converter.php aligns Plugin Name to 文派译词' );
$assert( strpos( $main_src, 'Version: 1.5.2' ) !== false, 'wp-chinese-converter.php declares Version: 1.5.2' );
$assert( strpos( $main_src, 'define("wpcc_VERSION", "1.5.2")' ) !== false, 'wp-chinese-converter.php defines wpcc_VERSION 1.5.2' );
$assert( strpos( $main_src, 'Requires PHP: 8.1' ) !== false && strpos( $main_src, 'Requires at least: 6.3' ) !== false, 'wp-chinese-converter.php keeps PHP 8.1 and WP 6.3 floor' );
$assert( strpos( $main_src, 'Text Domain: wp-chinese-converter' ) !== false && strpos( $main_src, 'Domain Path: /languages' ) !== false, 'wp-chinese-converter.php keeps Text Domain and Domain Path' );
$readme_src = (string) file_get_contents( dirname( __DIR__ ) . '/readme.txt' );
$assert( strpos( $readme_src, 'Stable tag: 1.5.2' ) !== false && strpos( $readme_src, '= 1.5.2 =' ) !== false, 'readme.txt aligns Stable tag and changelog to 1.5.2' );
$pot_src = (string) file_get_contents( dirname( __DIR__ ) . '/languages/wp-chinese-converter.pot' );
$assert(
	strpos( $pot_src, 'Project-Id-Version: 文派译词 1.5.2\n' ) !== false
		&& preg_match_all( '/^msgid\s+"(?:[^"\n]+)"/m', $pot_src ) >= 350,
	'languages/wp-chinese-converter.pot aligns Project-Id-Version to 1.5.2 with >=350 msgid entries'
);
$assert( strpos( $admin_src, 'wp_ajax_my_action' ) === false, 'wp_ajax_my_action removed' );
$assert( strpos( $admin_src, 'function custom_render_block' ) === false, 'unprefixed custom_render_block removed' );
$assert( function_exists( 'wpcc_render_navigation_block' ), 'wpcc_render_navigation_block exists' );

// 独立子进程直接加载 wp-chinese-converter.php 验证 wpcc_is_available() 返回 true
$probe_cmd = 'php -r ' . escapeshellarg(
	'define("ABSPATH", "' . dirname( __DIR__ ) . '/");'
	. 'define("WP_DEBUG", false);'
	. 'class WP_Widget {} function add_action($h,$c,$p=10,$a=1){} function add_filter($h,$c,$p=10,$a=1){} function add_shortcode($t,$c){} '
	. 'function has_action($h,$c=false){return false;} function register_activation_hook($f,$c){} '
	. 'function is_multisite(){return false;} function is_admin(){return false;} '
	. 'function get_option($k,$d=false){return $d;} function update_option($k,$v){return true;} '
	. 'function plugins_url($p="",$f=""){return "/wp-content/plugins/wp-chinese-converter".$p;} '
	. 'function plugin_basename($f){return "wp-chinese-converter/wp-chinese-converter.php";} '
	. 'require "' . dirname( __DIR__ ) . '/wp-chinese-converter.php";'
	. 'echo json_encode(function_exists("wpcc_is_available") && wpcc_is_available());'
);
$assert( trim( (string) shell_exec( $probe_cmd ) ) === 'true', 'wpcc_is_available() returns true when plugin loaded' );

if ( $failed > 0 ) {
	fwrite( STDERR, "{$failed} failed\n" );
	exit( 1 );
}
echo "all passed\n";
