<?php

if (!defined("ABSPATH")) {
    exit();
}

require_once __DIR__ . "/trait-wpcc-network-tab-network.php";
require_once __DIR__ . "/trait-wpcc-network-tab-basic.php";
require_once __DIR__ . "/trait-wpcc-network-tab-basic-advanced.php";
require_once __DIR__ . "/trait-wpcc-network-tab-import-export.php";
require_once __DIR__ . "/trait-wpcc-network-tab-tools.php";
require_once __DIR__ . "/trait-wpcc-network-tab-tools-ops.php";
require_once __DIR__ . "/trait-wpcc-network-save.php";
require_once __DIR__ . "/trait-wpcc-network-io.php";
require_once __DIR__ . "/trait-wpcc-network-sites.php";

class WPCC_Network_Settings
{
    use WPCC_Network_Tab_Network_Trait;
    use WPCC_Network_Tab_Basic_Trait;
    use WPCC_Network_Tab_Basic_Advanced_Trait;
    use WPCC_Network_Tab_Import_Export_Trait;
    use WPCC_Network_Tab_Tools_Trait;
    use WPCC_Network_Tab_Tools_Ops_Trait;
    use WPCC_Network_Save_Trait;
    use WPCC_Network_IO_Trait;
    use WPCC_Network_Sites_Trait;

    private static $default_controlled_options = [
        // 语言与界面
        "wpcc_used_langs",
        "cntip",
        "twtip",
        "hktip",
        "hanstip",
        "hanttip",
        "sgtip",
        "jptip",
        "nctip",
        "wpcc_flag_option",
        "wpcc_show_more_langs",
        // 引擎与核心
        "wpcc_engine",
        "wpcc_search_conversion",
        "wpcc_use_fullpage_conversion",
        // 编辑器
        "wpcc_no_conversion_qtag",
        "wpcc_enable_post_conversion",
        "wpcc_post_conversion_target",
        // URL 与站点地图
        "wpcc_use_permalink",
        "wpcco_sitemap_post_type",
        "wpcco_use_sitemap",
        // 智能检测
        "wpcc_browser_redirect",
        "wpcc_auto_language_recong",
        "wpcc_use_cookie_variant",
        "wpcc_first_visit_default",
        // 过滤
        "wpcc_no_conversion_tag",
        "wpcc_no_conversion_ja",
        // SEO
        "wpcc_hreflang_x_default",
        "wpcc_enable_hreflang_tags",
        "wpcc_enable_hreflang_x_default",
        "wpcc_enable_schema_conversion",
        "wpcc_enable_meta_conversion",
        // 兼容性
        "wpcc_enable_cache_addon",
        "wpcc_enable_network_module",
    ];

    public static function init()
    {
        if (!is_multisite()) {
            return;
        }

        add_action("network_admin_menu", [__CLASS__, "add_network_menu"]);
        add_action("admin_enqueue_scripts", [__CLASS__, "enqueue_network_assets"]);
        add_action("admin_action_wpcc_network_settings", [
            __CLASS__,
            "save_network_settings",
        ]);
        if (class_exists("WPCC_Multisite_UI", false)) {
            add_action(
                "admin_action_" . WPCC_Multisite_UI::SAVE_ACTION,
                static function () {
                    WPCC_Multisite_UI::handle_network_save();
                }
            );
        }
        add_action("admin_action_wpcc_export_settings", [
            __CLASS__,
            "export_settings",
        ]);
        add_action("admin_action_wpcc_import_settings", [
            __CLASS__,
            "import_settings",
        ]);
        add_action("admin_action_wpcc_reset_network_settings", [
            __CLASS__,
            "reset_network_settings",
        ]);
        add_action("admin_action_wpcc_bulk_reset_sites", [
            __CLASS__,
            "bulk_reset_sites",
        ]);
        add_action("admin_notices", [__CLASS__, "network_managed_notice"]);
        add_action("network_admin_notices", [
            __CLASS__,
            "network_admin_notices",
        ]);

        add_action(
            "admin_menu",
            [__CLASS__, "maybe_remove_site_menu"],
            999,
        );
    }

