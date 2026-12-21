<?php
declare(strict_types=1);

/**
 * Offline unit tests for WP Chinese Converter (WPCC) root uninstall.php.
 *
 * Run: php tests/unit-uninstall.php
 */

error_reporting( E_ALL );

$root = dirname( __DIR__ );

$GLOBALS['wpcc_u_multisite']       = false;
$GLOBALS['wpcc_u_current_blog']    = 1;
$GLOBALS['wpcc_u_blog_stack']      = array();
$GLOBALS['wpcc_u_options']         = array(
	1 => array(
		'wpcc_options'                       => array( 'wpcc_engine' => 'opencc' ),
		'wpcc_cache_keys'                    => array( 'wpcc_conv_abc', 'wpcc_conv_def' ),
		'wpcc_rewrite_autoflush_ts'          => 1700000000,
		'wpcc_sitemap_rewrite_rules_flushed' => '1',
		'wpcc_rewrite_rules'                 => array( 'zh-tw' ),
		'wpccother_keep'                     => 'preserve',
		'blogname'                           => 'Site 1',
	),
	2 => array(
		'wpcc_options'    => array( 'wpcc_engine' => 'mediawiki' ),
		'wpcc_cache_keys' => array( 'wpcc_conv_b2' ),
		'wpccother_keep'  => 'preserve2',
	),
);
$GLOBALS['wpcc_u_transients']      = array(
	1 => array(
		'wpcc_conv_abc'           => 'cached',
		'wpcc_conv_def'           => 'cached2',
		'wpcc_critical_error_123' => 1,
		'wpccother_trans'         => 'keep',
	),
	2 => array(
		'wpcc_conv_b2'            => 'cached_b2',
		'wpcc_critical_error_456' => 1,
		'wpccother_trans'         => 'keep2',
	),
);
$GLOBALS['wpcc_u_site_options']    = array(
	'wpcc_network_enabled'            => 1,
	'wpcc_network_enforce'            => 1,
	'wpcc_network_controlled_options' => array( 'wpcc_engine' ),
	'wpcc_network_settings'           => array( 'mode' => 'strict' ),
	'wpcc_default_engine'             => 'opencc',
	'wpccother_network_keep'          => 'keep',
);
$GLOBALS['wpcc_u_site_transients'] = array(
	'wpcc_net_cache'      => 'val',
	'wpccother_net_cache' => 'keep',
);
$GLOBALS['wpcc_u_cleared_hooks']   = array();

function is_multisite(): bool {
	return (bool) $GLOBALS['wpcc_u_multisite'];
}
function get_sites( array $args = array() ): array {
	return array( 1, 2 );
}
function switch_to_blog( int $blog_id ): bool {
	$GLOBALS['wpcc_u_blog_stack'][] = $GLOBALS['wpcc_u_current_blog'];
	$GLOBALS['wpcc_u_current_blog'] = $blog_id;
	return true;
}
function restore_current_blog(): bool {
	$GLOBALS['wpcc_u_current_blog'] = (int) array_pop( $GLOBALS['wpcc_u_blog_stack'] );
	return true;
}
function get_option( string $name, $default = false ) {
	$b = $GLOBALS['wpcc_u_current_blog'];
	return array_key_exists( $name, $GLOBALS['wpcc_u_options'][ $b ] ?? array() )
		? $GLOBALS['wpcc_u_options'][ $b ][ $name ]
		: $default;
}
function delete_option( string $name ): bool {
	$b = $GLOBALS['wpcc_u_current_blog'];
	unset( $GLOBALS['wpcc_u_options'][ $b ][ $name ] );
	return true;
}
function delete_transient( string $name ): bool {
	$b = $GLOBALS['wpcc_u_current_blog'];
	unset( $GLOBALS['wpcc_u_transients'][ $b ][ $name ] );
	return true;
}
function delete_site_option( string $name ): bool {
	unset( $GLOBALS['wpcc_u_site_options'][ $name ] );
	return true;
}
function delete_site_transient( string $name ): bool {
	unset( $GLOBALS['wpcc_u_site_transients'][ $name ] );
	return true;
}
function _get_cron_array(): array {
	return array(
		time() => array(
			'wpcc_cleanup_cron' => array(),
			'other_plugin_cron' => array(),
		),
	);
}
function wp_clear_scheduled_hook( string $hook ): int {
	$GLOBALS['wpcc_u_cleared_hooks'][] = $hook;
	return 1;
}

