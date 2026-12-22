<?php
/**
 * WP-CLI Demo command for WP Chinese Converter (DEMO-STD-2026-21):
 *   wp wp-chinese-converter demo seed [--state=empty|demo|error|multisite] [--allow-prod]
 *   wp wp-chinese-converter demo reset [--allow-prod]
 *   wp wp-chinese-converter demo status [--format=table|json|yaml]
 *
 * @package WPChineseConverter\Demo
 */

namespace WPCC\Demo;

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class DemoCliCommand {

	/**
	 * Seed a deterministic WPCC demo fixture state.
	 *
	 * @param array<int, string>   $args       Positional args.
	 * @param array<string, mixed> $assoc_args Named args.
	 * @return void
	 */
	public function seed( array $args, array $assoc_args ): void {
		unset( $args );
		$state      = isset( $assoc_args['state'] ) ? (string) $assoc_args['state'] : 'demo';
		$allow_prod = ! empty( $assoc_args['allow-prod'] );
		$result     = DemoFixtures::seed( $state, $allow_prod );

		if ( function_exists( 'is_wp_error' ) && is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
			return;
		}
		\WP_CLI::success(
			sprintf(
				'WPCC demo fixture seeded (state=%s, backup=%s).',
				(string) $result['state'],
				! empty( $result['has_backup'] ) ? 'saved' : 'none'
			)
		);
	}

	/**
	 * Restore exact pre-demo options and remove all `_wpcc_demo_*` keys.
	 *
	 * @param array<int, string>   $args       Positional args.
	 * @param array<string, mixed> $assoc_args Named args.
	 * @return void
	 */
	public function reset( array $args, array $assoc_args ): void {
		unset( $args );
		$allow_prod = ! empty( $assoc_args['allow-prod'] );
		$result     = DemoFixtures::reset( $allow_prod );

		if ( function_exists( 'is_wp_error' ) && is_wp_error( $result ) ) {
			\WP_CLI::error( $result->get_error_message() );
			return;
		}
		\WP_CLI::success( 'WPCC demo fixtures reset and original options restored.' );
	}

	/**
	 * Display current WPCC demo fixture status.
	 *
	 * @param array<int, string>   $args       Positional args.
	 * @param array<string, mixed> $assoc_args Named args.
	 * @return void
	 */
	public function status( array $args, array $assoc_args ): void {
		unset( $args );
		$status = DemoFixtures::status();
		$format = isset( $assoc_args['format'] ) ? (string) $assoc_args['format'] : 'table';

		if ( 'json' === $format ) {
			\WP_CLI::line( (string) wp_json_encode( $status ) );
			return;
		}
		if ( function_exists( '\WP_CLI\Utils\format_items' ) ) {
			$rows = array(
				array(
					'active'       => $status['active'] ? 'yes' : 'no',
					'state'        => $status['state'],
					'has_backup'   => $status['has_backup'] ? 'yes' : 'no',
					'environment'  => $status['environment'],
					'is_multisite' => $status['is_multisite'] ? 'yes' : 'no',
					'seeded_at'    => $status['seeded_at'],
				),
			);
			\WP_CLI\Utils\format_items( $format, $rows, array( 'active', 'state', 'has_backup', 'environment', 'is_multisite', 'seeded_at' ) );
			return;
		}
		\WP_CLI::line( (string) wp_json_encode( $status ) );
	}
}
