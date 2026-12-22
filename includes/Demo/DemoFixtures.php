<?php
/**
 * Idempotent Demo-Data Fixture Seeder & Exact Snapshot Restorer for WPCC (DEMO-STD-2026-21).
 *
 * Strictly zero external HTTP, zero PII, refuses `production` without `--allow-prod`.
 *
 * @package WPChineseConverter\Demo
 */

namespace WPCC\Demo;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class DemoFixtures {

	public const BACKUP_OPTION  = '_wpcc_demo_backup';
	public const STATE_OPTION   = '_wpcc_demo_state';
	public const STATS_OPTION   = '_wpcc_demo_stats';
	private const MISSING_TOKEN = '__wpcc_demo_option_absent__';

	/**
	 * Refuse demo mutations in `production` unless `$allow_prod` is explicitly true.
	 *
	 * @param bool $allow_prod Allow override.
	 * @return true|\WP_Error
	 */
	public static function check_environment_guard( bool $allow_prod = false ) {
		$env = function_exists( 'wp_get_environment_type' ) ? (string) wp_get_environment_type() : 'local';
		if ( 'production' === $env && ! $allow_prod ) {
			return new \WP_Error(
				'wpcc_demo_prod_blocked',
				__( '当前环境为生产环境（production），已拒绝写入演示数据；如确认操作请显式传入 --allow-prod。', 'wp-chinese-converter' )
			);
		}
		return true;
	}

