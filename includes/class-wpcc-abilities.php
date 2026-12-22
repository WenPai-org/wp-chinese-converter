<?php
/**
 * WordPress 6.9+ Core Abilities and EcoServiceGuard bridge for WP Chinese Converter.
 *
 * Exposes a single read-only diagnostic ability (`wp-chinese-converter/status`)
 * gated by `manage_options` and returning sanitized configuration state only.
 *
 * @package WPChineseConverter
 * @since   1.5.1
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( 'WPCC_Abilities', false ) ) {

	/**
	 * Read-only WP 6.9+ Ability and canonical EcoServiceGuard helper.
	 */
	final class WPCC_Abilities {

		const CATEGORY       = 'wenpai';
		const ABILITY_STATUS = 'wp-chinese-converter/status';
		const ECO_OPTION_KEY = 'wpcc_eco_services';

		/**
		 * Canonical WenPai EcosystemCatalog service IDs consumed by WPCC.
		 *
		 * @var array<int, string>
		 */
		const DECLARED_SERVICES = array(
			'wpbridge_updates',
		);

		/**
		 * Cached EcoServiceGuard singleton.
		 *
		 * @var \WenPai\PluginCore\Ecosystem\EcoServiceGuard|null
		 */
		private static ?\WenPai\PluginCore\Ecosystem\EcoServiceGuard $eco_guard = null;

		/**
		 * Register WP 6.9+ Abilities API hooks when WordPress loads.
		 *
		 * @return void
		 */
		public static function register_hooks(): void {
			if ( ! function_exists( 'add_action' ) ) {
				return;
			}
			add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
			add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ), 20 );
		}

		/**
		 * Return the shared EcoServiceGuard instance for WPCC canonical services.
		 *
		 * @param bool $fresh Force re-instantiation (for unit tests).
		 * @return \WenPai\PluginCore\Ecosystem\EcoServiceGuard|null
		 */
		public static function eco_service_guard( bool $fresh = false ): ?\WenPai\PluginCore\Ecosystem\EcoServiceGuard {
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				$core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
				if ( is_readable( $core_loader ) ) {
					require_once $core_loader;
				}
				if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
					wenpai_plugin_core_boot();
				}
			}
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				return null;
			}
			if ( $fresh || null === self::$eco_guard ) {
				self::$eco_guard = new \WenPai\PluginCore\Ecosystem\EcoServiceGuard(
					'wp-chinese-converter',
					self::DECLARED_SERVICES,
					array(
						'option_key' => self::ECO_OPTION_KEY,
						'env_prefix' => 'WPCC',
					)
				);
			}
			return self::$eco_guard;
		}

		/**
		 * Check whether a declared canonical ecosystem service is currently enabled.
		 *
		 * @param string $service_id Canonical EcosystemCatalog service ID.
		 * @return bool
		 */
		public static function is_eco_service_enabled( string $service_id ): bool {
			$guard = self::eco_service_guard();
			if ( null === $guard ) {
				return in_array( $service_id, self::DECLARED_SERVICES, true );
			}
			return $guard->is_service_enabled( $service_id );
		}

		/**
		 * Register `wenpai` ability category on `wp_abilities_api_categories_init`.
		 *
		 * @return void
		 */
		public static function register_category(): void {
			if ( ! function_exists( 'wp_register_ability_category' ) ) {
				return;
			}
			if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::CATEGORY ) ) {
				return;
			}
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => function_exists( '__' ) ? __( '文派生态', 'wp-chinese-converter' ) : '文派生态',
					'description' => function_exists( '__' ) ? __( '文派开源插件只读运行状态与诊断能力。', 'wp-chinese-converter' ) : '文派开源插件只读运行状态与诊断能力。',
				)
			);
		}

		/**
		 * Register read-only `wp-chinese-converter/status` ability on `wp_abilities_api_init`.
		 *
		 * @return void
		 */
		public static function register_abilities(): void {
			if ( ! function_exists( 'wp_register_ability' ) ) {
				return;
			}
			if ( function_exists( 'wp_has_ability' ) && wp_has_ability( self::ABILITY_STATUS ) ) {
				return;
			}
			wp_register_ability(
				self::ABILITY_STATUS,
				array(
					'label'               => function_exists( '__' ) ? __( '文派译词状态诊断', 'wp-chinese-converter' ) : '文派译词状态诊断',
					'description'         => function_exists( '__' )
						? __( '返回文派译词版本、转换模式、OpenCC 可用性、已启用中文变体与生态服务状态。只读，不返回任何密钥或用户数据。', 'wp-chinese-converter' )
						: '返回文派译词版本、转换模式、OpenCC 可用性、已启用中文变体与生态服务状态。只读，不返回任何密钥或用户数据。',
					'category'            => self::CATEGORY,
					'input_schema'        => array(
						'type'                 => 'object',
						'properties'           => array(),
						'additionalProperties' => false,
					),
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'permission_callback' => array( __CLASS__, 'check_permission' ),
					'execute_callback'    => array( __CLASS__, 'execute_status' ),
					'meta'                => array(
						'public'       => true,
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => true,
							'destructive' => false,
							'idempotent'  => true,
						),
						'mcp'          => array(
							'public' => true,
						),
					),
				)
			);
		}

		/**
		 * Require `manage_options` capability for diagnostic ability access.
		 *
		 * @return bool
		 */
		public static function check_permission(): bool {
			return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
		}

		/**
		 * Execute `wp-chinese-converter/status` and return sanitized configuration state only.
		 *
		 * @param array<string, mixed> $input Optional input payload (unused).
		 * @return array<string, mixed>
		 */
		public static function execute_status( $input = array() ): array {
			unset( $input );

			$kit_info  = function_exists( 'wenpai_admin_ui_info' ) ? wenpai_admin_ui_info() : array();
			$core_info = function_exists( 'wenpai_plugin_core_info' ) ? wenpai_plugin_core_info() : array();

			$options = self::read_options();
			$engine  = isset( $options['wpcc_engine'] ) && is_string( $options['wpcc_engine'] ) && '' !== trim( $options['wpcc_engine'] )
				? strtolower( trim( $options['wpcc_engine'] ) )
				: 'mediawiki';
			if ( ! in_array( $engine, array( 'opencc', 'mediawiki' ), true ) ) {
				$engine = 'mediawiki';
			}

			$fullpage = ! empty( $options['wpcc_use_fullpage_conversion'] );

			$raw_variants     = isset( $options['wpcc_used_langs'] ) && is_array( $options['wpcc_used_langs'] )
				? $options['wpcc_used_langs']
				: array( 'zh-cn', 'zh-tw' );
			$enabled_variants = array();
			foreach ( $raw_variants as $variant ) {
				if ( is_string( $variant ) && preg_match( '/^[a-z]{2}(?:-[a-z]{2,4})?$/', strtolower( trim( $variant ) ) ) === 1 ) {
					$enabled_variants[] = strtolower( trim( $variant ) );
				}
			}

			$eco_states = array();
			foreach ( self::DECLARED_SERVICES as $sid ) {
				$eco_states[ $sid ] = self::is_eco_service_enabled( $sid );
			}

			return array(
				'plugin'                 => 'wp-chinese-converter',
				'version'                => defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '',
				'active'                 => true,
				'kit_version'            => isset( $kit_info['version'] ) ? (string) $kit_info['version'] : '',
				'core_version'           => isset( $core_info['version'] ) ? (string) $core_info['version'] : '',
				'updater_via_plugincore' => class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ),
				'conversion_mode'        => $fullpage ? 'fullpage' : 'selective',
				'engine'                 => $engine,
				'opencc_available'       => class_exists( 'Overtrue\PHPOpenCC\OpenCC' ),
				'enabled_variants'       => array_values( array_unique( $enabled_variants ) ),
				'fullpage_conversion'    => $fullpage,
				'search_conversion'      => ! empty( $options['wpcc_search_conversion'] ),
				'permalink_mode'         => isset( $options['wpcc_use_permalink'] ) ? (int) $options['wpcc_use_permalink'] : 0,
				'eco_services'           => $eco_states,
			);
		}

		/**
		 * Read WPCC options safely from WPCC_Config or get_option.
		 *
		 * @return array<string, mixed>
		 */
		private static function read_options(): array {
			if ( function_exists( 'get_option' ) ) {
				$stored = get_option( 'wpcc_options', array() );
				if ( is_array( $stored ) && ! empty( $stored ) ) {
					return $stored;
				}
			}
			if ( class_exists( 'WPCC_Config', false ) && method_exists( 'WPCC_Config', 'get_instance' ) ) {
				$opts = WPCC_Config::get_instance()->get_all_options();
				if ( is_array( $opts ) ) {
					return $opts;
				}
			}
			return array();
		}
	}
}
