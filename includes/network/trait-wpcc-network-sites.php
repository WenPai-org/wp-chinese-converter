<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Sites_Trait
{
    public static function display_sites_status()
    {
        $sites = get_sites(["number" => 50]);

        if (empty($sites)) {
            echo "<p>没有找到站点。</p>";
            return;
        }

        echo '<table class="wp-list-table widefat fixed striped">';
        echo "<thead><tr><th>站点</th><th>转换引擎</th><th>启用语言</th><th>状态</th></tr></thead>";
        echo "<tbody>";

        foreach ($sites as $site) {
            switch_to_blog($site->blog_id);

            $site_options = get_option("wpcc_options", []);
            $engine = $site_options["wpcc_engine"] ?? "mediawiki";
            $languages = $site_options["wpcc_used_langs"] ?? [];
            $active = is_plugin_active(
                "wp-chinese-converter/wp-chinese-converter.php",
            );

            echo "<tr>";
            echo '<td><a href="' .
                esc_url(get_home_url()) .
                '">' .
                esc_html(get_bloginfo("name")) .
                "</a></td>";
            echo "<td>" . esc_html($engine) . "</td>";
            echo "<td>" . esc_html(implode(", ", $languages)) . "</td>";
            echo "<td>" . ($active ? "✅ 激活" : "❌ 未激活") . "</td>";
            echo "</tr>";

            restore_current_blog();
        }

        echo "</tbody></table>";
    }


    private static function apply_settings_to_all_sites($settings)
    {
        $sites = get_sites();

        // 获取网络主站的固定链接结构，作为必要时的回填模板
        $main_site_id = function_exists('get_main_site_id') ? get_main_site_id() : (is_multisite() ? get_network()->site_id : get_current_blog_id());
        $network_permalink_structure = '';
        if ($main_site_id) {
            switch_to_blog($main_site_id);
            $network_permalink_structure = (string) get_option('permalink_structure', '');
            restore_current_blog();
        }

        foreach ($sites as $site) {
            switch_to_blog($site->blog_id);

            $current_options = get_option('wpcc_options', array());

            if (isset($settings["wpcc_default_used_langs"])) {
                $current_options["wpcc_used_langs"] =
                    $settings["wpcc_default_used_langs"];
            }
            if (isset($settings["wpcc_default_cntip"])) {
                $current_options["cntip"] = $settings["wpcc_default_cntip"];
            }
            if (isset($settings["wpcc_default_twtip"])) {
                $current_options["twtip"] = $settings["wpcc_default_twtip"];
            }
            if (isset($settings["wpcc_default_hktip"])) {
                $current_options["hktip"] = $settings["wpcc_default_hktip"];
            }
            if (isset($settings["wpcc_default_hanstip"])) {
                $current_options["hanstip"] = $settings["wpcc_default_hanstip"];
            }
            if (isset($settings["wpcc_default_hanttip"])) {
                $current_options["hanttip"] = $settings["wpcc_default_hanttip"];
            }
            if (isset($settings["wpcc_default_sgtip"])) {
                $current_options["sgtip"] = $settings["wpcc_default_sgtip"];
            }
            if (isset($settings["wpcc_default_jptip"])) {
                $current_options["jptip"] = $settings["wpcc_default_jptip"];
            }
            if (isset($settings["wpcc_default_nctip"])) {
                $current_options["nctip"] = $settings["wpcc_default_nctip"];
            }
            if (isset($settings["wpcc_default_flag_option"])) {
                $current_options["wpcc_flag_option"] =
                    $settings["wpcc_default_flag_option"];
            }
            if (isset($settings["wpcc_default_enable_extended_langs"])) {
                $current_options["wpcc_show_more_langs"] =
                    $settings["wpcc_default_enable_extended_langs"];
            }
            if (isset($settings["wpcc_default_engine"])) {
                $current_options["wpcc_engine"] =
                    $settings["wpcc_default_engine"];
            }
            if (isset($settings["wpcc_default_search_conversion"])) {
                $current_options["wpcc_search_conversion"] =
                    $settings["wpcc_default_search_conversion"];
            }
            if (isset($settings["wpcc_default_use_fullpage_conversion"])) {
                $current_options["wpcc_use_fullpage_conversion"] =
                    $settings["wpcc_default_use_fullpage_conversion"];
            }
            if (isset($settings["wpcc_default_enable_hreflang_tags"])) {
                $current_options["wpcc_enable_hreflang_tags"] =
                    $settings["wpcc_default_enable_hreflang_tags"];
            }
            if (isset($settings["wpcc_default_enable_schema_conversion"])) {
                $current_options["wpcc_enable_schema_conversion"] =
                    $settings["wpcc_default_enable_schema_conversion"];
            }
            if (isset($settings["wpcc_default_enable_meta_conversion"])) {
                $current_options["wpcc_enable_meta_conversion"] =
                    $settings["wpcc_default_enable_meta_conversion"];
            }
            if (isset($settings["wpcc_default_no_conversion_qtag"])) {
                $current_options["wpcc_no_conversion_qtag"] =
                    $settings["wpcc_default_no_conversion_qtag"];
            }
            if (isset($settings["wpcc_default_enable_post_conversion"])) {
                $current_options["wpcc_enable_post_conversion"] =
                    $settings["wpcc_default_enable_post_conversion"];
            }
            if (isset($settings["wpcc_default_post_conversion_target"])) {
                $current_options["wpcc_post_conversion_target"] =
                    $settings["wpcc_default_post_conversion_target"];
            }
            if (isset($settings["wpcc_default_use_permalink"])) {
                $current_options["wpcc_use_permalink"] =
                    $settings["wpcc_default_use_permalink"];
            }
            if (isset($settings["wpcc_default_sitemap_post_type"])) {
                $current_options["wpcco_sitemap_post_type"] =
                    $settings["wpcc_default_sitemap_post_type"];
            }
            if (isset($settings["wpcc_default_use_sitemap"])) {
                $current_options["wpcco_use_sitemap"] =
                    $settings["wpcc_default_use_sitemap"];
            }
            if (isset($settings["wpcc_default_browser_redirect"])) {
                $current_options["wpcc_browser_redirect"] =
                    $settings["wpcc_default_browser_redirect"];
            }
            if (isset($settings["wpcc_default_use_cookie_variant"])) {
                $current_options["wpcc_use_cookie_variant"] =
                    $settings["wpcc_default_use_cookie_variant"];
            }
            if (isset($settings["wpcc_default_first_visit_default"])) {
                $current_options["wpcc_first_visit_default"] =
                    $settings["wpcc_default_first_visit_default"] ? 1 : 0;
            }
            if (isset($settings["wpcc_default_auto_language_recong"])) {
                $current_options["wpcc_auto_language_recong"] =
                    $settings["wpcc_default_auto_language_recong"];
            }
            if (isset($settings["wpcc_default_no_conversion_tag"])) {
                $current_options["wpcc_no_conversion_tag"] =
                    $settings["wpcc_default_no_conversion_tag"];
            }
            if (isset($settings["wpcc_default_no_conversion_ja"])) {
                $current_options["wpcc_no_conversion_ja"] =
                    $settings["wpcc_default_no_conversion_ja"];
            }
            if (isset($settings["wpcc_default_hreflang_x_default"])) {
                $current_options["wpcc_hreflang_x_default"] =
                    $settings["wpcc_default_hreflang_x_default"];
            }
            if (isset($settings["wpcc_default_enable_cache_addon"])) {
                $current_options["wpcc_enable_cache_addon"] =
                    $settings["wpcc_default_enable_cache_addon"];
            }
            if (isset($settings["wpcc_default_enable_network_module"])) {
                $current_options["wpcc_enable_network_module"] =
                    $settings["wpcc_default_enable_network_module"];
            }

            update_option('wpcc_options', $current_options);

            // 若子站启用了插件的固定链接模式，但 WP 仍是默认朴素结构，则回填网络主站的固定链接结构，避免 404
            $site_permastruct = (string) get_option('permalink_structure', '');
            $wpcc_use_permalink = isset($current_options['wpcc_use_permalink']) ? (int) $current_options['wpcc_use_permalink'] : 0;
            if ($wpcc_use_permalink !== 0 && empty($site_permastruct) && !empty($network_permalink_structure)) {
                update_option('permalink_structure', $network_permalink_structure);
            }

            // 确保在网络同步后，为每个子站自动刷新重写规则，避免新语言路径 404
            if (function_exists('flush_rewrite_rules')) {
                // 将子站的最新选项注入全局，供重写规则过滤器使用
                global $wpcc_options, $wp_rewrite;
                $wpcc_options = $current_options;

                if (!has_filter('rewrite_rules_array', 'wpcc_rewrite_rules')) {
                    add_filter('rewrite_rules_array', 'wpcc_rewrite_rules');
                }

                // 重新初始化并强制刷新（hard）
                if (isset($wp_rewrite) && is_object($wp_rewrite)) {
                    $wp_rewrite->init();
                }
                flush_rewrite_rules(true);
            }

            restore_current_blog();
        }
    }

    public static function bulk_reset_sites()
    {
        if (!current_user_can("manage_network_options")) {
            wp_die("您没有足够权限执行此操作。");
            return;
        }

        check_admin_referer("wpcc_bulk_reset_sites");

        if (!isset($_POST["wpcc_bulk_reset_confirm"])) {
            wp_die("请确认批量重置操作。");
            return;
        }

        $sites = get_sites();
        $reset_count = 0;

        foreach ($sites as $site) {
            switch_to_blog($site->blog_id);

            // 删除站点的 WPCC 设置
            $deleted = delete_option("wpcc_options");
            if ($deleted) {
                $reset_count++;
            }

            restore_current_blog();
        }

        $redirect_url = add_query_arg(
            [
                "page" => "wpcc-network",
                "tab" => "tools",
                "bulk_reset" => "true",
                "reset_count" => $reset_count,
            ],
            network_admin_url("settings.php"),
        );

        wp_safe_redirect($redirect_url);
        exit();
    }
}
