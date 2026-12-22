<?php
/**
 * Golden Template v0.16.2 + Plugin Core v0.2.0 offline unit suite for WP Chinese Converter:
 *  1. Multisite M1 (MultisiteOptionStore, .wenpai-app Network Admin, scope banner, provenance badges, lock tamper guard, hide subsite menu, wp_delete_site)
 *  2. SuiteRegistrar M1 + D-54 Opt-In Telemetry (UsageBeacon default OFF, zero PII, white-label suppression)
 *  3. Demo-Data Fixture Pack (DemoCatalog, DemoFixtures, DemoCliCommand, production guard, idempotent backup/reset)
 *  4. Declarative Tushuo Recipe (.tushuo/wp-chinese-converter.json + .distignore exclusion)
 *
 * @package WPChineseConverter\Tests
 */

declare(strict_types=1);

error_reporting( E_ALL );

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );
define( 'WP_DEBUG', false );
define( 'wpcc_VERSION', '1.5.2' );
define( 'WPCC_VERSION', '1.5.2' );
define( 'WENPAI_CORE_UNIT_TEST', true );
define( 'DAY_IN_SECONDS', 86400 );
define( 'WEEK_IN_SECONDS', 604800 );

$GLOBALS['wp_version'] = '6.8';

if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		private $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
			$this->data    = $data;
		}
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}

$GLOBALS['wpcc_gt'] = array(
	'blogs'        => array( 1 => array(), 2 => array() ),
	'site_options' => array(),
	'filters'      => array(),
	'crons'        => array(),
	'http_posts'   => array(),
	'menus'        => array(),
	'blog_id'      => 1,
	'blog_stack'   => array(),
	'is_multisite' => false,
	'is_network'   => false,
	'env_type'     => 'local',
	'caps'         => array(
		'manage_options'         => true,
		'manage_network_options' => true,
	),
);

