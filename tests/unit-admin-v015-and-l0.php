<?php
declare(strict_types=1);

/**
 * Standalone unit & integration tests for WP Chinese Converter v0.15.0 admin UI,
 * 4/4 L0 WenPai suite integration, and confirmed backend bug fixes.
 *
 * Run: php tests/unit-admin-v015-and-l0.php
 */

error_reporting( E_ALL );

$php_notices = array();
set_error_handler(
	static function ( int $errno, string $errstr, string $errfile, int $errline ) use ( &$php_notices ): bool {
		if ( ! ( error_reporting() & $errno ) ) {
			return false;
		}
		$php_notices[] = sprintf( '[%d] %s in %s:%d', $errno, $errstr, basename( $errfile ), $errline );
		return true;
	}
);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_CONTENT_DIR', dirname( __DIR__ ) . '/tests/fixtures-wp-content' );
define( 'WP_DEBUG', false );
define( 'wpcc_VERSION', '1.5.2' );
define( 'wpcc_DIR_URL', 'https://example.test/wp-content/plugins/wp-chinese-converter/' );

$GLOBALS['wp_version']                 = '6.8';
$GLOBALS['wpcc_t_options']             = array();
$GLOBALS['wpcc_t_options_autoload']    = array();
$GLOBALS['wpcc_t_transients']          = array();
$GLOBALS['wpcc_t_filters']             = array();
$GLOBALS['wpcc_t_actions']             = array();
$GLOBALS['wpcc_t_styles']              = array();
$GLOBALS['wpcc_t_scripts']             = array();
$GLOBALS['wpcc_t_localized']           = array();
$GLOBALS['wpcc_t_menus']               = array();
$GLOBALS['wpcc_t_can_manage']          = true;
$GLOBALS['wpcc_t_nonce_valid']         = true;
$GLOBALS['wpcc_t_json_responses']      = array();
$GLOBALS['wpcc_t_flush_count']         = 0;
$GLOBALS['wpcc_t_ext_object_cache']    = false;
$GLOBALS['wpcc_t_last_query']          = '';
$GLOBALS['wpcc_options']               = array();
$GLOBALS['wpcc_langs']                 = array();

class WP_Widget {}
class WP_Rewrite {
	public function flush_rules(): void {
		++$GLOBALS['wpcc_t_flush_count'];
	}
}
$GLOBALS['wp_rewrite'] = new WP_Rewrite();

$GLOBALS['wpdb'] = new class() {
	public string $options = 'wp_options';
	public function prepare( string $query, ...$args ): string {
		foreach ( $args as $arg ) {
			$query = preg_replace( '/%[isd]/', (string) $arg, $query, 1 );
		}
		return (string) $query;
	}
	public function query( string $sql ) {
		$GLOBALS['wpcc_t_last_query'] = $sql;
		return 1;
	}
};