$GLOBALS['wpdb'] = new class() {
	public string $options  = 'wp_options';
	public string $sitemeta = 'wp_sitemeta';
	public function esc_like( string $text ): string {
		return addcslashes( $text, '_%\\' );
	}
	public function prepare( string $query, ...$args ): string {
		foreach ( $args as $arg ) {
			$query = preg_replace( '/%s/', "'" . (string) $arg . "'", $query, 1 );
		}
		return (string) $query;
	}
	public function get_col( string $sql ): array {
		$b = $GLOBALS['wpcc_u_current_blog'];
		if ( false !== strpos( $sql, 'wp_sitemeta' ) ) {
			$out = array();
			foreach ( array_keys( $GLOBALS['wpcc_u_site_transients'] ) as $k ) {
				if ( 0 === strpos( $k, 'wpcc_' ) ) {
					$out[] = '_site_transient_' . $k;
				}
			}
			return $out;
		}
		$out = array();
		foreach ( array_keys( $GLOBALS['wpcc_u_transients'][ $b ] ?? array() ) as $k ) {
			if ( 0 === strpos( $k, 'wpcc_' ) ) {
				$out[] = '_transient_' . $k;
			}
		}
		return $out;
	}
	public function query( string $sql ): int {
		return 1;
	}
};

$assertions = 0;
$assert     = static function ( bool $cond, string $msg ) use ( &$assertions ): void {
	++$assertions;
	if ( ! $cond ) {
		fwrite( STDERR, "FAIL #{$assertions}: {$msg}\n" );
		exit( 1 );
	}
	echo "ok {$assertions} - {$msg}\n";
};

define( 'WP_UNINSTALL_PLUGIN', 'wp-chinese-converter/wp-chinese-converter.php' );

// 1. Single-site uninstall.
require $root . '/uninstall.php';
$assert( ! isset( $GLOBALS['wpcc_u_options'][1]['wpcc_options'] ), 'single-site deletes wpcc_options' );
$assert( ! isset( $GLOBALS['wpcc_u_options'][1]['wpcc_cache_keys'] ), 'single-site deletes wpcc_cache_keys' );
$assert( ! isset( $GLOBALS['wpcc_u_options'][1]['wpcc_rewrite_autoflush_ts'] ), 'single-site deletes wpcc_rewrite_autoflush_ts' );
$assert( ! isset( $GLOBALS['wpcc_u_options'][1]['wpcc_sitemap_rewrite_rules_flushed'] ), 'single-site deletes wpcc_sitemap_rewrite_rules_flushed' );
$assert( 'preserve' === ( $GLOBALS['wpcc_u_options'][1]['wpccother_keep'] ?? '' ) && 'Site 1' === ( $GLOBALS['wpcc_u_options'][1]['blogname'] ?? '' ), 'single-site preserves adjacent and core options' );
$assert( ! isset( $GLOBALS['wpcc_u_transients'][1]['wpcc_conv_abc'], $GLOBALS['wpcc_u_transients'][1]['wpcc_critical_error_123'] ), 'single-site deletes wpcc_* transients' );
$assert( 'keep' === ( $GLOBALS['wpcc_u_transients'][1]['wpccother_trans'] ?? '' ), 'single-site preserves adjacent transients' );
$assert( in_array( 'wpcc_cleanup_cron', $GLOBALS['wpcc_u_cleared_hooks'], true ) && ! in_array( 'other_plugin_cron', $GLOBALS['wpcc_u_cleared_hooks'], true ), 'clears only wpcc_* cron hooks' );

// 2. Multisite uninstall.
$GLOBALS['wpcc_u_multisite'] = true;
$GLOBALS['wpcc_u_options'][1]['wpcc_options'] = array( 'wpcc_engine' => 'opencc' );
wpcc_uninstall_network_data();
foreach ( array( 1, 2 ) as $bid ) {
	switch_to_blog( $bid );
	wpcc_uninstall_site_data();
	restore_current_blog();
}
$assert( 1 === $GLOBALS['wpcc_u_current_blog'] && empty( $GLOBALS['wpcc_u_blog_stack'] ), 'multisite restores current blog cleanly' );
$assert( ! isset( $GLOBALS['wpcc_u_options'][2]['wpcc_options'] ) && 'preserve2' === ( $GLOBALS['wpcc_u_options'][2]['wpccother_keep'] ?? '' ), 'multisite cleans blog 2 wpcc_* options while preserving adjacent keys' );
$assert( ! isset( $GLOBALS['wpcc_u_transients'][2]['wpcc_conv_b2'], $GLOBALS['wpcc_u_transients'][2]['wpcc_critical_error_456'] ) && 'keep2' === ( $GLOBALS['wpcc_u_transients'][2]['wpccother_trans'] ?? '' ), 'multisite cleans blog 2 wpcc_* transients' );
$assert( ! isset( $GLOBALS['wpcc_u_site_options']['wpcc_network_enabled'], $GLOBALS['wpcc_u_site_options']['wpcc_network_settings'], $GLOBALS['wpcc_u_site_options']['wpcc_default_engine'] ) && 'keep' === ( $GLOBALS['wpcc_u_site_options']['wpccother_network_keep'] ?? '' ), 'multisite cleans network wpcc_* site options while preserving adjacent keys' );
$assert( ! isset( $GLOBALS['wpcc_u_site_transients']['wpcc_net_cache'] ) && 'keep' === ( $GLOBALS['wpcc_u_site_transients']['wpccother_net_cache'] ?? '' ), 'multisite cleans network wpcc_* site transients while preserving adjacent keys' );

echo "PASS: {$assertions} uninstall assertions\n";
