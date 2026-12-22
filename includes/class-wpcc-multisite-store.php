<?php
/**
 * Multisite M1 option governance adapter for WP Chinese Converter (MULTISITE-STD-2026-20).
 *
 * Bridges WenPai\PluginCore\Storage\MultisiteOptionStore (MODE_NETWORK_DEFAULT_SITE_OVERRIDE)
 * backward-compatibly with `wpcc_options` and legacy `wpcc_network_*` / `wpcc_default_*` keys.
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

final class WPCC_Multisite_Store {

	public const SLUG              = 'wp-chinese-converter';
	public const STORE_OPTION      = 'wpcc_ms_store';
	public const HIDE_MENU_OPTION  = 'wenpai_core_hide_subsite_menu_wp-chinese-converter';

	/**
	 * Map legacy network site_option keys to `wpcc_options` keys.
	 *
	 * @var array<string, string>
	 */
	public const LEGACY_NETWORK_MAP = array(
		'wpcc_default_used_langs'                => 'wpcc_used_langs',
		'wpcc_default_cntip'                     => 'cntip',
		'wpcc_default_twtip'                     => 'twtip',
		'wpcc_default_hktip'                     => 'hktip',
		'wpcc_default_hanstip'                   => 'hanstip',
		'wpcc_default_hanttip'                   => 'hanttip',
		'wpcc_default_sgtip'                     => 'sgtip',
		'wpcc_default_jptip'                     => 'jptip',
		'wpcc_default_nctip'                     => 'nctip',
		'wpcc_default_flag_option'               => 'wpcc_translate_type',
		'wpcc_default_enable_extended_langs'     => 'wpcc_show_more_langs',
		'wpcc_default_engine'                    => 'wpcc_engine',
		'wpcc_default_search_conversion'         => 'wpcc_search_conversion',
		'wpcc_default_use_fullpage_conversion'   => 'wpcc_use_fullpage_conversion',
		'wpcc_default_no_conversion_qtag'        => 'wpcc_no_conversion_qtag',
		'wpcc_default_enable_post_conversion'    => 'wpcc_enable_post_conversion',
		'wpcc_default_post_conversion_target'    => 'wpcc_post_conversion_target',
		'wpcc_default_use_permalink'             => 'wpcc_use_permalink',
		'wpcc_default_sitemap_post_type'         => 'wpcco_sitemap_post_type',
		'wpcc_default_use_sitemap'               => 'wpcco_use_sitemap',
		'wpcc_default_browser_redirect'          => 'wpcc_browser_redirect',
		'wpcc_default_auto_language_recong'      => 'wpcc_auto_language_recong',
		'wpcc_default_use_cookie_variant'        => 'wpcc_use_cookie_variant',
		'wpcc_default_no_conversion_tag'         => 'wpcc_no_conversion_tag',
		'wpcc_default_no_conversion_ja'          => 'wpcc_no_conversion_ja',
		'wpcc_default_hreflang_x_default'        => 'wpcc_hreflang_x_default',
		'wpcc_default_enable_hreflang_tags'      => 'wpcc_enable_hreflang_tags',
		'wpcc_default_enable_hreflang_x_default' => 'wpcc_enable_hreflang_x_default',
		'wpcc_default_enable_schema_conversion'  => 'wpcc_enable_schema_conversion',
		'wpcc_default_enable_meta_conversion'    => 'wpcc_enable_meta_conversion',
		'wpcc_default_enable_cache_addon'        => 'wpcc_enable_cache_addon',
	);

	/**
	 * Cached MultisiteOptionStore instance.
	 *
	 * @var \WenPai\PluginCore\Storage\MultisiteOptionStore|null
	 */
	private static $store = null;

	/**
	 * Whether WordPress filter/cleanup hooks are attached.
	 *
	 * @var bool
	 */
	private static bool $hooks_registered = false;

	/** Optional wp-config.php constant overrides. */
	public static function constant_map(): array {
		return array(
			'wpcc_engine'        => 'WPCC_ENGINE',
			'wpcc_use_permalink' => 'WPCC_USE_PERMALINK',
		);
	}

	/** Baseline default wpcc_options map. */
	public static function defaults(): array {
		if ( class_exists( 'WPCC_Settings_IO', false ) ) {
			return WPCC_Settings_IO::default_options();
		}
		return array(
			'wpcc_used_langs'                => array( 'zh-cn', 'zh-tw' ),
			'cntip'                          => '简体',
			'twtip'                          => '繁体',
			'hktip'                          => '港澳',
			'hanstip'                        => '简体',
			'hanttip'                        => '繁体',
			'sgtip'                          => '马新',
			'jptip'                          => '日式',
			'nctip'                          => '',
			'wpcc_engine'                    => 'mediawiki',
			'wpcc_show_more_langs'           => 0,
			'wpcc_translate_type'            => 0,
			'wpcc_flag_option'               => 1,
			'wpcc_search_conversion'         => 1,
			'wpcc_use_fullpage_conversion'   => 0,
			'wpcc_browser_redirect'          => 0,
			'wpcc_auto_language_recong'      => 0,
			'wpcc_use_cookie_variant'        => 1,
			'wpcc_no_conversion_tag'         => '',
			'wpcc_no_conversion_ja'          => 0,
			'wpcc_no_conversion_qtag'        => 0,
			'wpcc_enable_post_conversion'    => 0,
			'wpcc_post_conversion_target'    => 'zh-cn',
			'wpcc_use_permalink'             => 0,
			'wpcco_use_sitemap'              => 0,
			'wpcco_sitemap_post_type'        => 'post,page',
			'wpcc_enable_hreflang_tags'      => 1,
			'wpcc_enable_hreflang_x_default' => 1,
			'wpcc_hreflang_x_default'        => 'zh-cn',
			'wpcc_enable_schema_conversion'  => 1,
			'wpcc_enable_meta_conversion'    => 1,
			'wpcc_enable_cache_addon'        => 1,
			'wpcc_enable_network_module'     => 0,
			'wpcc_trackback_plugin_author'   => 0,
			'wpcc_add_author_link'           => 0,
		);
	}

	/** Return all lockable setting keys in `wpcc_options`. */
	public static function lockable_keys(): array {
		return array_values( array_unique( array_values( self::LEGACY_NETWORK_MAP ) ) );
	}

	/** Return shared M1 MultisiteOptionStore instance. */
	public static function store( bool $fresh = false ): ?\WenPai\PluginCore\Storage\MultisiteOptionStore {
		if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
			$loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
			if ( is_readable( $loader ) ) {
				require_once $loader;
			}
			if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) && ! ( defined( 'WPINC' ) && function_exists( 'did_action' ) && ! did_action( 'plugins_loaded' ) ) && function_exists( 'wenpai_plugin_core_boot' ) ) {
				wenpai_plugin_core_boot();
			}
		}
		if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
			return null;
		}
		if ( $fresh || null === self::$store ) {
			self::$store = new \WenPai\PluginCore\Storage\MultisiteOptionStore(
				self::SLUG,
				self::STORE_OPTION,
				\WenPai\PluginCore\Storage\MultisiteOptionStore::MODE_NETWORK_DEFAULT_SITE_OVERRIDE,
				array(
					'defaults'      => self::defaults(),
					'constant_map'  => self::constant_map(),
					'autoload'      => false,
					'lock_meta_key' => '_network_locked',
				)
			);
		}
		return self::$store;
	}

	/** Reset cached static state for isolated unit tests. */
	public static function reset_for_tests(): void {
		self::$store            = null;
		self::$hooks_registered = false;
	}

	/** Attach pre_update_option_wpcc_options tamper guard and wp_delete_site cleanup hook. */
	public static function register_hooks(): void {
		if ( self::$hooks_registered ) {
			return;
		}
		if ( function_exists( 'add_filter' ) ) {
			add_filter( 'pre_update_option_wpcc_options', array( __CLASS__, 'filter_pre_update_site_option' ), 10, 2 );
		}
		$store = self::store();
		if ( null !== $store ) {
			$store->register_site_delete_cleanup( array( __CLASS__, 'cleanup_deleted_site_extras' ) );
		}
		self::$hooks_registered = true;
	}

	/** Clean per-site WPCC options when a subsite is deleted in Multisite. */
	public static function cleanup_deleted_site_extras( int $blog_id ): void {
		if ( $blog_id <= 0 ) {
			return;
		}
		$keys = array(
			'wpcc_options',
			self::STORE_OPTION,
			'wpcc_cache_keys',
			'wpcc_rewrite_autoflush_ts',
			'wpcc_sitemap_rewrite_rules_flushed',
			'wpcc_rewrite_rules',
			'wpcc_telemetry_opt_in',
			'_wpcc_demo_backup',
			'_wpcc_demo_state',
			'_wpcc_demo_stats',
		);
		if ( class_exists( '\WenPai\PluginCore\Storage\OptionMergeHelper' ) ) {
			\WenPai\PluginCore\Storage\OptionMergeHelper::delete_site_options_for_blog( $blog_id, $keys );
		} elseif ( function_exists( 'delete_blog_option' ) ) {
			foreach ( $keys as $key ) {
				delete_blog_option( $blog_id, $key );
			}
		}
	}

	/** Whether network policy hides the subsite menu from ordinary subsite admins. */
	public static function is_subsite_menu_hidden(): bool {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return false;
		}
		$store = self::store();
		if ( null !== $store && $store->is_subsite_menu_hidden() ) {
			return true;
		}
		if ( function_exists( 'get_site_option' ) ) {
			if ( (bool) get_site_option( self::HIDE_MENU_OPTION, false ) ) {
				return true;
			}
			return 1 === (int) get_site_option( 'wpcc_network_enforce', 0 );
		}
		return false;
	}

	/** Whether subsite menu should be hidden for the current user (Super Admins remain visible). */
	public static function should_hide_subsite_menu(): bool {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return false;
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return false;
		}
		if ( ( function_exists( 'is_super_admin' ) && is_super_admin() )
			|| ( function_exists( 'current_user_can' ) && current_user_can( 'manage_network_options' ) ) ) {
			return false;
		}
		return self::is_subsite_menu_hidden();
	}

	/** Persist subsite menu visibility policy via MultisiteOptionStore. */
	public static function set_subsite_menu_hidden( bool $hidden ) {
		$store = self::store();
		if ( null !== $store ) {
			return $store->set_subsite_menu_hidden( $hidden );
		}
		if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_network_options' ) ) {
			return false;
		}
		return function_exists( 'update_site_option' ) && (bool) update_site_option( self::HIDE_MENU_OPTION, $hidden );
	}

	/** Resolve normalized network default settings (M1 store + legacy wpcc_default_* fallback). */
	public static function get_network_defaults(): array {
		$base = self::defaults();
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return $base;
		}
		if ( function_exists( 'get_site_option' ) ) {
			foreach ( self::LEGACY_NETWORK_MAP as $net_key => $local_key ) {
				$val = get_site_option( $net_key, null );
				if ( null !== $val && false !== $val ) {
					$base[ $local_key ] = $val;
				}
			}
		}
		$store   = self::store();
		$net_raw = null !== $store ? $store->read_raw( true ) : array();
		unset( $net_raw['_network_locked'] );
		foreach ( $net_raw as $k => $v ) {
			if ( array_key_exists( $k, $base ) ) {
				$base[ $k ] = $v;
			}
		}
		return $base;
	}

	/** Persist network defaults in M1 MultisiteOptionStore and mirror to legacy wpcc_default_* options. */
	public static function save_network_values( array $values ) {
		$clean = array();
		$defs  = self::defaults();
		foreach ( $values as $k => $v ) {
			if ( array_key_exists( $k, $defs ) ) {
				$clean[ $k ] = $v;
			}
		}
		if ( function_exists( 'update_site_option' ) ) {
			update_site_option( 'wpcc_network_enabled', 1 );
			foreach ( self::LEGACY_NETWORK_MAP as $net_key => $local_key ) {
				if ( array_key_exists( $local_key, $clean ) ) {
					update_site_option( $net_key, $clean[ $local_key ] );
				}
			}
		}
		$store = self::store();
		if ( null !== $store ) {
			return $store->save( $clean, true );
		}
		return true;
	}

	/** Return currently locked field keys across the network. */
	public static function get_locked_keys(): array {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return array();
		}
		$all = self::lockable_keys();
		if ( function_exists( 'get_site_option' ) && 1 === (int) get_site_option( 'wpcc_network_enforce', 0 ) ) {
			return $all;
		}
		$store   = self::store();
		$net_raw = null !== $store ? $store->read_raw( true ) : array();
		if ( array_key_exists( '_network_locked', $net_raw ) && is_array( $net_raw['_network_locked'] ) ) {
			if ( in_array( '*', $net_raw['_network_locked'], true ) ) {
				return $all;
			}
			return array_values( array_intersect( $all, array_map( 'strval', $net_raw['_network_locked'] ) ) );
		}
		if ( function_exists( 'get_site_option' ) && 1 === (int) get_site_option( 'wpcc_network_enabled', 0 ) ) {
			$legacy = get_site_option( 'wpcc_network_controlled_options', array() );
			if ( is_string( $legacy ) && '' !== $legacy ) {
				$legacy = explode( ',', $legacy );
			}
			if ( is_array( $legacy ) ) {
				return array_values( array_intersect( $all, array_map( 'strval', $legacy ) ) );
			}
		}
		return array();
	}

	/** Persist fine-grained locked keys in MultisiteOptionStore and mirror to legacy controlled options. */
	public static function set_locked_keys( array $keys ) {
		$clean = array_values( array_unique( array_intersect( self::lockable_keys(), array_map( 'strval', $keys ) ) ) );
		if ( function_exists( 'update_site_option' ) ) {
			update_site_option( 'wpcc_network_controlled_options', $clean );
		}
		$store = self::store();
		if ( null !== $store ) {
			return $store->set_network_locked_keys( $clean );
		}
		return false;
	}

	/** Check whether a specific field key is locked by constant or network policy. */
	public static function is_key_locked( string $key ): bool {
		$consts = self::constant_map();
		if ( isset( $consts[ $key ] ) && defined( $consts[ $key ] ) ) {
			return true;
		}
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return false;
		}
		return in_array( $key, self::get_locked_keys(), true );
	}

	/** Resolve effective `wpcc_options` for the current blog respecting M1 inheritance, locks, and constants. */
	public static function effective_options( ?array $local_override = null ): array {
		$raw_local = null !== $local_override
			? $local_override
			: ( function_exists( 'get_option' ) ? get_option( 'wpcc_options', array() ) : array() );
		$local     = is_array( $raw_local ) ? $raw_local : array();

		if ( function_exists( 'is_multisite' ) && is_multisite() && ! ( function_exists( 'is_network_admin' ) && is_network_admin() ) ) {
			$net    = self::get_network_defaults();
			$merged = array_merge( $net, $local );
			foreach ( self::get_locked_keys() as $lk ) {
				if ( array_key_exists( $lk, $net ) ) {
					$merged[ $lk ] = $net[ $lk ];
				}
			}
		} else {
			$merged = array_merge( self::defaults(), $local );
		}

		foreach ( self::constant_map() as $ck => $cname ) {
			if ( defined( $cname ) ) {
				$merged[ $ck ] = constant( $cname );
			}
		}
		return $merged;
	}

	/** Strip/revert network-locked keys from subsite save candidates (server-side tamper protection). */
	public static function filter_subsite_save( array $submitted, array $existing_site ): array {
		if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return $submitted;
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return $submitted;
		}
		$locked = self::get_locked_keys();
		foreach ( self::constant_map() as $ck => $cname ) {
			if ( defined( $cname ) && ! in_array( $ck, $locked, true ) ) {
				$locked[] = $ck;
			}
		}
		if ( array() === $locked ) {
			return $submitted;
		}
		foreach ( $locked as $lk ) {
			if ( array_key_exists( $lk, $submitted ) ) {
				if ( array_key_exists( $lk, $existing_site ) ) {
					$submitted[ $lk ] = $existing_site[ $lk ];
				} else {
					unset( $submitted[ $lk ] );
				}
			}
		}
		return $submitted;
	}

	/** WordPress pre_update_option_wpcc_options filter preventing direct tamper writes to locked keys. */
	public static function filter_pre_update_site_option( $new_value, $old_value ) {
		if ( ! is_array( $new_value ) || ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
			return $new_value;
		}
		if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
			return $new_value;
		}
		return self::filter_subsite_save( $new_value, is_array( $old_value ) ? $old_value : array() );
	}
}
