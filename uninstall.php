<?php
/**
 * Uninstall cleanup for WP Chinese Converter (文派译词 / WPCC).
 *
 * Runs standalone without loading the vendored UI kit or plugin classes (D-18).
 * Removes WPCC-owned options, transients, and scheduled hooks on single-site
 * and multisite installations while preserving user posts and adjacent plugin keys.
 *
 * @package WPChineseConverter
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean WPCC options, transients, and scheduled hooks for the active blog.
 *
 * @return void
 */
function wpcc_uninstall_site_data() {
	$cached_keys = function_exists( 'get_option' ) ? get_option( 'wpcc_cache_keys', array() ) : array();
	if ( is_array( $cached_keys ) && function_exists( 'delete_transient' ) ) {
		foreach ( $cached_keys as $cache_key ) {
			if ( is_string( $cache_key ) && '' !== $cache_key ) {
				delete_transient( $cache_key );
			}
		}
	}

	$options = array(
		'wpcc_options',
		'wpcc_ms_store',
		'wpcc_telemetry_opt_in',
		'_wpcc_demo_backup',
		'_wpcc_demo_state',
		'_wpcc_demo_stats',
		'wpcc_cache_keys',
		'wpcc_rewrite_autoflush_ts',
		'wpcc_sitemap_rewrite_rules_flushed',
		'wpcc_rewrite_rules',
	);

	if ( function_exists( 'delete_option' ) ) {
		foreach ( $options as $option_name ) {
			delete_option( $option_name );
		}
	}

	if (
		isset( $GLOBALS['wpdb'] )
		&& is_object( $GLOBALS['wpdb'] )
		&& ! empty( $GLOBALS['wpdb']->options )
		&& method_exists( $GLOBALS['wpdb'], 'prepare' )
		&& method_exists( $GLOBALS['wpdb'], 'esc_like' )
	) {
		$wpdb           = $GLOBALS['wpdb'];
		$transient_like = $wpdb->esc_like( '_transient_wpcc_' ) . '%';
		$timeout_like   = $wpdb->esc_like( '_transient_timeout_wpcc_' ) . '%';
		$prefix_len     = strlen( '_transient_' );

		if ( method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_transient' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall enumerates dynamic plugin transient keys.
			$rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
					$transient_like
				)
			);
			if ( is_array( $rows ) ) {
				foreach ( $rows as $option_key ) {
					$option_key = (string) $option_key;
					if ( 0 === strpos( $option_key, '_transient_wpcc_' ) ) {
						delete_transient( substr( $option_key, $prefix_len ) );
					}
				}
			}
		}

		if ( method_exists( $wpdb, 'query' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall sweep removes expired/orphaned plugin transient rows.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
					$transient_like,
					$timeout_like
				)
			);
		}
	}

	if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
		$hooks = array();
		if ( function_exists( '_get_cron_array' ) ) {
			$cron_array = _get_cron_array();
			if ( is_array( $cron_array ) ) {
				foreach ( $cron_array as $events ) {
					if ( ! is_array( $events ) ) {
						continue;
					}
					foreach ( array_keys( $events ) as $hook_name ) {
						$hook_name = (string) $hook_name;
						if ( 0 === strpos( $hook_name, 'wpcc_' ) ) {
							$hooks[ $hook_name ] = true;
						}
					}
				}
			}
		}
		foreach ( array_keys( $hooks ) as $hook_name ) {
			wp_clear_scheduled_hook( $hook_name );
		}
		wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wp_chinese_converter' );
	}
}

/**
 * Clean network-level WPCC site options and site transients on multisite.
 *
 * @return void
 */