function is_wp_error( $thing ): bool { return $thing instanceof WP_Error; }
function wp_get_environment_type(): string { return (string) $GLOBALS['wpcc_gt']['env_type']; }
function is_multisite(): bool { return (bool) $GLOBALS['wpcc_gt']['is_multisite']; }
function is_network_admin(): bool { return (bool) $GLOBALS['wpcc_gt']['is_network']; }
function is_admin(): bool { return true; }
function current_user_can( string $cap ): bool { return ! empty( $GLOBALS['wpcc_gt']['caps'][ $cap ] ); }
function is_super_admin(): bool { return ! empty( $GLOBALS['wpcc_gt']['caps']['manage_network_options'] ); }
function get_current_blog_id(): int { return (int) $GLOBALS['wpcc_gt']['blog_id']; }
function get_site( $blog_id ) {
	$id = (int) $blog_id;
	return isset( $GLOBALS['wpcc_gt']['blogs'][ $id ] ) ? (object) array( 'blog_id' => $id ) : null;
}
function get_sites( array $args = array() ): array { unset( $args ); return array( 1, 2 ); }
function switch_to_blog( int $blog_id ): bool {
	$GLOBALS['wpcc_gt']['blog_stack'][] = $GLOBALS['wpcc_gt']['blog_id'];
	$GLOBALS['wpcc_gt']['blog_id']      = $blog_id;
	return true;
}
function restore_current_blog(): bool {
	$prev = array_pop( $GLOBALS['wpcc_gt']['blog_stack'] );
	if ( null !== $prev ) {
		$GLOBALS['wpcc_gt']['blog_id'] = (int) $prev;
	}
	return true;
}
function add_filter( string $tag, $cb, int $prio = 10, int $args = 1 ): bool {
	$GLOBALS['wpcc_gt']['filters'][ $tag ][ $prio ][] = array( 'cb' => $cb, 'args' => $args );
	return true;
}
function add_action( string $tag, $cb, int $prio = 10, int $args = 1 ): bool { return add_filter( $tag, $cb, $prio, $args ); }
function remove_filter( string $tag, $cb, int $prio = 10 ): bool {
	if ( empty( $GLOBALS['wpcc_gt']['filters'][ $tag ][ $prio ] ) ) {
		return false;
	}
	foreach ( $GLOBALS['wpcc_gt']['filters'][ $tag ][ $prio ] as $idx => $item ) {
		if ( $item['cb'] === $cb ) {
			unset( $GLOBALS['wpcc_gt']['filters'][ $tag ][ $prio ][ $idx ] );
		}
	}
	return true;
}
function remove_action( string $tag, $cb, int $prio = 10 ): bool { return remove_filter( $tag, $cb, $prio ); }
function remove_all_filters( string $tag ): bool { unset( $GLOBALS['wpcc_gt']['filters'][ $tag ] ); return true; }
function has_filter( string $tag, $cb = false ) {
	if ( empty( $GLOBALS['wpcc_gt']['filters'][ $tag ] ) ) {
		return false;
	}
	if ( false === $cb ) {
		return true;
	}
	foreach ( $GLOBALS['wpcc_gt']['filters'][ $tag ] as $prio => $list ) {
		foreach ( $list as $item ) {
			if ( $item['cb'] === $cb ) {
				return $prio;
			}
		}
	}
	return false;
}
function apply_filters( string $tag, $value, ...$extra ) {
	if ( empty( $GLOBALS['wpcc_gt']['filters'][ $tag ] ) ) {
		return $value;
	}
	ksort( $GLOBALS['wpcc_gt']['filters'][ $tag ] );
	$all = array_merge( array( $value ), $extra );
	foreach ( $GLOBALS['wpcc_gt']['filters'][ $tag ] as $list ) {
		foreach ( $list as $item ) {
			$value  = call_user_func_array( $item['cb'], array_slice( $all, 0, max( 1, (int) $item['args'] ) ) );
			$all[0] = $value;
		}
	}
	return $value;
}
function do_action( string $tag, ...$args ): void {
	if ( empty( $GLOBALS['wpcc_gt']['filters'][ $tag ] ) ) {
		return;
	}
	ksort( $GLOBALS['wpcc_gt']['filters'][ $tag ] );
	foreach ( $GLOBALS['wpcc_gt']['filters'][ $tag ] as $list ) {
		foreach ( $list as $item ) {
			call_user_func_array( $item['cb'], array_slice( $args, 0, (int) $item['args'] ) );
		}
	}
}
function get_option( string $key, $default = false ) {
	$bid = get_current_blog_id();
	return array_key_exists( $key, $GLOBALS['wpcc_gt']['blogs'][ $bid ] ) ? $GLOBALS['wpcc_gt']['blogs'][ $bid ][ $key ] : $default;
}
function update_option( string $key, $value, $autoload = null ): bool {
	unset( $autoload );
	$bid      = get_current_blog_id();
	$old      = $GLOBALS['wpcc_gt']['blogs'][ $bid ][ $key ] ?? false;
	$filtered = apply_filters( 'pre_update_option_' . $key, $value, $old, $key );
	$GLOBALS['wpcc_gt']['blogs'][ $bid ][ $key ] = $filtered;
	return true;
}
function delete_option( string $key ): bool {
	unset( $GLOBALS['wpcc_gt']['blogs'][ get_current_blog_id() ][ $key ] );
	return true;
}
function delete_blog_option( int $blog_id, string $key ): bool {
	unset( $GLOBALS['wpcc_gt']['blogs'][ $blog_id ][ $key ] );
	return true;
}
function get_site_option( string $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['wpcc_gt']['site_options'] ) ? $GLOBALS['wpcc_gt']['site_options'][ $key ] : $default;
}
function update_site_option( string $key, $value ): bool {
	$GLOBALS['wpcc_gt']['site_options'][ $key ] = $value;
	return true;
}
function delete_site_option( string $key ): bool {
	unset( $GLOBALS['wpcc_gt']['site_options'][ $key ] );
	return true;
}
function wp_next_scheduled( string $hook ) { return $GLOBALS['wpcc_gt']['crons'][ $hook ] ?? false; }
function wp_schedule_event( int $ts, string $rec, string $hook ): bool {
	unset( $rec );
	$GLOBALS['wpcc_gt']['crons'][ $hook ] = $ts;
	return true;
}
function wp_clear_scheduled_hook( string $hook ): int {
	unset( $GLOBALS['wpcc_gt']['crons'][ $hook ] );
	return 1;
}
function wp_safe_remote_request( string $url, array $args = array() ): array {
	$pre = apply_filters( 'pre_http_request', array( 'response' => array( 'code' => 202 ), 'headers' => array(), 'body' => '{"ok":true}' ), $args, $url );
	$GLOBALS['wpcc_gt']['http_posts'][] = array( 'url' => $url, 'args' => $args );
	return is_array( $pre ) ? $pre : array( 'response' => array( 'code' => 202 ), 'headers' => array(), 'body' => '{"ok":true}' );
}
function wp_remote_request( string $url, array $args = array() ): array { return wp_safe_remote_request( $url, $args ); }
function wp_remote_retrieve_response_code( array $r ): int { return (int) ( $r['response']['code'] ?? 0 ); }
function wp_remote_retrieve_body( array $r ): string { return (string) ( $r['body'] ?? '' ); }
function wp_remote_retrieve_header( array $r, string $h ): string { return (string) ( $r['headers'][ strtolower( $h ) ] ?? '' ); }
function __( string $t, string $d = '' ): string { unset( $d ); return $t; }
function _x( string $t, string $c = '', string $d = '' ): string { unset( $c, $d ); return $t; }
function esc_html( $t ): string { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $t ): string { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $t ): string { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $t ): string { return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $t ): string { return (string) $t; }
function esc_html__( string $t, string $d = '' ): string { unset( $d ); return esc_html( $t ); }
function esc_html_e( string $t, string $d = '' ): void { echo esc_html__( $t, $d ); }
function esc_attr__( string $t, string $d = '' ): string { unset( $d ); return esc_attr( $t ); }
function esc_attr_e( string $t, string $d = '' ): void { echo esc_attr__( $t, $d ); }
function sanitize_key( string $k ): string { return (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( $k ) ); }
function sanitize_html_class( string $c ): string { return (string) preg_replace( '/[^A-Za-z0-9_-]/', '', $c ); }
function sanitize_text_field( string $s ): string { return trim( strip_tags( $s ) ); }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : ( is_string( $v ) ? stripslashes( $v ) : $v ); }
function wp_parse_args( $a, array $d = array() ): array { return is_array( $a ) ? array_merge( $d, $a ) : $d; }
function wp_json_encode( $d ): string { return (string) json_encode( $d ); }
function wp_kses_post( string $s ): string { return $s; }
function checked( $c, $cur = true, bool $disp = true ): string { $r = (string) $c === (string) $cur ? ' checked="checked"' : ''; if ( $disp ) { echo $r; } return $r; }
function selected( $s, $cur = true, bool $disp = true ): string { $r = (string) $s === (string) $cur ? ' selected="selected"' : ''; if ( $disp ) { echo $r; } return $r; }
function disabled( $d, $cur = true, bool $disp = true ): string { $r = (string) $d === (string) $cur ? ' disabled="disabled"' : ''; if ( $disp ) { echo $r; } return $r; }
function admin_url( string $p = '' ): string { return 'https://example.com/wp-admin/' . ltrim( $p, '/' ); }
function network_admin_url( string $p = '' ): string { return 'https://example.com/wp-admin/network/' . ltrim( $p, '/' ); }
function home_url( string $p = '/' ): string { return 'https://example.com/' . ltrim( $p, '/' ); }
function get_locale(): string { return 'zh_CN'; }
function get_bloginfo( string $k = '' ): string { return 'version' === $k ? '6.8' : 'Demo'; }
function wp_create_nonce( string $a = '' ): string { return 'nonce_' . $a; }
function wp_nonce_field( string $a = '', string $n = '_wpnonce', bool $r = true, bool $e = true ): string {
	unset( $r );
	$h = '<input type="hidden" name="' . esc_attr( $n ) . '" value="nonce_' . esc_attr( $a ) . '">';
	if ( $e ) { echo $h; }
	return $h;
}
function add_query_arg( $k, $v = '' ): string {
	if ( is_array( $k ) ) {
		$base = is_string( $v ) && '' !== $v ? $v : 'https://example.com/wp-admin/options-general.php';
		$sep  = false === strpos( $base, '?' ) ? '?' : '&';
		return $base . $sep . http_build_query( $k );
	}
	return (string) $v;
}
function remove_query_arg( $k, string $u = '' ): string { unset( $k ); return $u; }
function add_options_page( string $pt, string $mt, string $c, string $s, $cb = null ): string {
	unset( $pt, $c, $cb );
	$GLOBALS['wpcc_gt']['menus'][] = array( 'slug' => $s, 'label' => $mt );
	return 'settings_page_' . $s;
}
function plugin_basename( string $f ): string { return 'wp-chinese-converter/' . basename( $f ); }
function register_activation_hook(): void {}
function register_deactivation_hook(): void {}
function has_action( string $t, $cb = false ): bool { return false !== has_filter( $t, $cb ); }