// Minimal WordPress runtime stubs.
function add_filter( string $tag, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['wpcc_t_filters'][ $tag ][ $priority ][] = array(
		'cb'   => $callback,
		'args' => $accepted_args,
	);
	return true;
}
function has_filter( string $tag, $callback = false ) {
	if ( empty( $GLOBALS['wpcc_t_filters'][ $tag ] ) ) {
		return false;
	}
	if ( false === $callback ) {
		return true;
	}
	foreach ( $GLOBALS['wpcc_t_filters'][ $tag ] as $prio => $list ) {
		foreach ( $list as $item ) {
			if ( $item['cb'] === $callback ) {
				return $prio;
			}
		}
	}
	return false;
}
function remove_all_filters( string $tag ): void {
	unset( $GLOBALS['wpcc_t_filters'][ $tag ] );
}
function remove_filter( string $tag, $callback, int $priority = 10 ): bool {
	return true;
}
function remove_action( string $tag, $callback, int $priority = 10 ): bool {
	return true;
}
function apply_filters( string $tag, $value, ...$args ) {
	if ( empty( $GLOBALS['wpcc_t_filters'][ $tag ] ) ) {
		return $value;
	}
	$buckets = $GLOBALS['wpcc_t_filters'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $list ) {
		foreach ( $list as $item ) {
			$pass  = array_slice( array_merge( array( $value ), $args ), 0, max( 1, (int) $item['args'] ) );
			$value = call_user_func_array( $item['cb'], $pass );
		}
	}
	return $value;
}
function add_action( string $tag, $callback, int $priority = 10, int $accepted_args = 1 ): bool {
	$GLOBALS['wpcc_t_actions'][ $tag ][ $priority ][] = array(
		'cb'   => $callback,
		'args' => $accepted_args,
	);
	return add_filter( $tag, $callback, $priority, $accepted_args );
}
function has_action( string $tag, $callback = false ) {
	return has_filter( $tag, $callback );
}
function do_action( string $tag, ...$args ): void {
	if ( empty( $GLOBALS['wpcc_t_actions'][ $tag ] ) ) {
		return;
	}
	$buckets = $GLOBALS['wpcc_t_actions'][ $tag ];
	ksort( $buckets );
	foreach ( $buckets as $list ) {
		foreach ( $list as $item ) {
			$pass = array_slice( $args, 0, max( 0, (int) $item['args'] ) );
			call_user_func_array( $item['cb'], $pass );
		}
	}
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}
function esc_html__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html_e( string $text, string $domain = 'default' ): void {
	echo esc_html__( $text, $domain );
}
function esc_attr_e( string $text, string $domain = 'default' ): void {
	echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr__( string $text, string $domain = 'default' ): string {
	return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_html( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_textarea( $text ): string {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $url ): string {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}
function esc_url_raw( $url ): string {
	return (string) $url;
}
function esc_js( $text ): string {
	return addslashes( (string) $text );
}
function wp_kses_post( string $data ): string {
	return $data;
}
function sanitize_key( string $key ): string {
	return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) );
}
function sanitize_html_class( string $class, string $fallback = '' ): string {
	$sanitized = (string) preg_replace( '/[^A-Za-z0-9_-]/', '', $class );
	return '' === $sanitized ? $fallback : $sanitized;
}
function wp_strip_all_tags( string $text ): string {
	return trim( strip_tags( $text ) );
}
function wp_kses( string $data, $allowed_html = array() ): string {
	return $data;
}
function wp_kses_allowed_html( string $context = '' ): array {
	return array();
}
function checked( $checked, $current = true, bool $display = true ): string {
	$res = (string) $checked === (string) $current ? " checked='checked'" : '';
	if ( $display ) {
		echo $res;
	}
	return $res;
}
function selected( $selected, $current = true, bool $display = true ): string {
	$res = (string) $selected === (string) $current ? " selected='selected'" : '';
	if ( $display ) {
		echo $res;
	}
	return $res;
}
function disabled( $disabled, $current = true, bool $display = true ): string {
	$res = (string) $disabled === (string) $current ? " disabled='disabled'" : '';
	if ( $display ) {
		echo $res;
	}
	return $res;
}
function wp_readonly( $readonly, $current = true, bool $display = true ): string {
	$res = (string) $readonly === (string) $current ? " readonly='readonly'" : '';
	if ( $display ) {
		echo $res;
	}
	return $res;
}
function get_plugins(): array {
	return array();
}
function sanitize_text_field( string $str ): string {
	return trim( strip_tags( $str ) );
}
function wp_unslash( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'wp_unslash', $value );
	}
	return is_string( $value ) ? stripslashes( $value ) : $value;
}
function absint( $val ): int {
	return abs( (int) $val );
}
function wp_json_encode( $data, int $flags = 0 ): string {
	return (string) json_encode( $data, $flags );
}
function wp_parse_args( $args, array $defaults = array() ): array {
	return is_array( $args ) ? array_merge( $defaults, $args ) : $defaults;
}
function get_option( string $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['wpcc_t_options'] ) ? $GLOBALS['wpcc_t_options'][ $key ] : $default;
}
function update_option( string $key, $value, $autoload = null ): bool {
	$GLOBALS['wpcc_t_options'][ $key ]          = $value;
	$GLOBALS['wpcc_t_options_autoload'][ $key ] = $autoload;
	return true;
}
function delete_option( string $key ): bool {
	unset( $GLOBALS['wpcc_t_options'][ $key ] );
	return true;
}
function get_wpcc_option( string $key, $default = false ) {
	return get_option( $key, $default );
}
function update_wpcc_option( string $key, $value ): bool {
	return update_option( $key, $value );
}
function get_transient( string $key ) {
	return $GLOBALS['wpcc_t_transients'][ $key ] ?? false;
}
function set_transient( string $key, $val, int $ttl = 0 ): bool {
	$GLOBALS['wpcc_t_transients'][ $key ] = $val;
	return true;
}
function delete_transient( string $key ): bool {
	unset( $GLOBALS['wpcc_t_transients'][ $key ] );
	return true;
}
function wp_using_ext_object_cache(): bool {
	return (bool) $GLOBALS['wpcc_t_ext_object_cache'];
}
function wp_cache_flush(): bool {
	return true;
}
function wp_cache_get( $k, $g = '' ) {
	return false;
}
function wp_cache_set( $k, $v, $g = '', $t = 0 ): bool {
	return true;
}
function wp_cache_delete( $k, $g = '' ): bool {
	return true;
}
function flush_rewrite_rules( bool $hard = true ): void {
	++$GLOBALS['wpcc_t_flush_count'];
}
function is_multisite(): bool {
	return false;
}
function is_network_admin(): bool {
	return false;
}
function is_admin(): bool {
	return true;
}
function current_user_can( string $cap ): bool {
	return (bool) $GLOBALS['wpcc_t_can_manage'];
}
function wp_create_nonce( string $action = '-1' ): string {
	return 'nonce_' . $action;
}
function wp_verify_nonce( string $nonce, string $action = '-1' ): bool {
	return (bool) $GLOBALS['wpcc_t_nonce_valid'] && ( $nonce === 'nonce_' . $action );
}
function wp_nonce_field( string $action = '-1', string $name = '_wpnonce', bool $referer = true, bool $display = true ): string {
	$html = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( wp_create_nonce( $action ) ) . '">';
	if ( $display ) {
		echo $html;
	}
	return $html;
}
function check_admin_referer( string $action = '-1', string $query_arg = '_wpnonce' ): bool {
	$val = isset( $_REQUEST[ $query_arg ] ) ? (string) $_REQUEST[ $query_arg ] : ( isset( $_POST[ $query_arg ] ) ? (string) $_POST[ $query_arg ] : '' );
	if ( ! wp_verify_nonce( $val, $action ) ) {
		throw new RuntimeException( 'invalid_admin_referer' );
	}
	return true;
}
function check_ajax_referer( string $action = '-1', string $query_arg = '_ajax_nonce', bool $stop = true ): bool {
	$val = isset( $_POST[ $query_arg ] ) ? (string) $_POST[ $query_arg ] : '';
	return wp_verify_nonce( $val, $action );
}
function wp_send_json_success( $data = null, int $status_code = 200 ): void {
	$GLOBALS['wpcc_t_json_responses'][] = array( 'success' => true, 'status' => $status_code, 'data' => $data );
}
function wp_send_json_error( $data = null, int $status_code = 400 ): void {
	$GLOBALS['wpcc_t_json_responses'][] = array( 'success' => false, 'status' => $status_code, 'data' => $data );
}
function admin_url( string $path = '' ): string {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}
function home_url( string $path = '' ): string {
	return 'https://example.test/' . ltrim( $path, '/' );
}
function rest_url( string $path = '' ): string {
	return 'https://example.test/wp-json/' . ltrim( $path, '/' );
}
function add_query_arg( $args, string $url = '' ): string {
	$sep = strpos( $url, '?' ) === false ? '?' : '&';
	return is_array( $args ) && ! empty( $args ) ? $url . $sep . http_build_query( $args ) : $url;
}
function plugins_url( string $path = '', string $plugin = '' ): string {
	return 'https://example.test/wp-content/plugins/wp-chinese-converter/' . ltrim( $path, '/' );
}
function plugin_dir_url( string $file ): string {
	return 'https://example.test/wp-content/plugins/wp-chinese-converter/';
}
function plugin_basename( string $file ): string {
	return 'wp-chinese-converter/wp-chinese-converter.php';
}
function wp_enqueue_style( string $handle, string $src = '', array $deps = array(), $ver = false, string $media = 'all' ): void {
	$GLOBALS['wpcc_t_styles'][ $handle ] = array( 'src' => $src, 'deps' => $deps, 'ver' => $ver );
}
function wp_enqueue_script( string $handle, string $src = '', array $deps = array(), $ver = false, bool $in_footer = false ): void {
	$GLOBALS['wpcc_t_scripts'][ $handle ] = array( 'src' => $src, 'deps' => $deps, 'ver' => $ver );
}
function wp_localize_script( string $handle, string $name, array $data ): bool {
	$GLOBALS['wpcc_t_localized'][ $handle ][ $name ] = $data;
	return true;
}
function add_options_page( string $page_title, string $menu_title, string $capability, string $menu_slug, $callback = '' ): string {
	$hook                     = 'settings_page_' . $menu_slug;
	$GLOBALS['wpcc_t_menus'][] = array( 'type' => 'options', 'parent' => 'options-general.php', 'slug' => $menu_slug, 'title' => $page_title, 'label' => $menu_title, 'hook' => $hook );
	return $hook;
}
function add_submenu_page( string $parent, string $page_title, string $menu_title, string $capability, string $menu_slug, $callback = '' ): string {
	$hook                     = sanitize_key( $parent ) . '_page_' . $menu_slug;
	$GLOBALS['wpcc_t_menus'][] = array( 'type' => 'submenu', 'parent' => $parent, 'slug' => $menu_slug, 'title' => $page_title, 'label' => $menu_title, 'hook' => $hook );
	return $hook;
}
function get_site_option( string $key, $default = false ) {
	return $default;
}
function is_plugin_active( string $plugin ): bool {
	return false;
}
function wp_die( string $msg = '' ): void {
	throw new RuntimeException( 'wp_die: ' . $msg );
}
function wp_safe_redirect( string $loc ): void {
	throw new RuntimeException( 'redirect: ' . $loc );
}
function get_bloginfo( string $show = '' ): string {
	return 'version' === $show ? '6.8' : 'WPCC Test Site';
}
function add_shortcode( string $tag, $callback ): void {}
function is_user_logged_in(): bool {
	return true;
}
function is_feed(): bool {
	return false;
}
function is_search(): bool {
	return false;
}
function shortcode_atts( array $pairs, array $atts ): array {
	return array_merge( $pairs, $atts );
}

