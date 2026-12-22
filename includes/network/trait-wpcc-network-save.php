<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Save_Trait
{
    private static function get_post_value($key, $default = null)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- This private helper is called only after the network settings nonce check; each caller applies field-specific validation.
        return isset($_POST[$key]) ? wp_unslash($_POST[$key]) : $default;
    }

    private static function sanitize_imported_basic_settings($settings)
    {
        if (!is_array($settings)) {
            return [];
        }

        $text_keys = [
            "wpcc_default_cntip", "wpcc_default_twtip", "wpcc_default_hktip",
            "wpcc_default_hanstip", "wpcc_default_hanttip", "wpcc_default_sgtip",
            "wpcc_default_jptip", "wpcc_default_nctip",
            "wpcc_default_sitemap_post_type",
        ];
        $integer_keys = [
            "wpcc_default_flag_option", "wpcc_default_enable_extended_langs",
            "wpcc_default_search_conversion", "wpcc_default_use_fullpage_conversion",
            "wpcc_default_no_conversion_qtag", "wpcc_default_enable_post_conversion",
            "wpcc_default_auto_language_recong",
            "wpcc_default_use_permalink", "wpcc_default_use_sitemap",
            "wpcc_default_browser_redirect", "wpcc_default_use_cookie_variant",
            "wpcc_default_first_visit_default", "wpcc_default_no_conversion_ja",
            "wpcc_default_enable_hreflang_x_default",
            "wpcc_default_enable_hreflang_tags",
            "wpcc_default_enable_schema_conversion",
            "wpcc_default_enable_meta_conversion",
            "wpcc_default_enable_cache_addon",
            "wpcc_default_enable_network_module",
        ];
        $sanitized = [];

        foreach ($text_keys as $key) {
            if (array_key_exists($key, $settings)) {
                $sanitized[$key] = sanitize_text_field($settings[$key]);
            }
        }
        foreach ($integer_keys as $key) {
            if (array_key_exists($key, $settings)) {
                $sanitized[$key] = intval($settings[$key]);
            }
        }
        // Accept the legacy export key, but normalize it to the option consumed by the UI/runtime.
        if (!array_key_exists("wpcc_default_no_conversion_qtag", $sanitized) && array_key_exists("wpcc_default_enable_quicktags", $settings)) {
            $sanitized["wpcc_default_no_conversion_qtag"] = intval($settings["wpcc_default_enable_quicktags"]);
        }
        if (isset($settings["wpcc_default_used_langs"]) && is_array($settings["wpcc_default_used_langs"])) {
            $sanitized["wpcc_default_used_langs"] = array_values(array_intersect(
                array_map("sanitize_key", $settings["wpcc_default_used_langs"]),
                ["zh-cn", "zh-tw", "zh-hk", "zh-hans", "zh-hant", "zh-sg", "zh-jp"],
            ));
        }
        if (isset($settings["wpcc_default_engine"])) {
            $engine = sanitize_key($settings["wpcc_default_engine"]);
            $sanitized["wpcc_default_engine"] = in_array($engine, ["mediawiki", "opencc"], true)
                ? $engine
                : "mediawiki";
        }
        if (isset($settings["wpcc_default_post_conversion_target"])) {
            $target = sanitize_key($settings["wpcc_default_post_conversion_target"]);
            if (in_array($target, ["zh-cn", "zh-tw", "zh-hk", "zh-hans", "zh-hant", "zh-sg", "zh-jp"], true)) {
                $sanitized["wpcc_default_post_conversion_target"] = $target;
            }
        }
        if (isset($settings["wpcc_default_hreflang_x_default"])) {
            $sanitized["wpcc_default_hreflang_x_default"] = sanitize_key($settings["wpcc_default_hreflang_x_default"]);
        }
        if (isset($settings["wpcc_default_no_conversion_tag"])) {
            $sanitized["wpcc_default_no_conversion_tag"] = sanitize_textarea_field($settings["wpcc_default_no_conversion_tag"]);
        }

        return $sanitized;
    }

    public static function save_network_settings()
    {
        if (!current_user_can("manage_network_options")) {
            wp_die("您没有足够权限修改这些设置。");
            return;
        }

        check_admin_referer("wpcc_network_settings");

        $current_tab = isset($_POST["tab"])
            ? sanitize_key(self::get_post_value("tab"))
            : "";

        if ($current_tab === "network") {
            update_site_option(
                "wpcc_network_enabled",
                isset($_POST["wpcc_network_enabled"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_network_enforce",
                isset($_POST["wpcc_network_enforce"]) ? 1 : 0,
            );

            $controlled_options = isset(
                $_POST["wpcc_network_controlled_options"],
            )
                ? array_values(array_intersect(array_map("sanitize_key", (array) self::get_post_value("wpcc_network_controlled_options", [])), self::$default_controlled_options))
                : [];
            update_site_option(
                "wpcc_network_controlled_options",
                $controlled_options,
            );
        }

        if ($current_tab === "tools") {
            update_site_option(
                "wpcc_enable_network_tools",
                isset($_POST["wpcc_enable_network_tools"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_allow_site_details",
                isset($_POST["wpcc_allow_site_details"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_enable_bulk_operations",
                isset($_POST["wpcc_enable_bulk_operations"]) ? 1 : 0,
            );
        }

        if ($current_tab === "basic") {
            $default_used_langs = [];
            if (isset($_POST["wpcc_default_variant_zh-cn"])) {
                $default_used_langs[] = "zh-cn";
            }
            if (isset($_POST["wpcc_default_variant_zh-tw"])) {
                $default_used_langs[] = "zh-tw";
            }
            if (isset($_POST["wpcc_default_variant_zh-hk"])) {
                $default_used_langs[] = "zh-hk";
            }
            if (isset($_POST["wpcc_default_variant_zh-hans"])) {
                $default_used_langs[] = "zh-hans";
            }
            if (isset($_POST["wpcc_default_variant_zh-hant"])) {
                $default_used_langs[] = "zh-hant";
            }
            if (isset($_POST["wpcc_default_variant_zh-sg"])) {
                $default_used_langs[] = "zh-sg";
            }
            if (isset($_POST["wpcc_default_variant_zh-jp"])) {
                $default_used_langs[] = "zh-jp";
            }

            // 按网络策略裁剪默认启用语言集
            $ext_enabled = isset($_POST["wpcc_default_enable_extended_langs"])
                ? 1
                : 0;
            $engine = isset($_POST["wpcc_default_engine"])
                ? sanitize_key(self::get_post_value("wpcc_default_engine"))
                : get_site_option("wpcc_default_engine", "opencc");
            if (!in_array($engine, ["mediawiki", "opencc"], true)) {
                $engine = "mediawiki";
            }

            // 1) 扩展语言未启用时，仅保留基础三种
            if (!$ext_enabled) {
                $base_langs = ["zh-cn", "zh-tw", "zh-hk"];
                $default_used_langs = array_values(
                    array_intersect($default_used_langs, $base_langs),
                );
            }
            // 2) 非 OpenCC 引擎时移除 zh-jp
            if ($engine !== "opencc") {
                $default_used_langs = array_values(
                    array_diff($default_used_langs, ["zh-jp"]),
                );
            }
            // 3) 兜底：至少保留一种
            if (empty($default_used_langs)) {
                $default_used_langs = ["zh-cn"];
            }

            update_site_option("wpcc_default_used_langs", $default_used_langs);
            update_site_option(
                "wpcc_default_cntip",
                sanitize_text_field(self::get_post_value("wpcc_default_cntip", "简体")),
            );
            update_site_option(
                "wpcc_default_twtip",
                sanitize_text_field(self::get_post_value("wpcc_default_twtip", "繁体")),
            );
            update_site_option(
                "wpcc_default_hktip",
                sanitize_text_field(self::get_post_value("wpcc_default_hktip", "港澳")),
            );
            update_site_option(
                "wpcc_default_hanstip",
                sanitize_text_field(self::get_post_value("wpcc_default_hanstip", "简体")),
            );
            update_site_option(
                "wpcc_default_hanttip",
                sanitize_text_field(self::get_post_value("wpcc_default_hanttip", "繁体")),
            );
            update_site_option(
                "wpcc_default_sgtip",
                sanitize_text_field(self::get_post_value("wpcc_default_sgtip", "马新")),
            );
            update_site_option(
                "wpcc_default_jptip",
                sanitize_text_field(self::get_post_value("wpcc_default_jptip", "日式")),
            );

            update_site_option(
                "wpcc_default_nctip",
                sanitize_text_field(self::get_post_value("wpcc_default_nctip", "简体")),
            );
            update_site_option(
                "wpcc_default_flag_option",
                intval(self::get_post_value("wpcc_default_flag_option", 1)),
            );
            update_site_option(
                "wpcc_default_enable_extended_langs",
                $ext_enabled,
            );

            update_site_option("wpcc_default_engine", $engine);
            update_site_option(
                "wpcc_default_search_conversion",
                intval(self::get_post_value("wpcc_default_search_conversion", 1)),
            );
            update_site_option(
                "wpcc_default_use_fullpage_conversion",
                isset($_POST["wpcc_default_use_fullpage_conversion"]) ? 1 : 0,
            );

            update_site_option(
                "wpcc_default_no_conversion_qtag",
                isset($_POST["wpcc_default_no_conversion_qtag"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_default_enable_post_conversion",
                isset($_POST["wpcc_default_enable_post_conversion"]) ? 1 : 0,
            );
            if (isset($_POST["wpcc_default_post_conversion_target"])) {
                update_site_option(
                    "wpcc_default_post_conversion_target",
                    sanitize_text_field(
                        self::get_post_value("wpcc_default_post_conversion_target"),
                    ),
                );
            }

            update_site_option(
                "wpcc_default_use_permalink",
                intval(self::get_post_value("wpcc_default_use_permalink", 0)),
            );
            update_site_option(
                "wpcc_default_sitemap_post_type",
                sanitize_text_field(
                    self::get_post_value("wpcc_default_sitemap_post_type", "post,page"),
                ),
            );
            update_site_option(
                "wpcc_default_use_sitemap",
                isset($_POST["wpcc_default_use_sitemap"]) ? 1 : 0,
            );

            update_site_option(
                "wpcc_default_browser_redirect",
                intval(self::get_post_value("wpcc_default_browser_redirect", 0)),
            );
            update_site_option(
                "wpcc_default_use_cookie_variant",
                intval(self::get_post_value("wpcc_default_use_cookie_variant", 0)),
            );
            update_site_option(
                "wpcc_default_first_visit_default",
                isset($_POST["wpcc_default_first_visit_default"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_default_auto_language_recong",
                isset($_POST["wpcc_default_auto_language_recong"]) ? 1 : 0,
            );

            update_site_option(
                "wpcc_default_no_conversion_tag",
                sanitize_textarea_field(
                    self::get_post_value("wpcc_default_no_conversion_tag", ""),
                ),
            );
            update_site_option(
                "wpcc_default_no_conversion_ja",
                isset($_POST["wpcc_default_no_conversion_ja"]) ? 1 : 0,
            );

            update_site_option(
                "wpcc_default_enable_hreflang_x_default",
                isset($_POST["wpcc_default_enable_hreflang_x_default"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_default_hreflang_x_default",
                sanitize_text_field(
                    self::get_post_value("wpcc_default_hreflang_x_default", "zh-cn"),
                ),
            );
            update_site_option(
                "wpcc_default_enable_hreflang_tags",
                isset($_POST["wpcc_default_enable_hreflang_tags"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_default_enable_schema_conversion",
                isset($_POST["wpcc_default_enable_schema_conversion"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_default_enable_meta_conversion",
                isset($_POST["wpcc_default_enable_meta_conversion"]) ? 1 : 0,
            );

            update_site_option(
                "wpcc_default_enable_cache_addon",
                isset($_POST["wpcc_default_enable_cache_addon"]) ? 1 : 0,
            );
            update_site_option(
                "wpcc_default_enable_network_module",
                isset($_POST["wpcc_default_enable_network_module"]) ? 1 : 0,
            );

            // 自动同步：如果启用了网络级管理，则将被网络控制的基础设置同步到所有子站点
            $network_enabled = get_site_option("wpcc_network_enabled", 1);
            if ($network_enabled) {
                $controlled_options = get_site_option(
                    "wpcc_network_controlled_options",
                    self::$default_controlled_options,
                );
                if (!is_array($controlled_options)) {
                    $controlled_options = explode(
                        ",",
                        (string) $controlled_options,
                    );
                }
                $sync_settings = [];

                // 构建 从受控的站点级键 -> 网络默认键 的映射
                $map = [
                    "wpcc_used_langs" => "wpcc_default_used_langs",
                    "cntip" => "wpcc_default_cntip",
                    "twtip" => "wpcc_default_twtip",
                    "hktip" => "wpcc_default_hktip",
                    "hanstip" => "wpcc_default_hanstip",
                    "hanttip" => "wpcc_default_hanttip",
                    "sgtip" => "wpcc_default_sgtip",
                    "jptip" => "wpcc_default_jptip",
                    "nctip" => "wpcc_default_nctip",
                    "wpcc_flag_option" => "wpcc_default_flag_option",
                    // 扩展语言模块（单站点键为 wpcc_show_more_langs）
                    "wpcc_show_more_langs" =>
                        "wpcc_default_enable_extended_langs",
                    "wpcc_engine" => "wpcc_default_engine",
                    "wpcc_search_conversion" =>
                        "wpcc_default_search_conversion",
                    "wpcc_use_fullpage_conversion" =>
                        "wpcc_default_use_fullpage_conversion",
                    // 快速标签（单站点键为 wpcc_no_conversion_qtag）
                    "wpcc_no_conversion_qtag" =>
                        "wpcc_default_no_conversion_qtag",
                    "wpcc_enable_post_conversion" =>
                        "wpcc_default_enable_post_conversion",
                    "wpcc_post_conversion_target" =>
                        "wpcc_default_post_conversion_target",
                    "wpcc_use_permalink" => "wpcc_default_use_permalink",
                    "wpcco_sitemap_post_type" =>
                        "wpcc_default_sitemap_post_type",
                    "wpcco_use_sitemap" => "wpcc_default_use_sitemap",
                    "wpcc_browser_redirect" => "wpcc_default_browser_redirect",
                    "wpcc_auto_language_recong" =>
                        "wpcc_default_auto_language_recong",
                    "wpcc_use_cookie_variant" =>
                        "wpcc_default_use_cookie_variant",
                    "wpcc_first_visit_default" =>
                        "wpcc_default_first_visit_default",
                    "wpcc_no_conversion_tag" =>
                        "wpcc_default_no_conversion_tag",
                    "wpcc_no_conversion_ja" => "wpcc_default_no_conversion_ja",
                    "wpcc_hreflang_x_default" =>
                        "wpcc_default_hreflang_x_default",
                    "wpcc_enable_hreflang_tags" =>
                        "wpcc_default_enable_hreflang_tags",
                    "wpcc_enable_hreflang_x_default" =>
                        "wpcc_default_enable_hreflang_x_default",
                    "wpcc_enable_schema_conversion" =>
                        "wpcc_default_enable_schema_conversion",
                    "wpcc_enable_meta_conversion" =>
                        "wpcc_default_enable_meta_conversion",
                    "wpcc_enable_cache_addon" =>
                        "wpcc_default_enable_cache_addon",
                    "wpcc_enable_network_module" =>
                        "wpcc_default_enable_network_module",
                ];

                foreach ($controlled_options as $local_key) {
                    if (isset($map[$local_key])) {
                        $network_key = $map[$local_key];
                        $sync_settings[$network_key] = get_site_option(
                            $network_key,
                        );
                    }
                }

                // 仅当有需要同步的键时才应用
                if (!empty($sync_settings)) {
                    self::apply_settings_to_all_sites($sync_settings);
                }
            }
        }

        $redirect_url = add_query_arg(
            [
                "page" => "wpcc-network",
                "updated" => "true",
            ],
            network_admin_url("settings.php"),
        );

        if (!empty($current_tab)) {
            $redirect_url = add_query_arg("tab", $current_tab, $redirect_url);
        }

        wp_safe_redirect($redirect_url);
        exit();
    }

}