if ( ! class_exists( 'WP_CLI', false ) ) {
	class WP_CLI {
		public static string $last_line    = '';
		public static string $last_success = '';
		public static string $last_error   = '';
		public static function line( string $m ): void { self::$last_line = $m; }
		public static function success( string $m ): void { self::$last_success = $m; }
		public static function error( string $m ): void { self::$last_error = $m; }
		public static function add_command( string $n, $c ): bool { $GLOBALS['wpcc_gt']['cli'][ $n ] = $c; return true; }
	}
}
define( 'WP_CLI', true );

require_once $root . '/lib/wenpai-admin-ui/php/load.php';
require_once $root . '/lib/wenpai-admin-ui/core/load.php';
require_once $root . '/includes/class-wpcc-multisite-store.php';
require_once $root . '/includes/admin/class-wpcc-multisite-ui.php';
require_once $root . '/includes/admin/class-wpcc-telemetry.php';
require_once $root . '/includes/admin/class-wpcc-suite-integration.php';
require_once $root . '/includes/Demo/DemoCatalog.php';
require_once $root . '/includes/Demo/DemoFixtures.php';
require_once $root . '/includes/Demo/DemoCliCommand.php';
require_once $root . '/includes/admin/class-wpcc-settings-io.php';
require_once $root . '/includes/admin/class-wpcc-admin.php';
require_once $root . '/includes/admin/views/class-wpcc-admin-renderer.php';
WPCC_Suite_Integration::init( $root . '/wp-chinese-converter.php' );
\WP_CLI::add_command( 'wp-chinese-converter demo', \WPCC\Demo\DemoCliCommand::class );
do_action( 'plugins_loaded' );