// Load vendor, kit, suite integration, presets, core, main, cache, admin controller.
$root = dirname( __DIR__ );
if ( is_readable( $root . '/vendor/autoload.php' ) ) {
	require_once $root . '/vendor/autoload.php';
}
require_once $root . '/lib/wenpai-admin-ui/php/load.php';
require_once $root . '/includes/core/class-wpcc-exception-handler.php';
require_once $root . '/includes/core/class-wpcc-utils.php';
require_once $root . '/includes/core/class-wpcc-config.php';
require_once $root . '/includes/core/class-wpcc-language-config.php';
require_once $root . '/includes/core/class-wpcc-converter-factory.php';
require_once $root . '/includes/core/class-wpcc-module-manager.php';
require_once $root . '/includes/core/class-wpcc-conversion-cache.php';
require_once $root . '/includes/core/class-wpcc-presets.php';
require_once $root . '/includes/wpcc-core.php';
require_once $root . '/includes/core/class-wpcc-main.php';
require_once $root . '/includes/modules/wpcc-modern-cache.php';
require_once $root . '/includes/admin/class-wpcc-suite-integration.php';
require_once $root . '/includes/wpcc-admin.php';
require_once $root . '/includes/admin/class-wpcc-admin.php';

$failed = 0;
$passed = 0;
$assert = static function ( bool $cond, string $label ) use ( &$failed, &$passed ): void {
	if ( $cond ) {
		++$passed;
		return;
	}
	++$failed;
	fwrite( STDERR, "FAIL: {$label}\n" );
};

// Seed default options.
$default_opts = WPCC_Settings_IO::default_options();
update_option( 'wpcc_options', $default_opts );
$GLOBALS['wpcc_options'] = $default_opts;

// =========================================================================
// 1. All 4 L0 Suite Contracts
// =========================================================================
// Boot kit & suite integration on plugins_loaded just like WordPress does.
WPCC_Suite_Integration::reset_for_tests();
WPCC_Suite_Integration::init( $root . '/wp-chinese-converter.php' );
do_action( 'plugins_loaded' );

$assert( class_exists( 'Wenpai_Admin_Menu', false ) && class_exists( 'Wenpai_Admin_UI', false ), 'Kit v0.15.0 classes booted via plugins_loaded' );

$assert( false !== has_filter( 'wenpai_site_diagnostics', array( 'WPCC_Suite_Integration', 'filter_site_diagnostics' ) ), 'L0: wenpai_site_diagnostics registered' );
$assert( false !== has_filter( 'wenpai_admin_ui_site_diagnostics', array( 'WPCC_Suite_Integration', 'filter_site_diagnostics' ) ), 'L0: wenpai_admin_ui_site_diagnostics alias registered' );
$assert( false !== has_filter( 'wpcy_service_status', array( 'WPCC_Suite_Integration', 'filter_service_status' ) ), 'L0: wpcy_service_status registered' );

// 1a. Menu registration: standalone vs WPCY-grouped.
$GLOBALS['wpcc_t_menus'] = array();
$standalone_hook = WPCC_Suite_Integration::register_menu( static function (): void {} );
$assert( 'settings_page_wp-chinese-converter' === $standalone_hook, 'L0: standalone menu registers under Settings (settings_page_wp-chinese-converter)' );
$assert( '译词' === ( $GLOBALS['wpcc_t_menus'][0]['label'] ?? '' ), 'L0: standalone menu label is 译词' );

// Simulate WPCY suite grouping via wenpai_admin_ui_suite_parent_slug filter.
add_filter(
	'wenpai_admin_ui_suite_parent_slug',
	static function () {
		return 'wpcy';
	},
	10,
	3
);
$GLOBALS['wpcc_t_menus'] = array();
$grouped_hook = WPCC_Suite_Integration::register_menu( static function (): void {} );
$assert( 'wpcy_page_wp-chinese-converter' === $grouped_hook, 'L0: WPCY-grouped menu registers under wpcy parent (got: ' . var_export( $grouped_hook, true ) . ')' );
remove_all_filters( 'wenpai_admin_ui_suite_parent_slug' );

// 1b. wenpai_plugin_display white-label contract.
$disp_default = WPCC_Suite_Integration::display();
$assert( '文派译词' === $disp_default['brand'], 'L0 display: default brand is 文派译词' );
$assert( 'https://wpcy.com/chinese-converter' === $disp_default['homepage_url'], 'L0 display: default homepage_url uses wpcy.com/chinese-converter' );
$assert( 'https://wpcy.com/document' === $disp_default['docs_url'], 'L0 display: default docs_url uses distinct wpcy.com/document' );
$assert( false === $disp_default['whitelabel'], 'L0 display: default whitelabel is false' );