function wpcc_uninstall_network_data() {
	$site_options = array(
		'wpcc_ms_store',
		'wenpai_core_hide_subsite_menu_wp-chinese-converter',
		'wpcc_network_enabled',
		'wpcc_network_enforce',
		'wpcc_network_controlled_options',
		'wpcc_network_options',
		'wpcc_network_settings',
		'wpcc_enable_network_tools',
		'wpcc_allow_site_details',
		'wpcc_enable_bulk_operations',
		'wpcc_allow_site_override',
		'wpcc_default_engine',
		'wpcc_default_languages',
		'wpcc_default_used_langs',
		'wpcc_default_enable_extended_langs',
		'wpcc_default_search_conversion',
		'wpcc_default_use_fullpage_conversion',
		'wpcc_default_enable_hreflang_tags',
		'wpcc_default_enable_hreflang_x_default',
		'wpcc_default_enable_schema_conversion',
		'wpcc_default_enable_meta_conversion',
		'wpcc_default_first_visit_default',
		'wpcc_default_auto_language_recong',
		'wpcc_default_browser_redirect',
		'wpcc_default_cntip',
		'wpcc_default_enable_cache_addon',
		'wpcc_default_enable_network_module',
		'wpcc_default_enable_post_conversion',
		'wpcc_default_enable_quicktags',
		'wpcc_default_flag_option',
		'wpcc_default_hanstip',
		'wpcc_default_hanttip',
		'wpcc_default_hktip',
		'wpcc_default_hreflang_x_default',
		'wpcc_default_jptip',
		'wpcc_default_nctip',
		'wpcc_default_no_conversion_ja',
		'wpcc_default_no_conversion_qtag',
		'wpcc_default_no_conversion_tag',
		'wpcc_default_post_conversion_target',
		'wpcc_default_sgtip',
		'wpcc_default_sitemap_post_type',
		'wpcc_default_twtip',
		'wpcc_default_use_cookie_variant',
		'wpcc_default_use_permalink',
		'wpcc_default_use_sitemap',
		'wpcc_default_variant_zh',
	);

	if ( function_exists( 'delete_site_option' ) ) {
		foreach ( $site_options as $option_name ) {
			delete_site_option( $option_name );
		}
	}

	if (
		isset( $GLOBALS['wpdb'] )
		&& is_object( $GLOBALS['wpdb'] )
		&& ! empty( $GLOBALS['wpdb']->sitemeta )
		&& method_exists( $GLOBALS['wpdb'], 'prepare' )
		&& method_exists( $GLOBALS['wpdb'], 'esc_like' )
	) {
		$wpdb                = $GLOBALS['wpdb'];
		$site_transient_like = $wpdb->esc_like( '_site_transient_wpcc_' ) . '%';
		$site_timeout_like   = $wpdb->esc_like( '_site_transient_timeout_wpcc_' ) . '%';
		$prefix_len          = strlen( '_site_transient_' );

		if ( method_exists( $wpdb, 'get_col' ) && function_exists( 'delete_site_transient' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall enumerates network plugin transient keys.
			$rows = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
					$site_transient_like
				)
			);
			if ( is_array( $rows ) ) {
				foreach ( $rows as $meta_key ) {
					$meta_key = (string) $meta_key;
					if ( 0 === strpos( $meta_key, '_site_transient_wpcc_' ) ) {
						delete_site_transient( substr( $meta_key, $prefix_len ) );
					}
				}
			}
		}

		if ( method_exists( $wpdb, 'query' ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall sweep removes expired/orphaned network plugin transients.
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
					$site_transient_like,
					$site_timeout_like
				)
			);
		}
	}
}

if ( function_exists( 'is_multisite' ) && is_multisite() ) {
	if ( function_exists( 'get_sites' ) && function_exists( 'switch_to_blog' ) && function_exists( 'restore_current_blog' ) ) {
		$wpcc_site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		if ( is_array( $wpcc_site_ids ) ) {
			foreach ( $wpcc_site_ids as $wpcc_blog_id ) {
				switch_to_blog( (int) $wpcc_blog_id );
				wpcc_uninstall_site_data();
				restore_current_blog();
			}
		}
	} else {
		wpcc_uninstall_site_data();
	}

	wpcc_uninstall_network_data();
} else {
	wpcc_uninstall_site_data();
}

if ( function_exists( 'delete_site_transient' ) ) {
	$wpcc_plugin_hash = md5( 'wp-chinese-converter/wp-chinese-converter.php' );
	delete_site_transient( 'wenpai_upd_neg_' . $wpcc_plugin_hash );
	delete_site_transient( 'wenpai_upd_inf_' . $wpcc_plugin_hash );
}