add_filter( 'wenpai_core_pre_resolve_host', static fn() => array( '93.184.216.34' ) );

$passed = 0;
$failed = 0;
$expect = static function ( bool $cond, string $msg ) use ( &$passed, &$failed ): void {
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "[FAIL] {$msg}\n" );
	}
};

use WenPai\PluginCore\Ecosystem\SuiteRegistrar;
use WPCC\Demo\DemoCatalog;
use WPCC\Demo\DemoCliCommand;
use WPCC\Demo\DemoFixtures;

// 1. WP-CLI, SuiteRegistrar M1 & D-54 UsageBeacon Opt-In
$expect( isset( $GLOBALS['wpcc_gt']['cli']['wp-chinese-converter demo'] ), 'WP-CLI registers wp-chinese-converter demo' );
$diag = apply_filters( 'wenpai_site_diagnostics', array() );
$expect(
	isset( $diag['wp-chinese-converter']['multisite'] )
	&& 'M1' === $diag['wp-chinese-converter']['multisite']['profile']
	&& 'network_default_site_override' === $diag['wp-chinese-converter']['multisite']['mode'],
	'SuiteRegistrar exposes multisite M1 profile in wenpai_site_diagnostics'
);

$beacon = SuiteRegistrar::beacon( 'wp-chinese-converter' );
$expect( null !== $beacon && WPCC_Telemetry::CRON_HOOK === $beacon->cron_hook(), 'SuiteRegistrar provisions UsageBeacon with canonical cron hook' );
$expect( false === WPCC_Telemetry::is_opted_in() && false === $beacon->can_send(), 'Telemetry opt-in defaults strictly to false' );
$expect( is_wp_error( $beacon->send() ) && 0 === count( $GLOBALS['wpcc_gt']['http_posts'] ), 'Zero HTTP requests when telemetry is opted out' );