add_filter(
	'wenpai_plugin_display',
	static function ( array $d, string $slug ): array {
		if ( 'wp-chinese-converter' === $slug ) {
			$d['brand']      = '客户定制译词';
			$d['subtitle']   = '定制繁简服务';
			$d['hide_links'] = true;
		}
		return $d;
	},
	10,
	2
);
$disp_wl = WPCC_Suite_Integration::display();
$assert( '客户定制译词' === $disp_wl['brand'], 'L0 display: white-label brand override works' );
$assert( '定制繁简服务' === $disp_wl['subtitle'], 'L0 display: white-label subtitle override works' );
$assert( true === $disp_wl['whitelabel'] && true === $disp_wl['hide_links'], 'L0 display: hide_links activates white-label' );
$assert( '' === $disp_wl['docs_url'] && '' === $disp_wl['homepage_url'] && '' === $disp_wl['feedback_url'], 'L0 display: official wpcy.com & cyberforums links hidden under white-label' );
remove_all_filters( 'wenpai_plugin_display' );

// 1c. Diagnostics filter (primary + alias).
update_option(
	'wpcc_options',
	array_merge(
		$default_opts,
		array(
			'wpcc_engine'             => 'mediawiki',
			'wpcc_used_langs'         => array( 'zh-cn', 'zh-tw', 'zh-hk' ),
			'wpcc_use_permalink'      => 2,
			'wpcc_enable_cache_addon' => 1,
		)
	)
);
$GLOBALS['wpcc_t_ext_object_cache'] = true;
$diag_primary = apply_filters( 'wenpai_site_diagnostics', array() );
$diag_alias   = apply_filters( 'wenpai_admin_ui_site_diagnostics', array() );
$entry        = $diag_primary['wp-chinese-converter'] ?? array();
$assert( ! empty( $entry ) && isset( $diag_alias['wp-chinese-converter'] ), 'L0 diagnostics: keyed by wp-chinese-converter on both hooks' );
$assert( 'mediawiki' === ( $entry['engine'] ?? '' ), 'L0 diagnostics: reports active engine' );
$assert( 3 === ( $entry['enabled_variants_count'] ?? -1 ), 'L0 diagnostics: reports enabled variants count' );
$assert( 'prefix' === ( $entry['permalink_mode'] ?? '' ), 'L0 diagnostics: reports permalink mode' );
$assert( true === ( $entry['cache_addon'] ?? false ) && true === ( $entry['object_cache'] ?? false ), 'L0 diagnostics: reports cache addon & object cache status' );
$assert( '6.8' === ( $entry['wp_version'] ?? '' ) && PHP_VERSION === ( $entry['php_version'] ?? '' ), 'L0 diagnostics: reports WP & PHP version' );

// 1d. wpcy_service_status keyed by 'wpcc' (and mirrored to 'converter').
$svc = apply_filters( 'wpcy_service_status', array(), array() );
$assert( isset( $svc['wpcc'] ) && isset( $svc['converter'] ), 'L0 service_status: keyed by wpcc and mirrored to converter' );
$assert( 'ok' === ( $svc['wpcc']['state'] ?? '' ), 'L0 service_status: reports ok state when configured' );
$assert( strpos( (string) ( $svc['wpcc']['summary'] ?? '' ), '3 种语种' ) !== false, 'L0 service_status: summary reflects active count' );

update_option( 'wpcc_options', array_merge( $default_opts, array( 'wpcc_used_langs' => array() ) ) );
$svc_warn = apply_filters( 'wpcy_service_status', array(), array() );
$assert( 'warn' === ( $svc_warn['wpcc']['state'] ?? '' ), 'L0 service_status: reports warn state when zero variants enabled' );
update_option( 'wpcc_options', $default_opts );

// =========================================================================
// 2. Scoped Asset Enqueuing (Standalone, WPCY-Nested, Unrelated Screens)
// =========================================================================
$admin = new wpcc_Admin();
$reset_assets = static function (): void {
	$GLOBALS['wpcc_t_styles']    = array();
	$GLOBALS['wpcc_t_scripts']   = array();
	$GLOBALS['wpcc_t_localized'] = array();
	$_GET                        = array();
};

// Unrelated screens must NOT enqueue assets.
foreach ( array( 'edit.php', 'plugins.php', 'options-general.php', 'dashboard' ) as $unrelated ) {
	$reset_assets();
	$admin->enqueue_assets( $unrelated );
	$assert( empty( $GLOBALS['wpcc_t_styles'] ) && empty( $GLOBALS['wpcc_t_scripts'] ), "Assets NOT enqueued on unrelated screen ({$unrelated})" );
}

// Standalone & WPCY-nested screens MUST enqueue kit + wpcc-admin CSS/JS + config.
foreach ( array( 'settings_page_wp-chinese-converter', 'toplevel_page_wp-chinese-converter', 'wpcy_page_wp-chinese-converter' ) as $valid_hook ) {
	$reset_assets();
	$admin->enqueue_assets( $valid_hook );
	$assert( isset( $GLOBALS['wpcc_t_styles']['wpcc-admin'] ), "wpcc-admin.css enqueued on {$valid_hook}" );
	$assert( isset( $GLOBALS['wpcc_t_scripts']['wpcc-admin'] ), "wpcc-admin.js enqueued on {$valid_hook}" );
	$assert( isset( $GLOBALS['wpcc_t_localized']['wpcc-admin']['wpccAdminConfig']['restConvertUrl'] ), "wpccAdminConfig localized on {$valid_hook}" );
}

// Also matches $_GET['page'] === 'wp-chinese-converter' even with unknown parent suffix.
$reset_assets();
$_GET['page'] = 'wp-chinese-converter';
$admin->enqueue_assets( 'custom-suite_page_other' );
$assert( isset( $GLOBALS['wpcc_t_styles']['wpcc-admin'] ), 'wpcc-admin.css enqueued when $_GET[page] === wp-chinese-converter' );
$reset_assets();

// =========================================================================
// 3. Bug Fix #1: wpcc_search_conversion persistence (0, 1, 2) + section scoping
// =========================================================================
update_option(
	'wpcc_options',
	array_merge(
		$default_opts,
		array(
			'wpcc_engine'            => 'opencc',
			'wpcc_no_conversion_tag' => 'pre,code',
			'wpcc_search_conversion' => 1,
		)
	)
);
$GLOBALS['wpcc_options'] = get_option( 'wpcc_options' );
$admin                   = new wpcc_Admin();

