<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_IO_Trait
{
    public static function export_settings()
    {
        if (!current_user_can("manage_network_options")) {
            wp_die("您没有足够权限执行此操作。");
            return;
        }

        check_admin_referer("wpcc_export_settings");

        $export_data = [];

        if (isset($_POST["export_network_settings"])) {
            $export_data["network_settings"] = [
                "wpcc_network_enabled" => get_site_option(
                    "wpcc_network_enabled",
                    0,
                ),
                "wpcc_network_enforce" => get_site_option(
                    "wpcc_network_enforce",
                    0,
                ),
            ];
        }

        if (isset($_POST["export_basic_settings"])) {
                $export_data["basic_settings"] = [
                    "wpcc_default_used_langs" => get_site_option(
                    "wpcc_default_used_langs",
                    ["zh-cn", "zh-tw"],
                ),
                "wpcc_default_cntip" => get_site_option(
                    "wpcc_default_cntip",
                    "简体",
                ),
                "wpcc_default_twtip" => get_site_option(
                    "wpcc_default_twtip",
                    "繁体",
                ),
                "wpcc_default_hktip" => get_site_option(
                    "wpcc_default_hktip",
                    "港澳",
                ),
                "wpcc_default_hanstip" => get_site_option(
                    "wpcc_default_hanstip",
                    "简体",
                ),
                "wpcc_default_hanttip" => get_site_option(
                    "wpcc_default_hanttip",
                    "繁体",
                ),
                "wpcc_default_sgtip" => get_site_option(
                    "wpcc_default_sgtip",
                    "马新",
                ),
                "wpcc_default_jptip" => get_site_option(
                    "wpcc_default_jptip",
                    "日式",
                ),
                "wpcc_default_nctip" => get_site_option(
                    "wpcc_default_nctip",
                    "简体",
                ),
                "wpcc_default_flag_option" => get_site_option(
                    "wpcc_default_flag_option",
                    1,
                ),
                "wpcc_default_enable_extended_langs" => get_site_option(
                    "wpcc_default_enable_extended_langs",
                    1,
                ),
                "wpcc_default_engine" => get_site_option(
                    "wpcc_default_engine",
                    "opencc",
                ),
                "wpcc_default_search_conversion" => get_site_option(
                    "wpcc_default_search_conversion",
                    1,
                ),
                "wpcc_default_use_fullpage_conversion" => get_site_option(
                    "wpcc_default_use_fullpage_conversion",
                    1,
                ),
                "wpcc_default_no_conversion_qtag" => get_site_option(
                    "wpcc_default_no_conversion_qtag",
                    1,
                ),
                "wpcc_default_enable_post_conversion" => get_site_option(
                    "wpcc_default_enable_post_conversion",
                    0,
                ),
                "wpcc_default_post_conversion_target" => get_site_option(
                    "wpcc_default_post_conversion_target",
                    "zh-tw",
                ),
                "wpcc_default_use_permalink" => get_site_option(
                    "wpcc_default_use_permalink",
                    0,
                ),
                "wpcc_default_sitemap_post_type" => get_site_option(
                    "wpcc_default_sitemap_post_type",
                    "post,page",
                ),
                "wpcc_default_use_sitemap" => get_site_option(
                    "wpcc_default_use_sitemap",
                    1,
                ),
                "wpcc_default_browser_redirect" => get_site_option(
                    "wpcc_default_browser_redirect",
                    0,
                ),
                "wpcc_default_auto_language_recong" => get_site_option(
                    "wpcc_default_auto_language_recong",
                    0,
                ),
                    "wpcc_default_use_cookie_variant" => get_site_option(
                        "wpcc_default_use_cookie_variant",
                        0,
                    ),
                    "wpcc_default_first_visit_default" => get_site_option(
                        "wpcc_default_first_visit_default",
                        0,
                    ),
                "wpcc_default_no_conversion_tag" => get_site_option(
                    "wpcc_default_no_conversion_tag",
                    "",
                ),
                "wpcc_default_no_conversion_ja" => get_site_option(
                    "wpcc_default_no_conversion_ja",
                    0,
                ),
                "wpcc_default_hreflang_x_default" => get_site_option(
                    "wpcc_default_hreflang_x_default",
                    "zh-cn",
                ),
                "wpcc_default_enable_hreflang_x_default" => get_site_option(
                    "wpcc_default_enable_hreflang_x_default",
                    1,
                ),
                "wpcc_default_enable_hreflang_tags" => get_site_option(
                    "wpcc_default_enable_hreflang_tags",
                    1,
                ),
                "wpcc_default_enable_schema_conversion" => get_site_option(
                    "wpcc_default_enable_schema_conversion",
                    1,
                ),
                "wpcc_default_enable_meta_conversion" => get_site_option(
                    "wpcc_default_enable_meta_conversion",
                    1,
                ),
                "wpcc_default_enable_cache_addon" => get_site_option(
                    "wpcc_default_enable_cache_addon",
                    1,
                ),
                "wpcc_default_enable_network_module" => get_site_option(
                    "wpcc_default_enable_network_module",
                    1,
                ),
            ];
        }

        if (isset($_POST["export_controlled_options"])) {
            $export_data["controlled_options"] = [
                "wpcc_network_controlled_options" => get_site_option(
                    "wpcc_network_controlled_options",
                    self::$default_controlled_options,
                ),
            ];
        }

        $export_data["export_info"] = [
            "plugin_version" => wpcc_VERSION,
            "export_date" => current_time("mysql"),
            "site_url" => network_site_url(),
        ];

		$filename = "wpcc-network-settings-" . current_time("Y-m-d-H-i-s") . ".json";

        header("Content-Type: application/json");
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header("Cache-Control: no-cache, must-revalidate");
        header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

        echo json_encode(
            $export_data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE,
        );
        exit();
    }

    public static function import_settings()
    {
        if (!current_user_can("manage_network_options")) {
            wp_die("您没有足够权限执行此操作。");
            return;
        }

        check_admin_referer("wpcc_import_settings");

        if (
            !isset(
                $_FILES["import_file"],
                $_FILES["import_file"]["error"],
                $_FILES["import_file"]["tmp_name"],
                $_FILES["import_file"]["name"],
                $_FILES["import_file"]["size"],
            ) ||
            UPLOAD_ERR_OK !== intval($_FILES["import_file"]["error"])
        ) {
            wp_die("文件上传失败，请重试。");
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PHP upload metadata is validated before the temporary file is read.
        $uploaded_file = $_FILES["import_file"];
        $tmp_name = (string) $uploaded_file["tmp_name"];
        $extension = strtolower(pathinfo((string) $uploaded_file["name"], PATHINFO_EXTENSION));
        if (
            !is_uploaded_file($tmp_name) ||
            "json" !== $extension ||
            intval($uploaded_file["size"]) > 1048576
        ) {
            wp_die("仅允许导入不超过 1 MiB 的 JSON 文件。");
            return;
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading a validated PHP upload temporary file.
        $file_content = file_get_contents($tmp_name);
        $import_data = json_decode($file_content, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($import_data)) {
            wp_die("无效的JSON文件，请检查文件格式。");
            return;
        }

        if (
            isset($_POST["import_network_settings"]) &&
            isset($import_data["network_settings"]) &&
            is_array($import_data["network_settings"])
        ) {
            foreach (["wpcc_network_enabled", "wpcc_network_enforce"] as $key) {
                if (array_key_exists($key, $import_data["network_settings"])) {
                    update_site_option($key, intval($import_data["network_settings"][$key]));
                }
            }
        }

        $basic_settings = isset($import_data["basic_settings"])
            ? self::sanitize_imported_basic_settings($import_data["basic_settings"])
            : [];

        if (isset($_POST["import_basic_settings"])) {
            foreach ($basic_settings as $key => $value) {
                update_site_option($key, $value);
            }
        }

        if (
            isset($_POST["import_controlled_options"]) &&
            isset($import_data["controlled_options"]["wpcc_network_controlled_options"]) &&
            is_array($import_data["controlled_options"]["wpcc_network_controlled_options"])
        ) {
            $controlled_options = array_values(array_intersect(
                array_map(
                    "sanitize_key",
                    $import_data["controlled_options"]["wpcc_network_controlled_options"],
                ),
                self::$default_controlled_options,
            ));
            update_site_option("wpcc_network_controlled_options", $controlled_options);
        }

        if (isset($_POST["apply_to_existing_sites"]) && !empty($basic_settings)) {
            self::apply_settings_to_all_sites($basic_settings);
        }

        $redirect_url = add_query_arg(
            [
                "page" => "wpcc-network",
                "tab" => "import_export",
                "imported" => "true",
            ],
            network_admin_url("settings.php"),
        );

        wp_safe_redirect($redirect_url);
        exit();
    }

    public static function reset_network_settings()
    {
        if (!current_user_can("manage_network_options")) {
            wp_die("您没有足够权限执行此操作。");
            return;
        }

        check_admin_referer("wpcc_reset_network_settings");

        delete_site_option("wpcc_network_enabled");
        delete_site_option("wpcc_network_enforce");
        delete_site_option("wpcc_default_engine");
        delete_site_option("wpcc_allow_site_override");
        delete_site_option("wpcc_default_languages");
        delete_site_option("wpcc_default_search_conversion");
        delete_site_option("wpcc_default_use_fullpage_conversion");
        delete_site_option("wpcc_default_enable_hreflang_tags");
        delete_site_option("wpcc_default_enable_schema_conversion");
        delete_site_option("wpcc_default_enable_meta_conversion");
        delete_site_option("wpcc_network_controlled_options");

        $redirect_url = add_query_arg(
            [
                "page" => "wpcc-network",
                "tab" => "import_export",
                "reset" => "true",
            ],
            network_admin_url("settings.php"),
        );

        wp_safe_redirect($redirect_url);
        exit();
    }

}
