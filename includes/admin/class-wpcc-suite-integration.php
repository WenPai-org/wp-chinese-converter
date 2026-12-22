<?php
/**
 * WenPai ecosystem suite integration for WP Chinese Converter (4/4 L0 contracts).
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPCC_Suite_Integration {

	const SLUG         = 'wp-chinese-converter';
	const SERVICE_KEY  = 'wpcc';
	const HOMEPAGE_URL = 'https://wpcy.com/chinese-converter';
	const DOCS_URL     = 'https://wpcy.com/document';

	private static bool $initialized = false;
	private static string $plugin_file = '';
	private static string $page_hook = '';

	public static function init( string $plugin_file = '' ): void {
		if ( '' !== $plugin_file ) {
			self::$plugin_file = $plugin_file;
		}
		$ms_file  = dirname( __DIR__ ) . '/class-wpcc-multisite-store.php';
		$ui_file  = __DIR__ . '/class-wpcc-multisite-ui.php';
		$tel_file = __DIR__ . '/class-wpcc-telemetry.php';
		if ( ! class_exists( 'WPCC_Multisite_Store', false ) && is_readable( $ms_file ) ) {
			require_once $ms_file;
		}
		if ( ! class_exists( 'WPCC_Multisite_UI', false ) && is_readable( $ui_file ) ) {
			require_once $ui_file;
		}
		if ( ! class_exists( 'WPCC_Telemetry', false ) && is_readable( $tel_file ) ) {
			require_once $tel_file;
		}
		$boot_golden = static function () {
			if ( class_exists( 'WPCC_Multisite_Store', false ) ) {
				WPCC_Multisite_Store::register_hooks();
			}
			if ( class_exists( 'WPCC_Telemetry', false ) ) {
				WPCC_Telemetry::init();
			}
		};
		if ( function_exists( 'add_action' ) && function_exists( 'did_action' ) && ! did_action( 'plugins_loaded' ) ) {
			add_action( 'plugins_loaded', $boot_golden, 12 );
		} else {
			$boot_golden();
		}
		if ( self::$initialized || ! function_exists( 'add_filter' ) ) {
			return;
		}

		add_filter( 'wenpai_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ), 20 );
		add_filter( 'wenpai_admin_ui_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ), 20 );
		add_filter( 'wpcy_service_status', array( __CLASS__, 'filter_service_status' ), 20, 2 );

		if ( function_exists( 'add_action' ) ) {
			add_action( 'plugins_loaded', array( __CLASS__, 'register_plugin_links' ), 10 );
		}
		self::$initialized = true;
	}

	public static function reset_for_tests(): void {
		self::$initialized = false;
		self::$plugin_file = '';
		self::$page_hook   = '';
	}

	public static function register_menu( callable $render_callback ) {
		$display = self::display();
		$title   = '' !== $display['brand'] ? $display['brand'] : __( '文派译词', 'wp-chinese-converter' );
		$label   = $display['whitelabel'] ? $title : __( '译词', 'wp-chinese-converter' );

		if ( class_exists( 'Wenpai_Admin_Menu', false ) ) {
			$hook = Wenpai_Admin_Menu::register(
				array(
					'slug'       => self::SLUG,
					'label'      => $label,
					'title'      => $title,
					'capability' => 'manage_options',
					'render'     => $render_callback,
				)
			);
			if ( is_string( $hook ) && '' !== $hook ) {
				self::$page_hook = $hook;
			}
			return $hook;
		}

		if ( function_exists( 'add_options_page' ) ) {
			$hook = add_options_page( $title, $label, 'manage_options', self::SLUG, $render_callback );
			if ( is_string( $hook ) && '' !== $hook ) {
				self::$page_hook = $hook;
			}
			return $hook;
		}
		return false;
	}

	public static function register_plugin_links(): void {
		if ( '' === self::$plugin_file || ! class_exists( 'Wenpai_Admin_Shell', false ) || ! method_exists( 'Wenpai_Admin_Shell', 'register_plugin_links' ) ) {
			return;
		}
		Wenpai_Admin_Shell::register_plugin_links(
			self::$plugin_file,
			array(
				'slug'         => self::SLUG,
				'menu_slug'    => self::SLUG,
				'homepage_url' => self::HOMEPAGE_URL,
				'docs_url'     => self::DOCS_URL,
				'support_url'  => self::default_feedback_url(),
			)
		);
	}

	public static function default_feedback_url(): string {
		$version = defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2';
		if ( class_exists( 'Wenpai_Admin_Shell', false ) && method_exists( 'Wenpai_Admin_Shell', 'feedback_url' ) ) {
			return (string) Wenpai_Admin_Shell::feedback_url(
				array(
					'category_id'    => 2,
					'tags'           => array( self::SLUG ),
					'plugin_name'    => '文派译词',
					'plugin_version' => $version,
				)
			);
		}
		return 'https://meta.cyberforums.com/new-topic?category_id=2&tags=wp-chinese-converter';
	}

	public static function display(): array {
		$default_feedback = self::default_feedback_url();
		$defaults         = array(
			'name'         => __( '文派译词', 'wp-chinese-converter' ),
			'brand'        => __( '文派译词', 'wp-chinese-converter' ),
			'plugin_name'  => 'WPCC',
			'subtitle'     => __( '中文简繁与地区习惯词转换', 'wp-chinese-converter' ),
			'homepage_url' => self::HOMEPAGE_URL,
			'docs_url'     => self::DOCS_URL,
			'feedback_url' => $default_feedback,
			'whitelabel'   => false,
			'hide_links'   => false,
		);

		$filtered = function_exists( 'apply_filters' )
			? apply_filters( 'wenpai_plugin_display', $defaults, self::SLUG ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared suite-wide display contract.
			: $defaults;
		if ( ! is_array( $filtered ) ) {
			$filtered = $defaults;
		}

		$hide_links = ! empty( $filtered['hide_links'] )
			|| ! empty( $filtered['whitelabel'] )
			|| ( defined( 'WPCY_WHITELABEL' ) && (bool) constant( 'WPCY_WHITELABEL' ) )
			|| ( defined( 'WPCY_WHITELABEL_HIDE_LINKS' ) && (bool) constant( 'WPCY_WHITELABEL_HIDE_LINKS' ) );

		$brand        = self::pick_string( $filtered, 'brand', self::pick_string( $filtered, 'name', $defaults['brand'] ) );
		$name         = self::pick_string( $filtered, 'name', $brand );
		$plugin_name  = self::pick_string( $filtered, 'plugin_name', $defaults['plugin_name'] );
		$subtitle     = self::pick_string( $filtered, 'subtitle', $defaults['subtitle'] );
		$homepage_url = isset( $filtered['homepage_url'] ) && is_string( $filtered['homepage_url'] ) ? trim( $filtered['homepage_url'] ) : $defaults['homepage_url'];
		$docs_url     = isset( $filtered['docs_url'] ) && is_string( $filtered['docs_url'] ) ? trim( $filtered['docs_url'] ) : $defaults['docs_url'];
		$feedback_url = isset( $filtered['feedback_url'] ) && is_string( $filtered['feedback_url'] ) ? trim( $filtered['feedback_url'] ) : $defaults['feedback_url'];

		if ( $hide_links ) {
			if ( self::is_official_url( $homepage_url ) ) {
				$homepage_url = '';
			}
			if ( self::is_official_url( $docs_url ) ) {
				$docs_url = '';
			}
			if ( self::is_official_url( $feedback_url ) || $feedback_url === $default_feedback ) {
				$feedback_url = '';
			}
		}

		return array(
			'name'         => $name,
			'brand'        => $brand,
			'plugin_name'  => $plugin_name,
			'subtitle'     => $subtitle,
			'homepage_url' => $homepage_url,
			'docs_url'     => $docs_url,
			'feedback_url' => $feedback_url,
			'whitelabel'   => $hide_links,
			'hide_links'   => $hide_links,
		);
	}

	public static function settings_url( array $extra = array() ): string {
		if ( class_exists( 'Wenpai_Admin_Menu', false ) && function_exists( 'admin_url' ) && function_exists( 'add_query_arg' ) ) {
			$url = (string) Wenpai_Admin_Menu::url( self::SLUG, $extra );
			if ( '' !== $url ) {
				return $url;
			}
		}
		$path = 'options-general.php?' . http_build_query( array_merge( array( 'page' => self::SLUG ), $extra ) );
		return function_exists( 'admin_url' ) ? (string) admin_url( $path ) : $path;
	}

	public static function is_plugin_screen( string $hook_suffix = '' ): bool {
		$suffix = trim( $hook_suffix );
		if ( '' !== $suffix ) {
			if (
				'settings_page_' . self::SLUG === $suffix
				|| 'toplevel_page_' . self::SLUG === $suffix
				|| 'settings_page_wpcc-network' === $suffix
			) {
				return true;
			}
			if ( '' !== self::$page_hook && $suffix === self::$page_hook ) {
				return true;
			}
			if ( class_exists( 'Wenpai_Admin_Menu', false ) && method_exists( 'Wenpai_Admin_Menu', 'hook' ) ) {
				$menu_hook = (string) Wenpai_Admin_Menu::hook( self::SLUG );
				if ( '' !== $menu_hook && $suffix === $menu_hook ) {
					return true;
				}
			}
			if ( 1 === preg_match( '/_page_' . preg_quote( self::SLUG, '/' ) . '$/', $suffix ) ) {
				return true;
			}
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen routing check.
		$page = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( self::SLUG === $page || 'wpcc-network' === $page ) {
			return true;
		}
		if ( '' === $suffix && function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( is_object( $screen ) && ! empty( $screen->id ) ) {
				return 1 === preg_match( '/(?:^|_page_)' . preg_quote( self::SLUG, '/' ) . '$/', (string) $screen->id );
			}
		}
		return false;
	}

	public static function detect_seo_plugins(): array {
		$detected = array();
		if ( class_exists( 'WPSEO_Options' ) || class_exists( 'WPSEO_Frontend' ) || defined( 'WPSEO_VERSION' ) ) {
			$detected[] = 'Yoast SEO';
		}
		if ( class_exists( 'RankMath' ) || function_exists( 'rank_math' ) || defined( 'RANK_MATH_VERSION' ) ) {
			$detected[] = 'RankMath';
		}
		if ( class_exists( 'AIOSEO\\Plugin\\AIOSEO' ) || function_exists( 'aioseo' ) || defined( 'AIOSEO_VERSION' ) ) {
			$detected[] = 'All in One SEO';
		}
		return $detected;
	}

	public static function detect_cache_plugins(): array {
		$detected = array();
		if ( function_exists( 'wp_cache_is_enabled' ) || function_exists( 'wp_super_cache_init' ) ) {
			$detected[] = 'WP Super Cache';
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			$detected[] = 'WP Rocket';
		}
		if ( class_exists( 'LiteSpeed\\Core' ) ) {
			$detected[] = 'LiteSpeed Cache';
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			$detected[] = 'W3 Total Cache';
		}
		if ( class_exists( 'WpFastestCache' ) ) {
			$detected[] = 'WP Fastest Cache';
		}
		if ( class_exists( 'autoptimizeMain' ) || function_exists( 'autoptimize_autoload' ) ) {
			$detected[] = 'Autoptimize';
		}
		if ( defined( 'JETPACK_BOOST_VERSION' ) || class_exists( 'Automattic\\Jetpack_Boost\\Jetpack_Boost' ) ) {
			$detected[] = 'Jetpack Boost';
		}
		return $detected;
	}

	public static function collect_diagnostics_snapshot(): array {
		$options = ( class_exists( 'WPCC_Multisite_Store', false ) && function_exists( 'is_multisite' ) && is_multisite() )
			? WPCC_Multisite_Store::effective_options()
			: ( function_exists( 'get_option' ) ? get_option( 'wpcc_options', array() ) : array() );
		if ( ! is_array( $options ) ) {
			$options = array();
		}

		$version       = defined( 'wpcc_VERSION' ) ? (string) wpcc_VERSION : '1.5.2';
		$engine        = ( isset( $options['wpcc_engine'] ) && in_array( $options['wpcc_engine'], array( 'opencc', 'mediawiki' ), true ) ) ? (string) $options['wpcc_engine'] : 'mediawiki';
		$opencc_ready  = class_exists( 'Overtrue\\PHPOpenCC\\OpenCC' );
		$variants      = isset( $options['wpcc_used_langs'] ) && is_array( $options['wpcc_used_langs'] ) ? array_values( array_filter( array_map( 'strval', $options['wpcc_used_langs'] ) ) ) : array();
		$permalink_int = (int) ( $options['wpcc_use_permalink'] ?? 0 );
		$permalink_map = array(
			0 => array( 'mode' => 'query', 'label' => __( '查询参数（?variant=zh-tw）', 'wp-chinese-converter' ) ),
			1 => array( 'mode' => 'suffix', 'label' => __( '路径后缀（/post/zh-tw/）', 'wp-chinese-converter' ) ),
			2 => array( 'mode' => 'prefix', 'label' => __( '路径前缀（/zh-tw/post/）', 'wp-chinese-converter' ) ),
		);
		$perm          = $permalink_map[ $permalink_int ] ?? $permalink_map[0];
		$cache_addon   = ! isset( $options['wpcc_enable_cache_addon'] ) || ! empty( $options['wpcc_enable_cache_addon'] );
		$object_cache  = function_exists( 'wp_using_ext_object_cache' ) && (bool) wp_using_ext_object_cache();
		$wp_version    = isset( $GLOBALS['wp_version'] ) && is_scalar( $GLOBALS['wp_version'] ) ? (string) $GLOBALS['wp_version'] : '';
		$engine_label  = 'opencc' === $engine
			? ( $opencc_ready ? __( 'OpenCC 词汇级（词库已就绪）', 'wp-chinese-converter' ) : __( 'OpenCC 词汇级（词库未就绪，自动回退 MediaWiki）', 'wp-chinese-converter' ) )
			: __( 'MediaWiki 字符级', 'wp-chinese-converter' );
		$engine_short  = 'opencc' === $engine ? __( 'OpenCC 词汇级', 'wp-chinese-converter' ) : __( 'MediaWiki 字符级', 'wp-chinese-converter' );
		$variant_cnt   = count( $variants );

		if ( 0 === $variant_cnt ) {
			$state   = 'warn';
			$pill    = __( '待配置', 'wp-chinese-converter' );
			$summary = __( '尚未启用中文变体，请前往勾选目标语种', 'wp-chinese-converter' );
		} elseif ( 'opencc' === $engine && ! $opencc_ready ) {
			$state = 'warn';
			$pill  = __( '回退运行', 'wp-chinese-converter' );
			/* translators: %d: number of enabled Chinese language variants. */
			$summary = sprintf( __( 'OpenCC 词库未就绪（已回退字符级） · 已启用 %d 种语种', 'wp-chinese-converter' ), $variant_cnt );
		} else {
			$state = 'ok';
			$pill  = __( '运行中', 'wp-chinese-converter' );
			/* translators: 1: short conversion engine label, 2: number of enabled Chinese language variants. */
			$summary = sprintf( __( '%1$s · 已启用 %2$d 种语种', 'wp-chinese-converter' ), $engine_short, $variant_cnt );
		}

		return array(
			'version'                => $version,
			'engine'                 => $engine,
			'engine_label'           => $engine_label,
			'opencc_available'       => $opencc_ready,
			'enabled_variants'       => $variants,
			'enabled_variants_count' => $variant_cnt,
			'permalink_mode'         => $perm['mode'],
			'permalink_label'        => $perm['label'],
			'cache_addon'            => $cache_addon,
			'object_cache'           => $object_cache,
			'wp_version'             => $wp_version,
			'php_version'            => PHP_VERSION,
			'state'                  => $state,
			'pill'                   => $pill,
			'summary'                => $summary,
		);
	}

	public static function filter_site_diagnostics( $entries ): array {
		if ( ! is_array( $entries ) ) {
			$entries = array();
		}
		$display = self::display();
		$snap    = self::collect_diagnostics_snapshot();

		$prev                  = isset( $entries[ self::SLUG ] ) && is_array( $entries[ self::SLUG ] ) ? $entries[ self::SLUG ] : array();
		$entries[ self::SLUG ] = array_merge(
			$prev,
			array(
			'slug'                   => self::SLUG,
			'label'                  => $display['brand'],
			'plugin_name'            => $display['plugin_name'],
			'version'                => $snap['version'],
			'summary'                => $snap['summary'],
			'engine'                 => $snap['engine'],
			'opencc_available'       => $snap['opencc_available'],
			'enabled_variants_count' => $snap['enabled_variants_count'],
			'enabled_variants'       => $snap['enabled_variants'],
			'permalink_mode'         => $snap['permalink_mode'],
			'cache_addon'            => $snap['cache_addon'],
			'object_cache'           => $snap['object_cache'],
			'wp_version'             => $snap['wp_version'],
			'php_version'            => $snap['php_version'],
			)
		);
		return $entries;
	}

	public static function filter_service_status( $status, $settings = array() ): array {
		unset( $settings );
		if ( ! is_array( $status ) ) {
			$status = array();
		}
		$snap  = self::collect_diagnostics_snapshot();
		$entry = array(
			'summary'      => $snap['summary'],
			'pill'         => $snap['pill'],
			'state'        => $snap['state'],
			'action_label' => 'ok' === $snap['state'] ? __( '管理设置', 'wp-chinese-converter' ) : __( '前往配置', 'wp-chinese-converter' ),
			'action_url'   => self::settings_url( array( 'tab' => 'converter' ) ),
		);
		$status[ self::SERVICE_KEY ] = $entry;
		if ( ! isset( $status['converter'] ) ) {
			$status['converter'] = $entry;
		}
		return $status;
	}

	private static function pick_string( array $src, string $key, string $fallback ): string {
		return ( isset( $src[ $key ] ) && is_string( $src[ $key ] ) && '' !== trim( $src[ $key ] ) ) ? trim( $src[ $key ] ) : $fallback;
	}

	private static function is_official_url( string $url ): bool {
		if ( '' === $url ) {
			return false;
		}
		$host = strtolower( (string) parse_url( $url, PHP_URL_HOST ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- safe outside WP bootstrap.
		if ( '' === $host ) {
			return false;
		}
		foreach ( array( 'wpcy.com', 'wenpai.org', 'wenpai.net', 'meta.cyberforums.com' ) as $domain ) {
			if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
				return true;
			}
		}
		return false;
	}
}