foreach ( array( 0, 2, 1 ) as $expected_search ) {
	$_POST = array(
		'wpcc_settings_nonce' => wp_create_nonce( 'wpcc_save_settings' ),
		'wpcco_submitted'     => '1',
		'wpcc_form_section'   => 'routing',
		'wpcc_options'        => array(
			'wpcc_use_permalink'      => '2',
			'wpcc_browser_redirect'   => '0',
			'wpcc_use_cookie_variant' => '1',
			'wpcc_search_conversion'  => (string) $expected_search,
		),
	);
	$_REQUEST = $_POST;
	$admin->process();
	$saved = get_option( 'wpcc_options' );
	$assert( $expected_search === ( $saved['wpcc_search_conversion'] ?? -1 ), "Bug Fix #1: wpcc_search_conversion={$expected_search} persisted via nested POST" );
	$assert( 'opencc' === ( $saved['wpcc_engine'] ?? '' ), "Section-scoped routing save preserves converter wpcc_engine ({$expected_search})" );
	$assert( 'pre,code' === ( $saved['wpcc_no_conversion_tag'] ?? '' ), "Section-scoped routing save preserves exclusions wpcc_no_conversion_tag ({$expected_search})" );
}

// Also supports legacy flat wpcco_search_conversion POST key.
$_POST = array(
	'wpcc_settings_nonce'     => wp_create_nonce( 'wpcc_save_settings' ),
	'wpcco_submitted'         => '1',
	'wpcc_form_section'       => 'routing',
	'wpcco_search_conversion' => '2',
);
$_REQUEST = $_POST;
$admin->process();
$assert( 2 === ( get_option( 'wpcc_options' )['wpcc_search_conversion'] ?? -1 ), 'Bug Fix #1: legacy wpcco_search_conversion=2 also persists' );

// Preset application via WPCC_Presets.
$preset_res = $admin->apply_preset_by_slug( 'docs' );
$saved_docs = get_option( 'wpcc_options' );
$assert( true === $preset_res['ok'] && 'opencc' === ( $saved_docs['wpcc_engine'] ?? '' ), 'Preset docs applies WPCC_Presets and saves opencc' );
$assert( strpos( (string) ( $saved_docs['wpcc_no_conversion_tag'] ?? '' ), 'code' ) !== false, 'Preset docs sets code exclusion tags' );
$assert( 1 === (int) ( $saved_docs['wpcc_no_conversion_ja'] ?? 0 ), 'Preset docs enables wpcc_no_conversion_ja' );

// =========================================================================
// 4. Bug Fix #2: wpcc_no_conversion_tag & wpcc_no_conversion_ja under WPCC_Main
// =========================================================================
$main_opts = array_merge(
	$default_opts,
	array(
		'wpcc_engine'            => 'mediawiki',
		'wpcc_no_conversion_tag' => 'code, pre',
		'wpcc_no_conversion_ja'  => 1,
		'wpcc_used_langs'        => array( 'zh-cn', 'zh-tw' ),
	)
);
update_option( 'wpcc_options', $main_opts );
$GLOBALS['wpcc_options'] = $main_opts;

$main_ref = new ReflectionClass( 'WPCC_Main' );
$main_obj = $main_ref->newInstanceWithoutConstructor();
$cfg_prop = $main_ref->getProperty( 'config' );
if ( PHP_VERSION_ID < 80100 ) {
	$cfg_prop->setAccessible( true );
}
$cfg_inst = WPCC_Config::get_instance();
foreach ( $main_opts as $k => $v ) {
	$cfg_inst->set_option( $k, $v );
}
$cfg_inst->set_target_lang( 'zh-tw' );
$cfg_prop->setValue( $main_obj, $cfg_inst );

remove_all_filters( 'the_content' );
$do_conv_m = $main_ref->getMethod( 'do_conversion' );
if ( PHP_VERSION_ID < 80100 ) {
	$do_conv_m->setAccessible( true );
}
$do_conv_m->invoke( $main_obj );
$assert( 15 === has_filter( 'the_content', 'wpcc_no_conversion_filter' ), 'Bug Fix #2: WPCC_Main::do_conversion registers wpcc_no_conversion_filter at priority 15' );
$assert( 1 === has_filter( 'the_content', 'wpcc_wrap_nc_markers' ), 'Bug Fix #2: WPCC_Main::do_conversion registers wpcc_wrap_nc_markers at priority 1' );

// End-to-end conversion verifying excluded tags & lang="ja" stay untouched while normal text converts.
$GLOBALS['wpcc_target_lang'] = 'zh-tw';
$html_in                     = '<p>软件服务器</p><code>软件服务器</code><pre>网络内存</pre><span lang="ja">日本語软件</span>';
$marked                      = wpcc_no_conversion_filter( $html_in );
$converted_html              = zhconversion2( $marked, 'zh-tw' );
$assert( strpos( $converted_html, '<code>软件服务器</code>' ) !== false, 'Bug Fix #2: <code> content preserved untouched during conversion' );
$assert( strpos( $converted_html, '<pre>网络内存</pre>' ) !== false, 'Bug Fix #2: <pre> content preserved untouched during conversion' );
$assert( strpos( $converted_html, '<span lang="ja">日本語软件</span>' ) !== false, 'Bug Fix #2: lang="ja" content preserved untouched during conversion' );
$assert( strpos( $converted_html, '<p>软件服务器</p>' ) === false && strpos( $converted_html, '<p>軟' ) !== false, 'Bug Fix #2: surrounding normal Chinese <p> still converts to Traditional' );

// Hygiene: WPCC_Modern_Cache writes wpcc_cache_keys with autoload = false.
$GLOBALS['wpcc_t_ext_object_cache'] = false;
$cache_mod                          = new WPCC_Modern_Cache();
$cache_mod->cache_conversion( '测试', 'zh-tw', '測試', 'mediawiki' );
$assert( false === ( $GLOBALS['wpcc_t_options_autoload']['wpcc_cache_keys'] ?? true ), 'Hygiene: WPCC_Modern_Cache saves wpcc_cache_keys with autoload=false' );

// =========================================================================
// 5. Maintenance & Preset AJAX Hooks + Auth/Nonce Gates
// =========================================================================
foreach ( array( 'wpcc_flush_rewrite_rules', 'wpcc_clear_cache', 'wpcc_preload_conversions', 'wpcc_optimize_database', 'wpcc_apply_preset' ) as $act ) {
	$assert( false !== has_action( 'wp_ajax_' . $act ), "AJAX hook wp_ajax_{$act} registered" );
}

