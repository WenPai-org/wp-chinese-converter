<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Wave-4A Lane 1 regression tests:
 * - Bedrock-safe wpcc_DIR_URL via plugin_dir_url( __FILE__ ) with zero hardcoded /wp-content/plugins/wp-chinese-converter/
 * - Conditional frontend block asset enqueueing (zero <head> blocking wpcc-variant.umd.js / CSS on non-block pages)
 * - Full-page ob_start() boundary guards (AJAX, Cron, REST, XML-RPC, Feed, WP-CLI)
 * - Complete rel="noopener noreferrer" on all target="_blank" links in includes/network/
 */
final class Wave4APerfBedrockAndGuardsTest extends TestCase {

	private string $repoRoot;

	protected function setUp(): void {
		$this->repoRoot = dirname( __DIR__ );
	}

	public function testMainPluginUsesPluginDirUrlWithoutHardcodedWpContentPath(): void {
		$mainSrc = (string) file_get_contents( $this->repoRoot . '/wp-chinese-converter.php' );

		self::assertStringContainsString( "define( 'wpcc_DIR_URL', plugin_dir_url( __FILE__ ) );", $mainSrc );
		self::assertStringNotContainsString( '/wp-content/plugins/wp-chinese-converter/', $mainSrc );

		// Subprocess probe simulating Bedrock custom plugin URL (/app/plugins/wp-chinese-converter/).
		$probe = <<<'PHP'
$repo = $argv[1];
define('ABSPATH', $repo . '/');
class WP_Widget { public function __construct(...$args) {} }
function plugin_dir_url(string $file): string {
    return 'https://bedrock.example.test/app/plugins/' . basename(dirname($file)) . '/';
}
function plugin_dir_path(string $file): string { return rtrim(dirname($file), '/') . '/'; }
function plugin_basename(string $file): string { return basename(dirname($file)) . '/' . basename($file); }
function add_action(...$args): bool { return true; }
function add_filter(...$args): bool { return true; }
function add_shortcode(...$args): void {}
function has_action(...$args): bool { return false; }
function is_multisite(): bool { return false; }
function is_admin(): bool { return false; }
function register_activation_hook(...$args): void {}
function register_deactivation_hook(...$args): void {}
function get_option(string $k, $d = false) { return $d; }
function update_option(string $k, $v, $a = null): bool { return true; }
function apply_filters(string $t, $v) { return $v; }
function sanitize_key(string $k): string { return strtolower($k); }
function wp_unslash($v) { return $v; }
if (!defined('WP_DEBUG')) { define('WP_DEBUG', false); }
require $repo . '/wp-chinese-converter.php';
echo wpcc_DIR_URL;
PHP;
		$cmd    = escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $probe ) . ' ' . escapeshellarg( $this->repoRoot );
		$output = array();
		$code   = 0;
		exec( $cmd, $output, $code );
		self::assertSame( 0, $code );
		self::assertSame( 'https://bedrock.example.test/app/plugins/' . basename( $this->repoRoot ) . '/', trim( implode( "\n", $output ) ) );
	}

	public function testBlocksInitEnqueuesFrontendAssetsConditionallyAndInFooter(): void {
		$probe = <<<'PHP'
$repo = $argv[1];
define('ABSPATH', $repo . '/');
define('wpcc_VERSION', '1.5.2');

$GLOBALS['test_has_blocks'] = [];
$GLOBALS['test_has_shortcode'] = false;
$GLOBALS['test_active_widget'] = false;
$GLOBALS['registered_scripts'] = [];
$GLOBALS['enqueued_scripts'] = [];
$GLOBALS['enqueued_styles'] = ['wpcc-blocks-frontend' => true];
$GLOBALS['dequeued_styles'] = [];

function add_action(...$args): bool { return true; }
function add_filter(...$args): bool { return true; }
function apply_filters(string $tag, $value) { return $value; }
function __(string $t, string $d = ''): string { return $t; }
function plugins_url(string $path = '', string $plugin = ''): string { return 'https://example.test/app/plugins/wp-chinese-converter/' . ltrim($path, '/'); }
function plugin_dir_path(string $file): string { return rtrim(dirname($file), '/') . '/'; }
function wp_script_is(string $handle, string $status = 'enqueued'): bool {
    return $status === 'registered' ? isset($GLOBALS['registered_scripts'][$handle]) : isset($GLOBALS['enqueued_scripts'][$handle]);
}
function wp_register_script(string $handle, string $src, array $deps = [], $ver = false, $in_footer = false): bool {
    $GLOBALS['registered_scripts'][$handle] = ['src' => $src, 'deps' => $deps, 'in_footer' => (bool) $in_footer];
    return true;
}
function wp_enqueue_script($handle, string $src = '', array $deps = [], $ver = false, $in_footer = false): void {
    foreach ((array) $handle as $h) {
        $GLOBALS['enqueued_scripts'][$h] = true;
    }
}
function wp_localize_script(string $handle, string $name, array $data): bool { return true; }
function wp_enqueue_style(string $handle): void { $GLOBALS['enqueued_styles'][$handle] = true; }
function wp_dequeue_style(string $handle): void {
    unset($GLOBALS['enqueued_styles'][$handle]);
    $GLOBALS['dequeued_styles'][$handle] = true;
}
function has_block(string $name, $post = null): bool { return in_array($name, $GLOBALS['test_has_blocks'], true); }
function has_shortcode(string $content, string $tag): bool { return (bool) $GLOBALS['test_has_shortcode']; }
function is_active_widget($cb = false, $id = false, $id_base = false, bool $skip = true) {
    return ($id_base === 'widget_wpcc' && $GLOBALS['test_active_widget']) ? 'sidebar-1' : false;
}
function get_option(string $k, $d = false) { return $d; }

require $repo . '/includes/blocks/blocks-init.php';
$blocks = new WPCC_Blocks();

// Case 1: Page with NO WPCC blocks/widgets/shortcodes -> 0 scripts enqueued, auto-queued block style dequeued
$blocks->enqueue_frontend_assets();
$case1 = [
    'enqueued_scripts' => array_keys($GLOBALS['enqueued_scripts']),
    'enqueued_styles' => array_keys($GLOBALS['enqueued_styles']),
    'dequeued_styles' => array_keys($GLOBALS['dequeued_styles']),
    'variant_in_footer' => $GLOBALS['registered_scripts']['wpcc-variant']['in_footer'] ?? false,
];

// Case 2: Page WITH wpcc/language-switcher block -> enqueues style + footer script (no dashicons)
$GLOBALS['test_has_blocks'] = ['wpcc/language-switcher'];
$blocks->enqueue_frontend_assets();
$case2 = [
    'enqueued_scripts' => array_keys($GLOBALS['enqueued_scripts']),
    'enqueued_styles' => array_keys($GLOBALS['enqueued_styles']),
];

// Case 3: Page WITH wpcc/conversion-status block -> also enqueues dashicons
$GLOBALS['enqueued_scripts'] = [];
$GLOBALS['enqueued_styles'] = [];
$GLOBALS['test_has_blocks'] = ['wpcc/conversion-status'];
$blocks->enqueue_frontend_assets();
$case3 = [
    'enqueued_scripts' => array_keys($GLOBALS['enqueued_scripts']),
    'enqueued_styles' => array_keys($GLOBALS['enqueued_styles']),
];

echo json_encode(['case1' => $case1, 'case2' => $case2, 'case3' => $case3]);
PHP;
		$cmd    = escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $probe ) . ' ' . escapeshellarg( $this->repoRoot );
		$output = array();
		$code   = 0;
		exec( $cmd, $output, $code );
		self::assertSame( 0, $code );

		$res = json_decode( trim( implode( "\n", $output ) ), true );
		self::assertIsArray( $res );
		self::assertSame( array(), $res['case1']['enqueued_scripts'] );
		self::assertSame( array(), $res['case1']['enqueued_styles'] );
		self::assertContains( 'wpcc-blocks-frontend', $res['case1']['dequeued_styles'] );
		self::assertTrue( $res['case1']['variant_in_footer'], 'wpcc-variant must register in footer, never blocking <head>.' );

		self::assertContains( 'wpcc-blocks-frontend', $res['case2']['enqueued_scripts'] );
		self::assertContains( 'wpcc-blocks-frontend', $res['case2']['enqueued_styles'] );
		self::assertNotContains( 'dashicons', $res['case2']['enqueued_styles'] );

		self::assertContains( 'dashicons', $res['case3']['enqueued_styles'] );
	}

	public function testFullpageBufferBoundaryGuardsRejectNonHtmlContexts(): void {
		$cases = array(
			'normal_frontend' => array( 'setup' => '', 'expected' => true ),
			'doing_ajax'      => array( 'setup' => 'function wp_doing_ajax(): bool { return true; }', 'expected' => false ),
			'doing_cron'      => array( 'setup' => 'function wp_doing_cron(): bool { return true; }', 'expected' => false ),
			'rest_request'    => array( 'setup' => "define('REST_REQUEST', true);", 'expected' => false ),
			'xmlrpc_request'  => array( 'setup' => "define('XMLRPC_REQUEST', true);", 'expected' => false ),
			'feed_request'    => array( 'setup' => 'function is_feed(): bool { return true; }', 'expected' => false ),
			'wp_cli'          => array( 'setup' => "define('WP_CLI', true);", 'expected' => false ),
		);

		foreach ( $cases as $name => $spec ) {
			$probe = sprintf(
				'define("ABSPATH", %s); %s require %s; $obj = new class { use WPCC_Main_Request_Trait; }; echo $obj->can_start_fullpage_buffer() ? "1" : "0";',
				var_export( $this->repoRoot . '/', true ),
				$spec['setup'],
				var_export( $this->repoRoot . '/includes/core/trait-wpcc-main-request.php', true )
			);
			$cmd    = escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( $probe );
			$output = array();
			$code   = 0;
			exec( $cmd, $output, $code );
			self::assertSame( 0, $code, "Subprocess failed for {$name}" );
			self::assertSame( $spec['expected'] ? '1' : '0', trim( implode( "\n", $output ) ), "Unexpected guard result for {$name}" );
		}
	}

	public function testNetworkAdminExternalLinksCarryRelNoopenerNoreferrer(): void {
		$networkFiles = glob( $this->repoRoot . '/includes/network/*.php' ) ?: array();
		self::assertNotEmpty( $networkFiles );

		$missing = array();
		foreach ( $networkFiles as $file ) {
			$src = (string) file_get_contents( $file );
			if ( preg_match_all( '/<a\b[^>]*\btarget\s*=\s*["\']_blank["\'][^>]*>/i', $src, $matches ) ) {
				foreach ( $matches[0] as $tag ) {
					$hasRel = preg_match( '/\brel\s*=\s*["\']([^"\']+)["\']/i', $tag, $rm );
					$tokens = $hasRel ? preg_split( '/\s+/', strtolower( trim( $rm[1] ) ) ) ?: array() : array();
					if ( ! in_array( 'noopener', $tokens, true ) || ! in_array( 'noreferrer', $tokens, true ) ) {
						$missing[] = basename( $file ) . ': ' . $tag;
					}
				}
			}
		}

		self::assertSame( array(), $missing );
	}
}
