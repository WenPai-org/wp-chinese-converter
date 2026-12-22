<?php
/**
 * SuiteRegistrar M1 registration & D-54 opt-in UsageBeacon integration for WP Chinese Converter.
 *
 * Strictly opt-in (default OFF), zero PII, white-label suppressed.
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class WPCC_Telemetry {

	public const OPT_IN_OPTION = 'wpcc_telemetry_opt_in';
	public const POST_ACTION   = 'wpcc_save_telemetry';
	public const NONCE_ACTION  = 'wpcc_telemetry_opt_in';
	public const ENDPOINT_URL  = 'https://updates.wenpai.net/api/v1/telemetry';
	public const CRON_HOOK     = 'wenpai_core_usage_beacon_wp_chinese_converter';

	/**
	 * Whether admin_post handler has been registered.
	 *
	 * @var bool
	 */
	private static bool $initialized = false;

	/**
	 * Register SuiteRegistrar spec and admin_post handler idempotently.
	 *
	 * @return void
	 */
	public static function init(): void {
		self::register_suite();
		if ( self::$initialized || ! function_exists( 'add_action' ) ) {
			return;
		}
		add_action( 'admin_post_' . self::POST_ACTION, array( __CLASS__, 'handle_post_save' ) );
		self::$initialized = true;
	}

	/**
	 * Reset initialization flag for isolated unit tests.
	 *
	 * @return void
	 */
	public static function reset_for_tests(): void {
		self::$initialized = false;
	}

	/**
	 * Whether user explicitly opted into anonymous usage telemetry (default false).
	 *
	 * @return bool
	 */
	public static function is_opted_in(): bool {
		$val = function_exists( 'get_option' ) ? get_option( self::OPT_IN_OPTION, false ) : false;
		if ( is_bool( $val ) ) {
			return $val;
		}
		if ( is_int( $val ) ) {
			return 1 === $val;
		}
		if ( is_string( $val ) ) {
			return in_array( strtolower( trim( $val ) ), array( '1', 'true', 'yes', 'on' ), true );
		}
		return false;
	}

	/**
	 * Update opt-in preference (non-autoload), sync EcoServiceGuard, and reconcile UsageBeacon cron.
	 *
	 * @param bool $enabled Desired opt-in state.
	 * @return bool
	 */
	public static function set_opt_in( bool $enabled ): bool {
		if ( function_exists( 'update_option' ) ) {
			update_option( self::OPT_IN_OPTION, $enabled ? 1 : 0, false );
		}
		if ( class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
			$guard = new \WenPai\PluginCore\Ecosystem\EcoServiceGuard( WPCC_Suite_Integration::SLUG, array( 'telemetry_usage' ) );
			$guard->set_service_enabled( 'telemetry_usage', $enabled );
		}
		if ( class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon( WPCC_Suite_Integration::SLUG );
			if ( null !== $beacon ) {
				$beacon->register_cron();
			}
		}
		return true;
	}

	/**
	 * Register WPCC with WenPai\PluginCore\Ecosystem\SuiteRegistrar (M1 + UsageBeacon).
	 *
	 * @return bool
	 */
	public static function register_suite(): bool {
		if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			$loader = dirname( __DIR__, 2 ) . '/lib/wenpai-admin-ui/core/load.php';
			if ( is_readable( $loader ) ) {
				require_once $loader;
			}
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) && ! ( defined( 'WPINC' ) && function_exists( 'did_action' ) && ! did_action( 'plugins_loaded' ) ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
				wenpai_plugin_core_boot();
			}
		}
		if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
			return false;
		}

		\WenPai\PluginCore\Ecosystem\SuiteRegistrar::register(
			array(
				'slug'              => WPCC_Suite_Integration::SLUG,
				'name'              => '文派译词',
				'plugin_name'       => 'WPCC',
				'version'           => defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2',
				'homepage_url'      => WPCC_Suite_Integration::HOMEPAGE_URL,
				'docs_url'          => WPCC_Suite_Integration::DOCS_URL,
				'support_url'       => WPCC_Suite_Integration::default_feedback_url(),
				'multisite_profile' => 'M1',
				'store'             => class_exists( 'WPCC_Multisite_Store', false ) ? WPCC_Multisite_Store::store() : null,
				'diagnostics'       => array( __CLASS__, 'diagnostics_payload' ),
				'status'            => array( __CLASS__, 'suite_status_payload' ),
				'telemetry'         => self::beacon_spec(),
			)
		);
		return true;
	}

	/**
	 * Build secret-free diagnostic payload for SuiteRegistrar.
	 *
	 * @return array<string, mixed>
	 */
	public static function diagnostics_payload(): array {
		$snap = WPCC_Suite_Integration::collect_diagnostics_snapshot();
		return array(
			'version' => $snap['version'],
			'health'  => $snap['state'],
			'summary' => $snap['summary'],
		);
	}

	/**
	 * Build SuiteRegistrar service status payload.
	 *
	 * @return array<string, string>
	 */
	public static function suite_status_payload(): array {
		$snap = WPCC_Suite_Integration::collect_diagnostics_snapshot();
		return array(
			'status'       => $snap['state'],
			'summary'      => $snap['summary'],
			'action_label' => 'ok' === $snap['state'] ? __( '管理设置', 'wp-chinese-converter' ) : __( '前往配置', 'wp-chinese-converter' ),
			'action_url'   => WPCC_Suite_Integration::settings_url( array( 'tab' => 'converter' ) ),
		);
	}

	/**
	 * Return UsageBeacon telemetry specification.
	 *
	 * @return array<string, mixed>
	 */
	public static function beacon_spec(): array {
		return array(
			'endpoint'          => self::ENDPOINT_URL,
			'opt_in_option'     => self::OPT_IN_OPTION,
			'features_callback' => array( __CLASS__, 'enabled_features' ),
		);
	}

	/**
	 * Return strictly zero-PII active feature identifiers.
	 *
	 * @return string[]
	 */
	public static function enabled_features(): array {
		$opts     = class_exists( 'WPCC_Multisite_Store', false ) ? WPCC_Multisite_Store::effective_options() : array();
		$engine   = ( isset( $opts['wpcc_engine'] ) && 'opencc' === $opts['wpcc_engine'] ) ? 'engine_opencc' : 'engine_mediawiki';
		$features = array( $engine );

		$perm = (int) ( $opts['wpcc_use_permalink'] ?? 0 );
		$features[] = 2 === $perm ? 'permalink_prefix' : ( 1 === $perm ? 'permalink_suffix' : 'permalink_query' );

		if ( ! empty( $opts['wpcc_enable_hreflang_tags'] ) ) {
			$features[] = 'hreflang_tags';
		}
		if ( ! empty( $opts['wpcco_use_sitemap'] ) ) {
			$features[] = 'multilang_sitemap';
		}
		if ( ! empty( $opts['wpcc_enable_cache_addon'] ) ) {
			$features[] = 'cache_addon';
		}
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			$features[] = 'multisite_m1';
		}
		return $features;
	}

	/**
	 * Build D-54 help_page() telemetry_opt_in configuration array.
	 *
	 * @param array<string, mixed> $display Resolved display metadata.
	 * @return array<string, mixed>
	 */
	public static function help_page_config( array $display ): array {
		$action_url = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : 'admin-post.php';
		$nonce      = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( self::NONCE_ACTION ) : '';
		return array(
			'enabled'        => self::is_opted_in(),
			'option_name'    => self::OPT_IN_OPTION,
			'action_url'     => $action_url,
			'ajax_action'    => self::POST_ACTION,
			'nonce'          => $nonce,
			'nonce_name'     => '_wpnonce',
			'endpoint_label' => 'updates.wenpai.net',
			'whitelabel'     => ! empty( $display['whitelabel'] ),
			'hide_links'     => ! empty( $display['hide_links'] ),
		);
	}

	/**
	 * Handle POST submission from Help page telemetry opt-in toggle.
	 *
	 * @return void
	 */
	public static function handle_post_save(): void {
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( '您没有权限修改此设置。', 'wp-chinese-converter' ), 403 );
			return;
		}
		check_admin_referer( self::NONCE_ACTION );

		$raw_val = isset( $_POST[ self::OPT_IN_OPTION ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::OPT_IN_OPTION ] ) ) : '0';
		$enabled = in_array( strtolower( trim( $raw_val ) ), array( '1', 'true', 'yes', 'on' ), true );
		self::set_opt_in( $enabled );

		wp_safe_redirect( WPCC_Suite_Integration::settings_url( array( 'tab' => 'help', 'settings-updated' => 'true' ) ) );
		exit;
	}
}