// Unauthorized user rejected (403).
$GLOBALS['wpcc_t_can_manage']     = false;
$GLOBALS['wpcc_t_nonce_valid']    = true;
$GLOBALS['wpcc_t_json_responses'] = array();
$_POST                            = array( 'nonce' => wp_create_nonce( 'wpcc_tools' ) );
$admin->ajax_clear_cache();
$resp_unauth = end( $GLOBALS['wpcc_t_json_responses'] );
$assert( false === ( $resp_unauth['success'] ?? true ) && 403 === ( $resp_unauth['status'] ?? 0 ), 'AJAX clear_cache rejects non-admin with 403' );

// Invalid nonce rejected (403).
$GLOBALS['wpcc_t_can_manage']     = true;
$GLOBALS['wpcc_t_nonce_valid']    = false;
$GLOBALS['wpcc_t_json_responses'] = array();
$_POST                            = array( 'nonce' => 'bad_nonce' );
wpcc_ajax_flush_rewrite_rules();
$resp_bad_nonce = end( $GLOBALS['wpcc_t_json_responses'] );
$assert( false === ( $resp_bad_nonce['success'] ?? true ) && 403 === ( $resp_bad_nonce['status'] ?? 0 ), 'AJAX flush_rewrite_rules rejects invalid nonce with 403' );

// Valid admin + nonce succeeds for all 4 tools + preset.
$GLOBALS['wpcc_t_can_manage']     = true;
$GLOBALS['wpcc_t_nonce_valid']    = true;
$GLOBALS['wpcc_t_json_responses'] = array();
$_POST                            = array( 'nonce' => wp_create_nonce( 'wpcc_admin_nonce' ) );
wpcc_ajax_flush_rewrite_rules();
$assert( true === ( end( $GLOBALS['wpcc_t_json_responses'] )['success'] ?? false ), 'AJAX flush_rewrite_rules succeeds with valid admin + nonce' );

$_POST = array( 'nonce' => wp_create_nonce( 'wpcc_tools' ) );
$admin->ajax_clear_cache();
$assert( true === ( end( $GLOBALS['wpcc_t_json_responses'] )['success'] ?? false ), 'AJAX clear_cache succeeds with valid admin + nonce' );

$admin->ajax_preload_conversions();
$assert( true === ( end( $GLOBALS['wpcc_t_json_responses'] )['success'] ?? false ), 'AJAX preload_conversions succeeds with valid admin + nonce' );

$admin->ajax_optimize_database();
$assert( true === ( end( $GLOBALS['wpcc_t_json_responses'] )['success'] ?? false ), 'AJAX optimize_database succeeds with valid admin + nonce' );

$_POST = array( 'nonce' => wp_create_nonce( 'wpcc_apply_preset' ), 'preset' => 'performance' );
$admin->ajax_apply_preset();
$assert( true === ( end( $GLOBALS['wpcc_t_json_responses'] )['success'] ?? false ), 'AJAX apply_preset succeeds with valid admin + nonce' );

// =========================================================================
// 6. JSON Export & Import Validation
// =========================================================================
$exported = $admin->export_settings_payload();
$assert( 'wpcc_options' === ( $exported['option'] ?? '' ) && 'wp-chinese-converter' === ( $exported['plugin'] ?? '' ), 'Export payload has valid wpcc_options envelope' );

$bad_empty = $admin->import_settings_json( '' );
$assert( false === $bad_empty['ok'], 'Import rejects empty payload' );
$bad_json = $admin->import_settings_json( '{invalid json' );
$assert( false === $bad_json['ok'], 'Import rejects malformed JSON' );
$bad_plugin = $admin->import_settings_json( wp_json_encode( array( 'option' => 'other_plugin', 'values' => array( 'wpcc_engine' => 'opencc' ) ) ) );
$assert( false === $bad_plugin['ok'], 'Import rejects backup belonging to another plugin' );
$bad_size = $admin->import_settings_json( str_repeat( 'a', WPCC_Settings_IO::MAX_IMPORT_BYTES + 10 ) );
$assert( false === $bad_size['ok'], 'Import rejects oversized >256KB payload' );

$good_json = wp_json_encode(
	array(
		'option' => 'wpcc_options',
		'values' => array(
			'wpcc_engine'            => 'opencc',
			'wpcc_search_conversion' => 2,
			'wpcc_no_conversion_tag' => 'pre,code,kbd',
			'unknown_injected_key'   => 'evil',
		),
	)
);
$good_res  = $admin->import_settings_json( $good_json );
$after_imp = get_option( 'wpcc_options' );
$assert( true === $good_res['ok'], 'Import accepts valid wpcc_options JSON' );
$assert( 'opencc' === ( $after_imp['wpcc_engine'] ?? '' ) && 2 === ( $after_imp['wpcc_search_conversion'] ?? -1 ), 'Import persists sanitized option values' );
$assert( ! array_key_exists( 'unknown_injected_key', $after_imp ), 'Import strips unknown keys' );

// =========================================================================
// 7. Full Template Rendering (All 3 Tabs + Subnavs + Help, Zero Warnings/Lint Violations)
// =========================================================================
require_once $root . '/includes/admin/views/class-wpcc-admin-renderer.php';

$views_to_render = array(
	array( 'tab' => 'converter', 'sub' => '' ),
	array( 'tab' => 'rules', 'sub' => 'routing' ),
	array( 'tab' => 'rules', 'sub' => 'exclusions' ),
	array( 'tab' => 'rules', 'sub' => 'seo' ),
	array( 'tab' => 'tools', 'sub' => 'tools' ),
	array( 'tab' => 'tools', 'sub' => 'migration' ),
	array( 'tab' => 'help', 'sub' => '' ),
);