    public static function add_network_menu()
    {
        add_submenu_page(
            "settings.php",
            "文派译词 网络设置",
            "文派译词",
            "manage_network_options",
            "wpcc-network",
            [__CLASS__, "render_network_page"],
        );
    }

    public static function enqueue_network_assets($hook_suffix = "")
    {
        $page = isset($_GET["page"]) && is_scalar($_GET["page"])
            ? sanitize_key(wp_unslash((string) $_GET["page"]))
            : "";
        if ("settings_page_wpcc-network" !== (string) $hook_suffix && "wpcc-network" !== $page) {
            return;
        }
        if (function_exists("wenpai_admin_ui_boot")) {
            wenpai_admin_ui_boot();
        }
        if (class_exists("Wenpai_Admin_Loader", false)) {
            Wenpai_Admin_Loader::enqueue(["full" => true, "body" => "wpcc-admin"]);
        }
        if (function_exists("wp_enqueue_style")) {
            $plugin_file = dirname(__DIR__, 2) . "/wp-chinese-converter.php";
            $base_url    = function_exists("plugin_dir_url")
                ? plugin_dir_url($plugin_file)
                : (defined("wpcc_DIR_URL") ? (string) wpcc_DIR_URL : "");
            $version     = defined("wpcc_VERSION") ? (string) wpcc_VERSION : "1.5.2";
            wp_enqueue_style("wpcc-admin", $base_url . "assets/admin/wpcc-admin.css", ["wenpai-admin-ui"], $version);
        }
    }

    public static function maybe_remove_site_menu()
    {
        $hide = class_exists("WPCC_Multisite_Store", false)
            ? WPCC_Multisite_Store::should_hide_subsite_menu()
            : (bool) self::is_network_enforced();
        if ($hide) {
            remove_submenu_page("options-general.php", "wp-chinese-converter");
        }
    }

    public static function network_managed_notice()
    {
        if (!is_multisite() || is_network_admin()) {
            return;
        }

        $screen = get_current_screen();
        if (!$screen || $screen->id !== "settings_page_wp-chinese-converter") {
            return;
        }

        $network_controlled_options = get_site_option(
            "wpcc_network_controlled_options",
            self::$default_controlled_options,
        );
        if (!is_array($network_controlled_options)) {
            $network_controlled_options = explode(
                ",",
                $network_controlled_options,
            );
        }

        $controlled_count = count($network_controlled_options);

        if (get_site_option("wpcc_network_enforce", 0)) {
            echo '<div class="notice notice-warning"><p>' .
                "WP Chinese Converter 插件正由网络管理员强制管理。所有设置将使用网络级别配置，任何更改将被忽略。如有疑问请联系网络管理员。" .
                "</p></div>";
        } elseif ($controlled_count > 0) {
            echo '<div class="notice notice-info"><p>' .
                sprintf(
                    "WP Chinese Converter 插件的 %d 项设置由网络管理员控制。这些设置的更改将不会生效。",
                    absint( $controlled_count ),
                ) .
                "</p></div>";
        }
    }

    public static function network_admin_notices()
    {
        if (isset($_GET["updated"]) && sanitize_key(wp_unslash($_GET["updated"])) === "true") {
            echo '<div class="notice notice-success is-dismissible"><p>网络设置已更新。</p></div>';
        }
        if (isset($_GET["imported"]) && sanitize_key(wp_unslash($_GET["imported"])) === "true") {
            echo '<div class="notice notice-success is-dismissible"><p>设置导入成功。</p></div>';
        }
        if (isset($_GET["reset"]) && sanitize_key(wp_unslash($_GET["reset"])) === "true") {
            echo '<div class="notice notice-success is-dismissible"><p>网络设置已重置为默认值。</p></div>';
        }
        if (isset($_GET["bulk_reset"]) && sanitize_key(wp_unslash($_GET["bulk_reset"])) === "true") {
            $reset_count = isset($_GET["reset_count"])
                ? intval(wp_unslash($_GET["reset_count"]))
                : 0;
            echo '<div class="notice notice-success is-dismissible"><p>已成功重置 ' .
                esc_html( absint( $reset_count ) ) .
                " 个站点的设置。</p></div>";
        }
    }