$_GET = array( 'tab' => 'help' );
ob_start();
WPCC_Admin_Renderer::render( array( 'options' => WPCC_Multisite_Store::defaults() ) );
$help_html = (string) ob_get_clean();
$expect(
	false !== strpos( $help_html, 'data-wenpai-telemetry-card="1"' )
	&& false !== strpos( $help_html, 'wpcc_telemetry_opt_in' )
	&& false !== strpos( $help_html, 'updates.wenpai.net' ),
	'Help tab renders D-54 telemetry opt-in card'
);

$wl_fn = static function ( array $d, string $slug ): array {
	if ( 'wp-chinese-converter' === $slug ) {
		$d['whitelabel'] = true;
		$d['hide_links'] = true;
	}
	return $d;
};
add_filter( 'wenpai_plugin_display', $wl_fn, 20, 2 );
ob_start();
WPCC_Admin_Renderer::render( array( 'options' => WPCC_Multisite_Store::defaults() ) );
$help_wl = (string) ob_get_clean();
remove_filter( 'wenpai_plugin_display', $wl_fn, 20 );
$expect( false === strpos( $help_wl, 'data-wenpai-telemetry-card="1"' ), 'White-label mode suppresses D-54 telemetry card' );

WPCC_Telemetry::set_opt_in( true );
$expect( true === WPCC_Telemetry::is_opted_in() && false !== wp_next_scheduled( WPCC_Telemetry::CRON_HOOK ), 'Opt-in schedules weekly beacon cron' );
$payload      = $beacon->build_payload();
$payload_json = (string) json_encode( $payload, JSON_UNESCAPED_UNICODE );
$expect(
	'wp-chinese-converter' === ( $payload['extra']['plugin_slug'] ?? '' )
	&& false === strpos( $payload_json, 'example.com' )
	&& false === strpos( $payload_json, '@' ),
	'UsageBeacon payload contains strictly anonymous feature slugs and zero PII'
);
$send_res = $beacon->send();
$expect( is_array( $send_res ) && ! is_wp_error( $send_res ) && WPCC_Telemetry::ENDPOINT_URL === $GLOBALS['wpcc_gt']['http_posts'][0]['url'], 'UsageBeacon posts to canonical endpoint when opted in' );
WPCC_Telemetry::set_opt_in( false );
$expect( false === wp_next_scheduled( WPCC_Telemetry::CRON_HOOK ), 'Opting out clears scheduled beacon cron' );

// 2. Multisite M1 Governance: Network Admin .wenpai-app, Locks, Provenance, Tamper Guard, Menu Hide
$GLOBALS['wpcc_gt']['is_multisite'] = true;
$GLOBALS['wpcc_gt']['is_network']   = true;
WPCC_Multisite_Store::reset_for_tests();
WPCC_Multisite_Store::register_hooks();

WPCC_Multisite_UI::handle_network_save(
	array(
		'wpcc_options'                      => array(
			'wpcc_engine'               => 'opencc',
			'wpcc_use_permalink'        => '2',
			'wpcc_search_conversion'    => '2',
			'wpcc_enable_hreflang_tags' => '1',
			'wpcc_enable_cache_addon'   => '1',
		),
		'_wenpai_locked_keys'               => array( 'wpcc_engine', 'wpcc_use_permalink' ),
		'_wenpai_hide_subsite_menu_present' => '1',
	)
);
$expect( array( 'wpcc_engine', 'wpcc_use_permalink' ) === WPCC_Multisite_Store::get_locked_keys(), 'Network save persists fine-grained locked keys' );