foreach ( $views_to_render as $route ) {
	$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => $route['tab'] );
	if ( '' !== $route['sub'] ) {
		$_GET['sub'] = $route['sub'];
	}
	ob_start();
	WPCC_Admin_Renderer::render(
		array(
			'admin'      => $admin,
			'options'    => get_option( 'wpcc_options', $default_opts ),
			'is_success' => false,
			'is_error'   => false,
			'message'    => '',
		)
	);
	$html = (string) ob_get_clean();
	$tag  = $route['tab'] . ( '' !== $route['sub'] ? '/' . $route['sub'] : '' );

	$assert( '' !== $html, "Render {$tag}: produces HTML" );
	$assert( strpos( $html, '译词与语种' ) !== false && strpos( $html, '转换规则' ) !== false && strpos( $html, '维护工具' ) !== false, "Render {$tag}: contains all 3 top tabs" );
	$assert( 3 === preg_match_all( '/class="wenpai-tab(?:\s|")/', $html ), "Render {$tag}: strictly 3 top tabs in nav" );
	$assert( strpos( $html, 'style="' ) === false, "Render {$tag}: ZERO inline style attributes" );
	$assert( strpos( $html, 'wpcc.net' ) === false, "Render {$tag}: ZERO wpcc.net links" );
	$assert( strpos( $html, 'status-dot' ) === false, "Render {$tag}: ZERO status-dot markup" );
	$assert( strpos( $html, 'window.confirm' ) === false && strpos( $html, 'onclick="return confirm' ) === false, "Render {$tag}: ZERO modal confirm dialogs" );
	$assert( strpos( $html, 'wpcc_first_visit_default' ) === false, "Render {$tag}: dead option wpcc_first_visit_default not rendered" );
	$assert( strpos( $html, '—' ) === false, "Render {$tag}: ZERO em-dashes in rendered UI" );

	if ( 'help' === $route['tab'] ) {
		$assert( strpos( $html, 'https://wpcy.com/document' ) !== false, 'Help tab links to official wpcy.com/document' );
		$assert( strpos( $html, 'WP China Yes' ) !== false || strpos( $html, '文派叶子' ) !== false, 'Help tab renders affiliated_plugins with wp-china-yes' );
		$assert( strpos( $html, 'wenpai-aff-drawer' ) === false, 'Help tab disables show_all_drawer' );
	}
}

// Verify white-label hides official links on Help tab & Shell.
add_filter(
	'wenpai_plugin_display',
	static function ( array $d, string $slug ): array {
		if ( 'wp-chinese-converter' === $slug ) {
			$d['brand']      = '企业自建译词';
			$d['whitelabel'] = true;
		}
		return $d;
	},
	10,
	2
);
$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'help' );
ob_start();
WPCC_Admin_Renderer::render(
	array(
		'admin'      => $admin,
		'options'    => get_option( 'wpcc_options', $default_opts ),
		'is_success' => false,
		'is_error'   => false,
		'message'    => '',
	)
);
$wl_help_html = (string) ob_get_clean();
remove_all_filters( 'wenpai_plugin_display' );
$assert( strpos( $wl_help_html, '企业自建译词' ) !== false, 'White-label Help tab uses custom brand name' );
$assert( strpos( $wl_help_html, 'wpcy.com/document' ) === false && strpos( $wl_help_html, 'wpcy.com/chinese-converter' ) === false, 'White-label Help tab hides official wpcy.com link' );
$assert( strpos( $wl_help_html, 'meta.cyberforums.com' ) === false, 'White-label Help tab hides official CyberForums feedback link' );

// Wave-7 S2 dual unlock_gate() (wp-china-yes + wpmind), server-side guards, affiliated_plugins wpmind, and KPI statbar (#19750).
remove_all_filters( 'wenpai_is_wp-china-yes_active' );
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
remove_all_filters( 'wenpai_is_wpmind_active' );
remove_all_filters( 'wenpai_plugin_display' );

$base_opts = WPCC_Settings_IO::default_options();
update_option( 'wpcc_options', $base_opts );

// 1. Locked state: converter & rules/routing render locked gates and disabled switches.
add_filter( 'wenpai_is_wp_china_yes_active', static function (): bool { return false; } );
add_filter( 'wenpai_is_wpmind_active', static function (): bool { return false; } );

$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'converter' );
ob_start();
WPCC_Admin_Renderer::render( array( 'admin' => $admin, 'options' => $base_opts, 'is_success' => false, 'is_error' => false, 'message' => '' ) );
$conv_locked = (string) ob_get_clean();
$assert( strpos( $conv_locked, 'data-wenpai-unlock-gate="wpmind"' ) !== false && strpos( $conv_locked, 'data-wenpai-unlock-state="locked"' ) !== false, 'S2 locked converter tab renders locked wpmind unlock_gate' );
$assert( 1 === preg_match( '/id="wpcc-field-wpmind-context-proofread"[^>]*disabled/', $conv_locked ), 'S2 locked converter tab disables wpcc_wpmind_context_proofread switch' );

$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'rules', 'sub' => 'routing' );
ob_start();
WPCC_Admin_Renderer::render( array( 'admin' => $admin, 'options' => $base_opts, 'is_success' => false, 'is_error' => false, 'message' => '' ) );
$rules_locked = (string) ob_get_clean();
$assert( strpos( $rules_locked, 'data-wenpai-unlock-gate="wp-china-yes"' ) !== false && strpos( $rules_locked, 'data-wenpai-unlock-gate="wpmind"' ) === false, 'S2 locked rules tab renders wp-china-yes unlock gate without duplicating wpmind gate from converter tab' );
$assert( 1 === substr_count( $rules_locked, 'data-wenpai-unlock-state="locked"' ), 'S2 locked rules tab renders single wp-china-yes gate in locked state' );
$assert( 1 === preg_match( '/id="wpcc-field-wpcy-suite-sync"[^>]*disabled/', $rules_locked ), 'S2 locked rules tab disables wpcc_wpcy_suite_sync switch' );

// 2. Server-side bypass guard: forged POST rejected and old values preserved while free options remain writable.
$forged_conv = WPCC_Settings_IO::merge_from_post(
	$base_opts,
	array(
		'wpcc_form_section' => 'converter',
		'wpcc_options'      => array(
			'wpcc_engine'                   => 'opencc',
			'wpcc_wpmind_context_proofread' => '1',
		),
	)
);
$assert( 'opencc' === $forged_conv['wpcc_engine'], 'S2 locked converter: free OpenCC engine stays writable' );
$assert( 0 === (int) $forged_conv['wpcc_wpmind_context_proofread'], 'S2 locked converter: forged wpcc_wpmind_context_proofread=1 rejected' );

$forged_rules = WPCC_Settings_IO::merge_from_post(
	$base_opts,
	array(
		'wpcc_form_section' => 'routing',
		'wpcc_options'      => array(
			'wpcc_use_permalink'            => '2',
			'wpcc_wpcy_suite_sync'          => '1',
			'wpcc_wpmind_context_proofread' => '1',
		),
	)
);
$assert( 2 === (int) $forged_rules['wpcc_use_permalink'], 'S2 locked rules: free permalink routing stays writable' );
$assert( 0 === (int) $forged_rules['wpcc_wpcy_suite_sync'], 'S2 locked rules: forged wpcc_wpcy_suite_sync=1 rejected' );
$assert( 0 === (int) $forged_rules['wpcc_wpmind_context_proofread'], 'S2 locked rules: forged wpcc_wpmind_context_proofread=1 rejected' );

