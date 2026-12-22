<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once dirname( __DIR__ ) . '/includes/class-wpcc-abilities.php';
require_once dirname( __DIR__ ) . '/includes/class-wpcc-updater.php';

if ( ! function_exists( 'wp_register_ability_category' ) ) {
	function wp_register_ability_category( string $slug, array $args ): bool {
		$GLOBALS['wpcc_test_ability_categories'][ $slug ] = $args;
		return true;
	}
}

if ( ! function_exists( 'wp_has_ability_category' ) ) {
	function wp_has_ability_category( string $slug ): bool {
		return isset( $GLOBALS['wpcc_test_ability_categories'][ $slug ] );
	}
}

if ( ! function_exists( 'wp_register_ability' ) ) {
	function wp_register_ability( string $name, array $args ): bool {
		$GLOBALS['wpcc_test_abilities'][ $name ] = $args;
		return true;
	}
}

if ( ! function_exists( 'wp_has_ability' ) ) {
	function wp_has_ability( string $name ): bool {
		return isset( $GLOBALS['wpcc_test_abilities'][ $name ] );
	}
}

if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( string $cap ): bool {
		return 'manage_options' === $cap && ! empty( $GLOBALS['wpcc_test_can_manage'] );
	}
}

if ( ! function_exists( 'get_site_transient' ) ) {
	function get_site_transient( string $key ) {
		return $GLOBALS['wpcc_test_site_transients'][ $key ] ?? false;
	}
}

if ( ! function_exists( 'set_site_transient' ) ) {
	function set_site_transient( string $key, $value, int $ttl = 0 ): bool {
		unset( $ttl );
		$GLOBALS['wpcc_test_site_transients'][ $key ] = $value;
		return true;
	}
}

if ( ! function_exists( 'delete_site_transient' ) ) {
	function delete_site_transient( string $key ): bool {
		unset( $GLOBALS['wpcc_test_site_transients'][ $key ] );
		return true;
	}
}

final class AbilitiesAndUpdaterTest extends TestCase {

	protected function setUp(): void {
		$GLOBALS['wpcc_test_options']            = array();
		$GLOBALS['wpcc_test_filters']            = array();
		$GLOBALS['wpcc_test_ability_categories'] = array();
		$GLOBALS['wpcc_test_abilities']          = array();
		$GLOBALS['wpcc_test_site_transients']    = array();
		$GLOBALS['wpcc_test_can_manage']           = false;
		WPCC_Abilities::eco_service_guard( true );
	}

	public function testCategoryAndStatusAbilityRegistration(): void {
		WPCC_Abilities::register_category();
		WPCC_Abilities::register_abilities();

		self::assertArrayHasKey( 'wenpai', $GLOBALS['wpcc_test_ability_categories'] );
		self::assertArrayHasKey( 'wp-chinese-converter/status', $GLOBALS['wpcc_test_abilities'] );

		$ability = $GLOBALS['wpcc_test_abilities']['wp-chinese-converter/status'];
		self::assertSame( 'wenpai', $ability['category'] );
		self::assertTrue( $ability['meta']['annotations']['readonly'] );
		self::assertFalse( $ability['meta']['annotations']['destructive'] );
		self::assertTrue( $ability['meta']['annotations']['idempotent'] );
	}

	public function testPermissionCallbackRequiresManageOptions(): void {
		$GLOBALS['wpcc_test_can_manage'] = false;
		self::assertFalse( WPCC_Abilities::check_permission() );

		$GLOBALS['wpcc_test_can_manage'] = true;
		self::assertTrue( WPCC_Abilities::check_permission() );
	}

	public function testEcoServiceGuardLocksTier0WpbridgeUpdates(): void {
		$guard = WPCC_Abilities::eco_service_guard( true );
		self::assertNotNull( $guard );
		self::assertTrue( \WenPai\PluginCore\Registry\EcosystemCatalog::has( 'wpbridge_updates' ) );
		self::assertTrue( WPCC_Abilities::is_eco_service_enabled( 'wpbridge_updates' ) );

		$result = $guard->set_service_enabled( 'wpbridge_updates', false );
		self::assertInstanceOf( WP_Error::class, $result );
	}

	public function testExecuteStatusReturnsSanitizedConfiguration(): void {
		$GLOBALS['wpcc_test_options']['wpcc_options'] = array(
			'wpcc_engine'                  => 'opencc',
			'wpcc_use_fullpage_conversion' => 1,
			'wpcc_used_langs'              => array( 'zh-cn', 'zh-tw', 'zh-hk', '../bad' ),
			'wpcc_search_conversion'       => 1,
			'wpcc_use_permalink'           => 2,
		);

		$status = WPCC_Abilities::execute_status();

		self::assertSame( 'wp-chinese-converter', $status['plugin'] );
		self::assertSame( 'fullpage', $status['conversion_mode'] );
		self::assertSame( 'opencc', $status['engine'] );
		self::assertTrue( $status['opencc_available'] );
		self::assertSame( array( 'zh-cn', 'zh-tw', 'zh-hk' ), $status['enabled_variants'] );
		self::assertTrue( $status['fullpage_conversion'] );
		self::assertTrue( $status['search_conversion'] );
		self::assertSame( 2, $status['permalink_mode'] );
		self::assertTrue( $status['eco_services']['wpbridge_updates'] );
	}

	public function testUpdaterDelegatesToPluginCoreUpdaterClient(): void {
		$updater = new WPCC_Updater( 'wp-chinese-converter/wp-chinese-converter.php', '1.5.2' );
		self::assertInstanceOf( \WenPai\PluginCore\Updater\UpdaterClient::class, $updater->get_core_client() );
		self::assertTrue( WPCC_Abilities::execute_status()['updater_via_plugincore'] );

		$media = WPCC_Updater::normalize_update_assets(
			array(
				'svg' => 'https://updates.wenpai.net/icon.svg',
				'2x'  => 'https://updates.wenpai.net/icon.png',
			),
			'https://example.invalid/bad'
		);
		self::assertArrayNotHasKey( 'svg', $media['icons'] );
		self::assertSame( 'https://updates.wenpai.net/icon.png', $media['icons']['2x'] );
		self::assertSame( WPCC_Updater::PLUGIN_HOME_URL, $media['url'] );
	}

	public function testUpdaterHonorsOverrideFilters(): void {
		add_filter(
			'wpcc_updater_override',
			static function (): bool {
				return true;
			}
		);
		$updater = new WPCC_Updater( 'wp-chinese-converter/wp-chinese-converter.php', '1.5.2' );
		self::assertArrayNotHasKey( 'update_plugins_updates.wenpai.net', $GLOBALS['wpcc_test_filters'] ?? array() );
		self::assertInstanceOf( \WenPai\PluginCore\Updater\UpdaterClient::class, $updater->get_core_client() );
	}
}