    public static function is_network_enforced()
    {
        return get_site_option("wpcc_network_enforce", 0);
    }

    public static function is_option_controlled($option_name)
    {
        if (!is_multisite()) {
            return false;
        }

        $controlled_options = get_site_option(
            "wpcc_network_controlled_options",
            self::$default_controlled_options,
        );
        return in_array($option_name, $controlled_options);
    }

    public static function get_network_option($option_name, $default = null)
    {
        if (self::is_option_controlled($option_name)) {
            return get_site_option($option_name, $default);
        }
        return $default;
    }

    public static function render_network_page()
    {
        if (class_exists("WPCC_Multisite_UI", false) && class_exists("Wenpai_Admin_Shell", false)) {
            WPCC_Multisite_UI::render_network_page();
            return;
        }
        $active_tab = isset($_GET["tab"])
            ? sanitize_key(wp_unslash($_GET["tab"]))
            : "network";

        if (class_exists("Wenpai_Admin_Loader", false)) {
            Wenpai_Admin_Loader::enqueue(["full" => true, "body" => "wpcc-admin"]);
        }

        wp_enqueue_style(
            "wpcc-admin",
            plugin_dir_url(
                dirname(dirname(__DIR__)) . "/wp-chinese-converter.php",
            ) . "assets/admin/wpcc-admin.css",
            [],
            wpcc_VERSION,
        );

        wp_enqueue_script(
            "wpcc-admin",
            plugin_dir_url(
                dirname(dirname(__DIR__)) . "/wp-chinese-converter.php",
            ) . "assets/admin/wpcc-admin.js",
            [],
            wpcc_VERSION,
            true,
        );
        ?>
        <div class="wrap wpcc-settings">
            <h1>
                <?php esc_html_e("文派译词网络设置", "wp-chinese-converter"); ?>
                <span style="font-size: 13px; padding-left: 10px; color: #666;">
					<?php printf(
						/* translators: %s: plugin version. */
                        esc_html__("版本: %s", "wp-chinese-converter"),
                        esc_html(wpcc_VERSION),
                    ); ?>
                </span>
                <a href="https://wpcy.com/document" target="_blank" rel="noopener noreferrer" class="button button-secondary" style="margin-left: 10px;">
                    <?php esc_html_e("文档", "wp-chinese-converter"); ?>
                </a>
                <a href="https://wpcc.net/support/" target="_blank" rel="noopener noreferrer" class="button button-secondary">
                    <?php esc_html_e("支持", "wp-chinese-converter"); ?>
                </a>
            </h1>

            <div id="wpcc-status" class="notice" style="display:none; margin-top: 10px; padding: 8px 12px;"></div>

            <div class="wpcc-card">
                <div class="wpcc-tabs-wrapper">
                    <div class="wpcc-sync-tabs">
                        <button type="button" class="wpcc-tab <?php echo $active_tab ===
                        "network"
                            ? "active"
                            : ""; ?>" data-tab="network">
                            网络管理
                        </button>
                        <button type="button" class="wpcc-tab <?php echo $active_tab ===
                        "basic"
                            ? "active"
                            : ""; ?>" data-tab="basic">
                            基础设置
                        </button>
                        <button type="button" class="wpcc-tab <?php echo $active_tab ===
                        "import_export"
                            ? "active"
                            : ""; ?>" data-tab="import_export">
                            导入导出
                        </button>
                        <button type="button" class="wpcc-tab <?php echo $active_tab ===
                        "tools"
                            ? "active"
                            : ""; ?>" data-tab="tools">
                            工具维护
                        </button>
                    </div>
                </div>

                <?php
                self::render_tab_network($active_tab);
                self::render_tab_basic($active_tab);
                self::render_tab_import_export($active_tab);
                self::render_tab_tools($active_tab);
                self::render_page_assets();
                ?>
<?php
    }
}