ob_start();
WPCC_Multisite_UI::render_network_page();
$net_html = (string) ob_get_clean();
$expect(
	false !== strpos( $net_html, 'wenpai-app' )
	&& false !== strpos( $net_html, 'data-wenpai-ms-scope="network"' )
	&& false !== strpos( $net_html, '_wenpai_locked_keys[]' )
	&& false !== strpos( $net_html, '_wenpai_hide_subsite_menu' ),
	'Network Admin renders .wenpai-app with scope banner, inline lock toggles, and hide-subsite-menu row'
);

$GLOBALS['wpcc_gt']['is_network']                     = false;
$GLOBALS['wpcc_gt']['caps']['manage_network_options'] = false;
switch_to_blog( 2 );

$eff2 = WPCC_Multisite_Store::effective_options();
$expect( 'opencc' === $eff2['wpcc_engine'] && 2 === (int) $eff2['wpcc_use_permalink'], 'Subsite blog 2 inherits network defaults' );
$expect( 'network_locked' === WPCC_Multisite_UI::field_provenance( 'wpcc_engine' ), 'Locked key reports network_locked provenance' );
$expect( 'network_default' === WPCC_Multisite_UI::field_provenance( 'wpcc_translate_type' ), 'Inherited key reports network_default provenance' );

// Direct update_option tamper attempt on locked wpcc_engine + unlocked wpcc_translate_type.
update_option(
	'wpcc_options',
	array(
		'wpcc_engine'         => 'mediawiki',
		'wpcc_translate_type' => 1,
	)
);
$raw_b2 = get_option( 'wpcc_options', array() );
$eff_b2 = WPCC_Multisite_Store::effective_options();
$expect(
	! isset( $raw_b2['wpcc_engine'] ) && 'opencc' === $eff_b2['wpcc_engine'] && 1 === (int) $eff_b2['wpcc_translate_type'],
	'Server-side tamper guard strips locked wpcc_engine overwrite while preserving unlocked wpcc_translate_type'
);
$expect( 'site_override' === WPCC_Multisite_UI::field_provenance( 'wpcc_translate_type' ), 'Overridden key reports site_override provenance' );

$_GET = array( 'tab' => 'converter' );
ob_start();
WPCC_Admin_Renderer::render( array( 'options' => $eff_b2 ) );
$sub_html = (string) ob_get_clean();
$expect(
	false !== strpos( $sub_html, 'data-wenpai-ms-scope="site"' )
	&& false !== strpos( $sub_html, '全网锁定' )
	&& false !== strpos( $sub_html, '继承全网' )
	&& false !== strpos( $sub_html, '子站自定义' )
	&& false !== strpos( $sub_html, 'disabled="disabled"' ),
	'Subsite converter view renders scope banner, 全网锁定/继承全网/子站自定义 badges, and disables locked controls'
);

// Subsite menu visibility: hidden for ordinary subsite admin, visible for Super Admin.
$GLOBALS['wpcc_gt']['caps']['manage_network_options'] = true;
WPCC_Multisite_Store::set_subsite_menu_hidden( true );

$GLOBALS['wpcc_gt']['caps']['manage_network_options'] = false;
$expect( true === WPCC_Multisite_Store::should_hide_subsite_menu(), 'should_hide_subsite_menu() is true for subsite admin' );
\Wenpai_Admin_Menu::reset_for_tests();
$adm_sub = new wpcc_Admin();
$expect( false === $adm_sub->register_menu(), 'wpcc_Admin::register_menu hides subsite menu for ordinary subsite admin' );

$GLOBALS['wpcc_gt']['caps']['manage_network_options'] = true;
$expect( false === WPCC_Multisite_Store::should_hide_subsite_menu(), 'should_hide_subsite_menu() stays false for Super Admin' );
$adm_sup = new wpcc_Admin();
$expect( false !== $adm_sup->register_menu(), 'Super Admin retains subsite menu visibility' );
WPCC_Multisite_Store::set_subsite_menu_hidden( false );