	/**
	 * Seed deterministic demo fixture state idempotently.
	 *
	 * @param string $state      'empty'|'demo'|'error'|'multisite'
	 * @param bool   $allow_prod Allow execution in production.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function seed( string $state = 'demo', bool $allow_prod = false ) {
		$guard = self::check_environment_guard( $allow_prod );
		if ( function_exists( 'is_wp_error' ) && is_wp_error( $guard ) ) {
			return $guard;
		}
		$clean_state = strtolower( trim( $state ) );
		if ( ! in_array( $clean_state, DemoCatalog::STATES, true ) ) {
			return new \WP_Error(
				'wpcc_demo_invalid_state',
				sprintf(
					/* translators: %s: comma-separated valid demo states */
					__( '无效的演示状态，可选值为：%s', 'wp-chinese-converter' ),
					implode( ', ', DemoCatalog::STATES )
				)
			);
		}

		self::ensure_backup_snapshot( 'multisite' === $clean_state );

		$fixture = DemoCatalog::fixture_for_state( $clean_state );
		update_option( 'wpcc_options', $fixture['options'] );
		if ( class_exists( 'WPCC_Settings_IO', false ) ) {
			\WPCC_Settings_IO::sync_config_singleton( $fixture['options'] );
		}
		$GLOBALS['wpcc_options'] = $fixture['options'];

		if ( 'multisite' === $clean_state ) {
			self::apply_multisite_fixture( $fixture );
		}

		update_option(
			self::STATE_OPTION,
			array(
				'state'     => $clean_state,
				'seeded_at' => gmdate( 'c' ),
			),
			false
		);
		update_option( self::STATS_OPTION, $fixture['stats'], false );

		\WPCC_Multisite_Store::reset_for_tests();
		return self::status();
	}

	/**
	 * Restore exact pre-demo options and remove all `_wpcc_demo_*` keys.
	 *
	 * @param bool $allow_prod Allow execution in production.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function reset( bool $allow_prod = false ) {
		$guard = self::check_environment_guard( $allow_prod );
		if ( function_exists( 'is_wp_error' ) && is_wp_error( $guard ) ) {
			return $guard;
		}

		$backup = get_option( self::BACKUP_OPTION, self::MISSING_TOKEN );
		if ( is_array( $backup ) ) {
			if ( isset( $backup['site'] ) && is_array( $backup['site'] ) ) {
				self::restore_option_map( $backup['site'], false );
			}
			if ( isset( $backup['network'] ) && is_array( $backup['network'] ) && function_exists( 'update_site_option' ) ) {
				self::restore_option_map( $backup['network'], true );
			}
			if ( isset( $backup['blog_2'] ) && is_array( $backup['blog_2'] ) && self::has_blog( 2 ) ) {
				switch_to_blog( 2 );
				try {
					self::restore_option_map( $backup['blog_2'], false );
				} finally {
					restore_current_blog();
				}
			}
		}

		$demo_keys = array( self::BACKUP_OPTION, self::STATE_OPTION, self::STATS_OPTION );
		array_map( 'delete_option', $demo_keys );
		if ( self::has_blog( 2 ) ) {
			switch_to_blog( 2 );
			try {
				array_map( 'delete_option', $demo_keys );
			} finally {
				restore_current_blog();
			}
		}

		\WPCC_Multisite_Store::reset_for_tests();
		$restored = get_option( 'wpcc_options', array() );
		if ( is_array( $restored ) && class_exists( 'WPCC_Settings_IO', false ) ) {
			\WPCC_Settings_IO::sync_config_singleton( $restored );
		}
		return self::status();
	}

	/**
	 * Return read-only status of the demo fixture pack.
	 *
	 * @return array{active: bool, state: string, has_backup: bool, environment: string, is_multisite: bool, seeded_at: string}
	 */
	public static function status(): array {
		$meta       = get_option( self::STATE_OPTION, self::MISSING_TOKEN );
		$backup     = get_option( self::BACKUP_OPTION, self::MISSING_TOKEN );
		$has_meta   = is_array( $meta ) && ! empty( $meta['state'] );
		$has_backup = is_array( $backup );
		$env        = function_exists( 'wp_get_environment_type' ) ? (string) wp_get_environment_type() : 'local';

		return array(
			'active'       => $has_meta,
			'state'        => $has_meta ? (string) $meta['state'] : 'none',
			'has_backup'   => $has_backup,
			'environment'  => $env,
			'is_multisite' => function_exists( 'is_multisite' ) && is_multisite(),
			'seeded_at'    => $has_meta && isset( $meta['seeded_at'] ) ? (string) $meta['seeded_at'] : '',
		);
	}

	/**
	 * Return optional controlled diagnostic notice for `error` demo state.
	 *
	 * @return array{level: string, text: string}|null
	 */
	public static function active_notice(): ?array {
		$demo = function_exists( 'get_option' ) ? get_option( self::STATS_OPTION, false ) : false;
		if ( ! is_array( $demo ) || empty( $demo['notice_text'] ) ) {
			return null;
		}
		return array(
			'level' => ! empty( $demo['notice_level'] ) ? (string) $demo['notice_level'] : 'warn',
			'text'  => (string) $demo['notice_text'],
		);
	}

	/**
	 * Capture pre-demo snapshot once without overwriting an existing backup.
	 *
	 * @param bool $include_network Include network site_options.
	 * @return void
	 */
	private static function ensure_backup_snapshot( bool $include_network ): void {
		if ( is_array( get_option( self::BACKUP_OPTION, self::MISSING_TOKEN ) ) ) {
			return;
		}
		$snapshot = array(
			'captured_at' => gmdate( 'c' ),
			'site'        => self::capture_option_map( DemoCatalog::tracked_site_options(), false ),
		);
		$is_ms = function_exists( 'is_multisite' ) && is_multisite();
		if ( ( $is_ms || $include_network ) && function_exists( 'get_site_option' ) ) {
			$snapshot['network'] = self::capture_option_map( DemoCatalog::tracked_network_options(), true );
		}
		if ( self::has_blog( 2 ) ) {
			switch_to_blog( 2 );
			try {
				$snapshot['blog_2'] = self::capture_option_map( DemoCatalog::tracked_site_options(), false );
			} finally {
				restore_current_blog();
			}
		}
		update_option( self::BACKUP_OPTION, $snapshot, false );
	}

	/**
	 * Capture existence and exact values for a list of option keys.
	 *
	 * @param string[] $keys       Option keys.
	 * @param bool     $is_network Read site_option when true.
	 * @return array<string, array{exists: bool, value: mixed}>
	 */
	private static function capture_option_map( array $keys, bool $is_network ): array {
		$map = array();
		foreach ( $keys as $key ) {
			$val         = $is_network ? get_site_option( $key, self::MISSING_TOKEN ) : get_option( $key, self::MISSING_TOKEN );
			$map[ $key ] = array(
				'exists' => self::MISSING_TOKEN !== $val,
				'value'  => self::MISSING_TOKEN !== $val ? $val : null,
			);
		}
		return $map;
	}

	/**
	 * Restore option map exactly, deleting keys absent prior to seeding.
	 *
	 * @param array<string, array{exists: bool, value: mixed}> $map        Snapshot map.
	 * @param bool                                             $is_network Restore site_option when true.
	 * @return void
	 */
	private static function restore_option_map( array $map, bool $is_network ): void {
		foreach ( $map as $key => $entry ) {
			if ( ! empty( $entry['exists'] ) ) {
				$is_network ? update_site_option( $key, $entry['value'] ) : update_option( $key, $entry['value'] );
			} elseif ( $is_network && function_exists( 'delete_site_option' ) ) {
				delete_site_option( $key );
			} else {
				delete_option( $key );
			}
		}
	}

	/**
	 * Seed multisite network defaults, locked keys, and blog 2 override.
	 *
	 * @param array<string, mixed> $fixture Fixture payload.
	 * @return void
	 */
	private static function apply_multisite_fixture( array $fixture ): void {
		if ( function_exists( 'update_site_option' ) ) {
			$net_vals = isset( $fixture['network'] ) && is_array( $fixture['network'] ) ? $fixture['network'] : array();
			\WPCC_Multisite_Store::save_network_values( $net_vals );
			update_site_option( \WPCC_Multisite_Store::HIDE_MENU_OPTION, false );
			$locked                    = isset( $fixture['locked'] ) && is_array( $fixture['locked'] ) ? $fixture['locked'] : array();
			$store_net                 = array_merge( \WPCC_Multisite_Store::defaults(), $net_vals );
			$store_net['_network_locked'] = $locked;
			update_site_option( \WPCC_Multisite_Store::STORE_OPTION, $store_net );
			update_site_option( 'wpcc_network_controlled_options', $locked );
		}
		$override = isset( $fixture['blog_2_override'] ) && is_array( $fixture['blog_2_override'] ) ? $fixture['blog_2_override'] : array();
		if ( self::has_blog( 2 ) ) {
			switch_to_blog( 2 );
			try {
				update_option( 'wpcc_options', $override );
				update_option( \WPCC_Multisite_Store::STORE_OPTION, $override, false );
			} finally {
				restore_current_blog();
			}
			return;
		}
		update_option( \WPCC_Multisite_Store::STORE_OPTION, $override, false );
	}

	/**
	 * Whether a target multisite blog ID exists and can be switched to.
	 *
	 * @param int $blog_id Blog ID.
	 * @return bool
	 */
	private static function has_blog( int $blog_id ): bool {
		return function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site' )
			&& function_exists( 'switch_to_blog' ) && function_exists( 'restore_current_blog' ) && (bool) get_site( $blog_id );
	}
}
