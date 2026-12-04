<?php
/**
 * 离线单元测试：vendor/autoload.php 缺失优雅降级守卫与 simple_html_dom PHP 8.4 UTF-8 校验。
 */

declare(strict_types=1);

$repo_root = dirname( __DIR__ );
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $repo_root . '/' );
}
$failed    = 0;

$assert = static function ( bool $cond, string $label ) use ( &$failed ): void {
	if ( $cond ) {
		echo "ok  {$label}\n";
	} else {
		$failed++;
		fwrite( STDERR, "FAIL {$label}\n" );
	}
};

// 1. 隔离临时目录复刻主插件入口（无 vendor/autoload.php），验证单站与多站均不 Fatal
$run_missing_vendor_probe = static function ( bool $multisite, bool $can_activate ) use ( $repo_root ): array {
	$tmp_dir = sys_get_temp_dir() . '/wpcc-vendor-guard-' . bin2hex( random_bytes( 6 ) );
	mkdir( $tmp_dir, 0700, true );
	$plugin_copy = $tmp_dir . '/wp-chinese-converter.php';
	copy( $repo_root . '/wp-chinese-converter.php', $plugin_copy );

	$probe_script = $tmp_dir . '/probe.php';
	$ms_lit       = $multisite ? 'true' : 'false';
	$cap_lit      = $can_activate ? 'true' : 'false';
	$code         = <<<PHP
<?php
define('ABSPATH', __DIR__ . '/');
\$GLOBALS['wpcc_hooks'] = array();
function add_action(string \$hook, \$callback, int \$priority = 10, int \$args = 1): bool {
    \$GLOBALS['wpcc_hooks'][\$hook][] = \$callback;
    return true;
}
function is_multisite(): bool { return {$ms_lit}; }
function current_user_can(string \$cap): bool { return \$cap === 'activate_plugins' && {$cap_lit}; }
function esc_html(\$text): string { return htmlspecialchars((string) \$text, ENT_QUOTES, 'UTF-8'); }

require __DIR__ . '/wp-chinese-converter.php';

\$notices = array();
foreach (\$GLOBALS['wpcc_hooks'] as \$hook => \$callbacks) {
    foreach (\$callbacks as \$cb) {
        ob_start();
        \$cb();
        \$notices[\$hook][] = ob_get_clean();
    }
}
echo json_encode(array(
    'hooks'        => array_keys(\$GLOBALS['wpcc_hooks']),
    'notices'      => \$notices,
    'available'    => function_exists('wpcc_is_available') ? wpcc_is_available() : null,
    'main_loaded'  => class_exists('WPCC_Main'),
), JSON_UNESCAPED_UNICODE);
PHP;
	file_put_contents( $probe_script, $code );

	$cmd    = escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( $probe_script ) . ' 2>&1';
	$output = array();
	$exit   = 0;
	exec( $cmd, $output, $exit );

	@unlink( $probe_script );
	@unlink( $plugin_copy );
	@rmdir( $tmp_dir );

	$raw  = trim( implode( "\n", $output ) );
	$data = json_decode( $raw, true );
	return array(
		'exit' => $exit,
		'raw'  => $raw,
		'data' => is_array( $data ) ? $data : null,
	);
};

// 1a. 单站点 + 管理员权限：不崩溃、注册 admin_notices、输出中文错误提示、wpcc_is_available() === false
$single = $run_missing_vendor_probe( false, true );
$assert( $single['exit'] === 0 && is_array( $single['data'] ), 'missing vendor/autoload.php exits cleanly without fatal error (single-site)' );
$assert(
	is_array( $single['data'] ) && in_array( 'admin_notices', $single['data']['hooks'], true ) && ! in_array( 'network_admin_notices', $single['data']['hooks'], true ),
	'registers admin_notices only on single-site'
);
$single_html = is_array( $single['data'] ) ? (string) ( $single['data']['notices']['admin_notices'][0] ?? '' ) : '';
$assert(
	strpos( $single_html, 'notice-error' ) !== false && strpos( $single_html, 'vendor/autoload.php' ) !== false,
	'renders escaped Chinese error notice mentioning vendor/autoload.php'
);
$assert(
	is_array( $single['data'] ) && $single['data']['available'] === false && $single['data']['main_loaded'] === false,
	'wpcc_is_available() returns false and WPCC_Main stays unloaded when vendor is missing'
);

// 1b. 多站点 + 管理员权限：同时注册 admin_notices 与 network_admin_notices
$multi = $run_missing_vendor_probe( true, true );
$assert(
	$multi['exit'] === 0
		&& is_array( $multi['data'] )
		&& in_array( 'admin_notices', $multi['data']['hooks'], true )
		&& in_array( 'network_admin_notices', $multi['data']['hooks'], true ),
	'registers both admin_notices and network_admin_notices on multisite'
);

// 1c. 非管理员用户：不向普通用户渲染依赖报错
$non_admin      = $run_missing_vendor_probe( false, false );
$non_admin_html = is_array( $non_admin['data'] ) ? (string) ( $non_admin['data']['notices']['admin_notices'][0] ?? '' ) : '';
$assert( $non_admin['exit'] === 0 && $non_admin_html === '', 'does not render dependency notice to non-admin users' );

// 2. simple_html_dom.php 零 utf8_encode/utf8_decode 残留，且 is_utf8() 在 PHP 8.4 下零弃用警告
$dom_file = $repo_root . '/includes/core/simple_html_dom.php';
$dom_src  = (string) file_get_contents( $dom_file );
$assert(
	strpos( $dom_src, 'utf8_encode(' ) === false && strpos( $dom_src, 'utf8_decode(' ) === false,
	'simple_html_dom.php has zero utf8_encode/utf8_decode calls'
);

$deprecations = array();
set_error_handler(
	static function ( int $errno, string $errstr ) use ( &$deprecations ): bool {
		if ( $errno === E_DEPRECATED || $errno === E_USER_DEPRECATED ) {
			$deprecations[] = $errstr;
		}
		return false;
	}
);
require_once $dom_file;
$assert( simple_html_dom_node::is_utf8( 'Hello World 123' ) === true, 'is_utf8 accepts valid ASCII' );
$assert( simple_html_dom_node::is_utf8( '文派繁簡轉換測試 2026' ) === true, 'is_utf8 accepts valid Chinese UTF-8' );
$assert( simple_html_dom_node::is_utf8( '' ) === true, 'is_utf8 accepts empty string' );
$assert( simple_html_dom_node::is_utf8( "\xFF\xFE\x80" ) === false, 'is_utf8 rejects invalid raw byte sequence' );
$assert( simple_html_dom_node::is_utf8( "\xC3\x28" ) === false, 'is_utf8 rejects truncated 2-byte sequence' );
$assert( simple_html_dom_node::is_utf8( "\xE2\x82\x28" ) === false, 'is_utf8 rejects malformed 3-byte sequence' );
restore_error_handler();
$assert( count( $deprecations ) === 0, 'zero PHP 8.4 deprecation warnings during simple_html_dom UTF-8 checks' );

if ( $failed > 0 ) {
	fwrite( STDERR, "\nFAILED: {$failed} assertion(s)\n" );
	exit( 1 );
}

echo "\nALL PASSED\n";