restore_current_blog();
do_action( 'wp_delete_site', (object) array( 'blog_id' => 2 ) );
$expect( ! isset( $GLOBALS['wpcc_gt']['blogs'][2]['wpcc_options'] ), 'wp_delete_site cleanup removes deleted subsite wpcc_options' );

// 3. Demo-Data Fixture Pack (DEMO-STD-2026-21)
$GLOBALS['wpcc_gt']['is_multisite'] = false;
WPCC_Multisite_Store::reset_for_tests();
delete_option( 'wpcc_cache_keys' );
update_option( 'wpcc_options', array( 'wpcc_engine' => 'mediawiki', 'nctip' => '客户原有配置' ) );

$GLOBALS['wpcc_gt']['env_type'] = 'production';
$prod_err = DemoFixtures::seed( 'demo', false );
$expect( is_wp_error( $prod_err ) && 'wpcc_demo_prod_blocked' === $prod_err->get_error_code(), 'DemoFixtures::seed refuses production without --allow-prod' );
$expect( is_wp_error( DemoFixtures::reset( false ) ), 'DemoFixtures::reset refuses production without --allow-prod' );

$GLOBALS['wpcc_gt']['env_type'] = 'local';
$cli = new DemoCliCommand();
foreach ( DemoCatalog::STATES as $st ) {
	$cli->seed( array(), array( 'state' => $st ) );
	$cur = DemoFixtures::status();
	$expect( $cur['active'] && $st === $cur['state'] && $cur['has_backup'], "DemoCliCommand seeds state={$st} idempotently" );
}
$cli->reset( array(), array() );
$restored = get_option( 'wpcc_options', array() );
$expect(
	! DemoFixtures::status()['active']
	&& 'mediawiki' === ( $restored['wpcc_engine'] ?? '' )
	&& '客户原有配置' === ( $restored['nctip'] ?? '' )
	&& false === get_option( 'wpcc_cache_keys', false ),
	'DemoCliCommand::reset restores exact pre-demo options'
);
$leaked = array_filter( array_keys( $GLOBALS['wpcc_gt']['blogs'][1] ), static fn( string $k ): bool => 0 === strpos( $k, '_wpcc_demo_' ) );
$expect( array() === $leaked, 'DemoFixtures::reset leaves zero _wpcc_demo_* keys behind' );

// 4. Declarative Tushuo Recipe & .distignore
$tushuo_path = $root . '/.tushuo/wp-chinese-converter.json';
$recipe      = json_decode( (string) file_get_contents( $tushuo_path ), true );
$expect(
	is_array( $recipe )
	&& 'wp-chinese-converter' === ( $recipe['plugin'] ?? '' )
	&& 'tutorial' === ( $recipe['preset'] ?? '' )
	&& false === strpos( (string) ( $recipe['wpAdminPath'] ?? '' ), 'http' )
	&& ! empty( $recipe['shots'] ),
	'.tushuo/wp-chinese-converter.json parses with portable wpAdminPath and preset=tutorial'
);
$has_masks = false;
foreach ( $recipe['shots'] as $shot ) {
	if ( ! empty( $shot['masks'] ) ) {
		$has_masks = true;
	}
	$expect( ! empty( $shot['title'] ) && ! empty( $shot['caption'] ) && ! empty( $shot['marks'] ), 'Tushuo shot ' . ( $shot['name'] ?? '?' ) . ' defines title, caption, and marks' );
}
$expect( $has_masks, '.tushuo/wp-chinese-converter.json includes blur masks' );
$distignore = (string) file_get_contents( $root . '/.distignore' );
$expect( 1 === preg_match( '/^\/?\.tushuo\/?$/m', trim( $distignore ) ), '.distignore excludes .tushuo' );

if ( $failed > 0 ) {
	fwrite( STDERR, "FAILED: {$failed} failed, {$passed} passed\n" );
	exit( 1 );
}
echo "PASS: unit-golden-template-v0162 ({$passed} assertions, 0 failed)\n";