// Preserve pre-existing 1 values when locked.
$preset_on = array_merge( $base_opts, array( 'wpcc_wpcy_suite_sync' => 1, 'wpcc_wpmind_context_proofread' => 1 ) );
$preserved = WPCC_Settings_IO::merge_from_post(
	$preset_on,
	array(
		'wpcc_form_section' => 'routing',
		'wpcc_options'      => array(
			'wpcc_wpcy_suite_sync'          => '0',
			'wpcc_wpmind_context_proofread' => '0',
		),
	)
);
$assert( 1 === (int) $preserved['wpcc_wpcy_suite_sync'] && 1 === (int) $preserved['wpcc_wpmind_context_proofread'], 'S2 locked rules: preserves pre-existing true values against forged 0' );

// 3. Unlocked state: active filters unlock gates, enable switches, and allow saving.
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
remove_all_filters( 'wenpai_is_wpmind_active' );
add_filter( 'wenpai_is_wp_china_yes_active', static function (): bool { return true; } );
add_filter( 'wenpai_is_wpmind_active', static function (): bool { return true; } );

$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'converter' );
ob_start();
WPCC_Admin_Renderer::render( array( 'admin' => $admin, 'options' => $base_opts, 'is_success' => false, 'is_error' => false, 'message' => '' ) );
$conv_unlocked = (string) ob_get_clean();
$assert( 1 === substr_count( $conv_unlocked, 'data-wenpai-unlock-state="unlocked"' ) && strpos( $conv_unlocked, '已联动' ) !== false, 'S2 unlocked converter tab switches wpmind gate to unlocked + 已联动' );
$assert( 0 === preg_match( '/id="wpcc-field-wpmind-context-proofread"[^>]*disabled/', $conv_unlocked ), 'S2 unlocked converter tab enables wpmind switch' );

$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'rules', 'sub' => 'routing' );
ob_start();
WPCC_Admin_Renderer::render( array( 'admin' => $admin, 'options' => $base_opts, 'is_success' => false, 'is_error' => false, 'message' => '' ) );
$rules_unlocked = (string) ob_get_clean();
$assert( 1 === substr_count( $rules_unlocked, 'data-wenpai-unlock-state="unlocked"' ) && strpos( $rules_unlocked, '已联动' ) !== false, 'S2 unlocked rules tab switches wp-china-yes gate to unlocked + 已联动' );
$assert( 0 === preg_match( '/id="wpcc-field-wpcy-suite-sync"[^>]*disabled/', $rules_unlocked ), 'S2 unlocked rules tab enables wpcy switch' );

$unlocked_conv_save = WPCC_Settings_IO::merge_from_post(
	$base_opts,
	array(
		'wpcc_form_section' => 'converter',
		'wpcc_options'      => array(
			'wpcc_wpmind_context_proofread' => '1',
		),
	)
);
$unlocked_save = WPCC_Settings_IO::merge_from_post(
	$unlocked_conv_save,
	array(
		'wpcc_form_section' => 'routing',
		'wpcc_options'      => array(
			'wpcc_wpcy_suite_sync' => '1',
		),
	)
);
$assert( 1 === (int) $unlocked_save['wpcc_wpcy_suite_sync'] && 1 === (int) $unlocked_save['wpcc_wpmind_context_proofread'], 'S2 unlocked save persists both gated switches across converter and routing' );

// 4. White-label hides wpcy.com and wenpai.org links in unlock gates + Help tab includes wpmind in affiliated_plugins.
$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'help' );
ob_start();
WPCC_Admin_Renderer::render( array( 'admin' => $admin, 'options' => $base_opts, 'is_success' => false, 'is_error' => false, 'message' => '' ) );
$help_aff_html = (string) ob_get_clean();
$assert( strpos( $help_aff_html, '文派心思' ) !== false, 'Help tab affiliated_plugins includes wpmind' );

remove_all_filters( 'wenpai_is_wp_china_yes_active' );
remove_all_filters( 'wenpai_is_wpmind_active' );
add_filter( 'wenpai_is_wp_china_yes_active', static function (): bool { return false; } );
add_filter( 'wenpai_is_wpmind_active', static function (): bool { return false; } );
add_filter(
	'wenpai_plugin_display',
	static function ( array $d, string $slug ): array {
		if ( 'wp-chinese-converter' === $slug ) {
			$d['whitelabel'] = true;
			$d['hide_links'] = true;
		}
		return $d;
	},
	10,
	2
);
$_GET = array( 'page' => 'wp-chinese-converter', 'tab' => 'rules', 'sub' => 'routing' );
ob_start();
WPCC_Admin_Renderer::render( array( 'admin' => $admin, 'options' => $base_opts, 'is_success' => false, 'is_error' => false, 'message' => '' ) );
$rules_wl = (string) ob_get_clean();
$assert( strpos( $rules_wl, 'wpcy.com' ) === false && strpos( $rules_wl, 'wenpai.org' ) === false, 'S2 white-label rules tab hides wpcy.com and wenpai.org links' );
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
remove_all_filters( 'wenpai_is_wpmind_active' );
remove_all_filters( 'wenpai_plugin_display' );

// 5. KPI statbar (#19750): network tools tab replaces handwritten .wpcc-stat-card with native Wenpai_Admin_UI::statbar().
$net_tools_src = (string) file_get_contents( $root . '/includes/network/trait-wpcc-network-tab-tools.php' );
$assert( strpos( $net_tools_src, 'Wenpai_Admin_UI::statbar(' ) !== false && strpos( $net_tools_src, 'wpcc-stat-card' ) === false, 'Network tools tab replaces inline .wpcc-stat-card with native Wenpai_Admin_UI::statbar()' );
$statbar_sample = Wenpai_Admin_UI::statbar_html(
	array(
		'items' => array(
			array( 'label' => '总站点数', 'value' => '3', 'unit' => '个' ),
			array( 'label' => '已激活站点', 'value' => '3', 'unit' => '个' ),
			array( 'label' => '未激活站点', 'value' => '0', 'unit' => '个' ),
		),
	)
);
$assert( strpos( $statbar_sample, 'is-zero' ) !== false, 'Native Wenpai_Admin_UI::statbar() applies .is-zero weakening to zero counts' );

// Verify zero PHP warnings / notices / deprecations occurred throughout the entire suite.
$assert( empty( $php_notices ), 'Zero PHP warnings/notices/deprecations during test execution: ' . implode( ' | ', $php_notices ) );

if ( $failed > 0 ) {
	fwrite( STDERR, "{$failed} failed, {$passed} passed\n" );
	exit( 1 );
}

echo "all passed ({$passed} assertions)\n";
