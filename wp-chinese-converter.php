<?php
/*
 * Plugin Name: 文派译词
 * Description: 文派译词（WPCC）：为 WordPress 提供简体中文与港澳台、新马等地区繁体中文词汇双向转换与多地区 SEO 路由。
 * Author: 文派开源
 * Author URI: https://wpcy.com
 * Text Domain: wp-chinese-converter
 * Domain Path: /languages
 * Version: 1.5.2
 * Requires at least: 6.3
 * Tested up to: 7.2
 * Requires PHP: 8.1
 * License: GPLv3 or later
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 * Plugin URI: https://wpcy.com/chinese-converter
 * Update URI: https://updates.wenpai.net
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WP Chinese Converter
 *
 * 为Wordpress增加中文繁简转换功能. 转换过程在服务器端完成. 使用的繁简字符映射表来源于Mediawiki.
 * 本插件比较耗费资源. 因为对页面内容繁简转换时载入了一个几百KB的转换表(ZhConversion.php), 编译后占用内存超过1.5MB
 * 如果可能, 建议安装xcache/ eAccelerator之类PHP缓存扩展. 可以有效提高速度并降低CPU使用,在生产环境下测试效果非常显着.
 *
 * @package WPChineseConverter
 * @version see wpcc_VERSION constant below
 *
 */

// 基础常量定义
define("wpcc_DEBUG", false);
define("wpcc_VERSION", "1.5.2");
if (!defined("WPCC_VERSION")) {
    define("WPCC_VERSION", "1.5.2");
}

// 插件URL常量（兼容 Bedrock 等非标准插件目录及离线单测环境）
if ( ! defined( 'wpcc_DIR_URL' ) ) {
    if ( function_exists( 'plugin_dir_url' ) ) {
        define( 'wpcc_DIR_URL', plugin_dir_url( __FILE__ ) );
    } elseif ( function_exists( 'plugins_url' ) ) {
        define( 'wpcc_DIR_URL', rtrim( plugins_url( '', __FILE__ ), '/' ) . '/' );
    } else {
        define( 'wpcc_DIR_URL', '/' . basename( dirname( __DIR__ ) ) . '/' . basename( __DIR__ ) . '/' );
    }
}

// 全局变量初始化
$wpcc_debug_data = [];

// 初始化全局变量
$wpcc_admin = false;
$wpcc_noconversion_url = false;
$wpcc_redirect_to = false;
$wpcc_direct_conversion_flag = false;
$wpcc_langs_urls = [];
$wpcc_target_lang = false;

if ( ! function_exists( 'wpcc_is_available' ) ) {
    /**
     * 公共只读互操作探针：判断译词（WP Chinese Converter）是否已加载并可用。
     */
    function wpcc_is_available(): bool {
        return defined( 'wpcc_VERSION' ) && class_exists( 'WPCC_Main' );
    }
}

// The release dependency set and plugin metadata require PHP 8.1 or later.
$wpcc_autoload = __DIR__ . '/vendor/autoload.php';
if ( ! is_readable( $wpcc_autoload ) ) {
    $wpcc_missing_vendor_notice = static function (): void {
        if ( function_exists( 'current_user_can' ) && ! current_user_can( 'activate_plugins' ) ) {
            return;
        }
        $message = 'WP Chinese Converter（中文繁简转换）缺少 Composer 依赖文件（vendor/autoload.php），插件已暂停加载。请重新安装完整发行包，或在插件目录执行 composer install。';
        $escaped = function_exists( 'esc_html' )
            ? esc_html( $message )
            : htmlspecialchars( $message, ENT_QUOTES, 'UTF-8' );
        echo '<div class="notice notice-error"><p>' . $escaped . '</p></div>';
    };

    if ( function_exists( 'add_action' ) ) {
        add_action( 'admin_notices', $wpcc_missing_vendor_notice );
        if ( function_exists( 'is_multisite' ) && is_multisite() ) {
            add_action( 'network_admin_notices', $wpcc_missing_vendor_notice );
        }
    }

    return;
}
require_once $wpcc_autoload;

// 载入文派后台界面套件（顶级文件注册候选，由 plugins_loaded 选出全站最高版本）
$wpcc_admin_ui_loader = __DIR__ . '/lib/wenpai-admin-ui/php/load.php';
if ( is_readable( $wpcc_admin_ui_loader ) ) {
	require_once $wpcc_admin_ui_loader;
}
$wpcc_core_loader = __DIR__ . '/lib/wenpai-admin-ui/core/load.php';
if ( is_readable( $wpcc_core_loader ) ) {
	require_once $wpcc_core_loader;
}

// 载入核心依赖
require_once dirname(__FILE__) .
    "/includes/core/class-wpcc-exception-handler.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-utils.php";
require_once dirname(__FILE__) .
    "/includes/core/class-wpcc-language-config.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-converter-factory.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-module-manager.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-conversion-cache.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-post-conversion-backup.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-config.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-presets.php";
require_once dirname(__FILE__) . "/includes/core/class-wpcc-main.php";
require_once dirname(__FILE__) . "/includes/blocks/blocks-init.php";
require_once dirname(__FILE__) . "/includes/class-wpcc-updater.php";
require_once dirname(__FILE__) . "/includes/class-wpcc-multisite-store.php";
require_once dirname(__FILE__) . "/includes/admin/class-wpcc-multisite-ui.php";
require_once dirname(__FILE__) . "/includes/admin/class-wpcc-telemetry.php";
require_once dirname(__FILE__) . "/includes/admin/class-wpcc-suite-integration.php";
require_once dirname(__FILE__) . "/includes/class-wpcc-abilities.php";
require_once dirname(__FILE__) . "/includes/Demo/DemoCatalog.php";
require_once dirname(__FILE__) . "/includes/Demo/DemoFixtures.php";
require_once dirname(__FILE__) . "/includes/Demo/DemoCliCommand.php";

WPCC_Suite_Integration::init( __FILE__ );
WPCC_Abilities::register_hooks();

add_action(
    'plugins_loaded',
    static function (): void {
        if ( function_exists( 'plugin_basename' ) ) {
            new WPCC_Updater( plugin_basename( __FILE__ ), wpcc_VERSION );
        }
    }
);

// 加载JS和CSS资源
function wpcc_add_global_js()
{
    global $wpcc_options;

    wp_register_script(
        "wpcc-variant",
        plugins_url("/assets/dist/wpcc-variant.umd.js", __FILE__),
        [],
        wpcc_VERSION,
        false,
    );
    wp_register_script(
        "wpcc-block-script-ok",
        plugins_url("/assets/js/wpcc-block-script-ok.js", __FILE__),
        ["wp-blocks", "wp-element", "wpcc-variant"],
        wpcc_VERSION,
        false,
    );

    wp_enqueue_script(["wpcc-variant", "wpcc-block-script-ok"]);
    $use_permalink_type = 0;
    if (is_array($wpcc_options) && isset($wpcc_options["wpcc_use_permalink"])) {
        $use_permalink_type = (int) $wpcc_options["wpcc_use_permalink"];
    }
    wp_localize_script("wpcc-block-script-ok", "wpc_switcher_use_permalink", [
        "type" => $use_permalink_type,
    ]);
}

// 初始化现代化架构
$wpcc_main = WPCC_Main::get_instance();
$wpcc_config = $wpcc_main->get_config();

// 保持向后兼容性
$wpcc_options = $wpcc_config->get_all_options();


/**
 * Persist the complete defaults in every activation context, including WP-CLI.
 */
function wpcc_activate() {
    $activation_config = WPCC_Config::get_instance();
    update_option( 'wpcc_options', $activation_config->get_all_options() );
}
register_activation_hook( __FILE__, 'wpcc_activate' );

function wpcc_deactivate(): void {
    if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
        wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wp_chinese_converter' );
    }
}
if ( function_exists( 'register_deactivation_hook' ) ) {
    register_deactivation_hook( __FILE__, 'wpcc_deactivate' );
}

if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
    \WP_CLI::add_command( 'wp-chinese-converter demo', \WPCC\Demo\DemoCliCommand::class );
    \WP_CLI::add_command( 'wpcc demo', \WPCC\Demo\DemoCliCommand::class );
}

// 加载站点地图模块
$modules_dir = __DIR__ . "/includes/modules/";
if (file_exists($modules_dir . "wpcc-sitemap.php")) {
    require_once $modules_dir . "wpcc-sitemap.php";
}

// 加载网络设置模块
if (
    is_multisite() &&
    file_exists(__DIR__ . "/includes/network/wpcc-network-settings.php")
) {
    require_once __DIR__ . "/includes/network/wpcc-network-settings.php";
    add_action("init", ["WPCC_Network_Settings", "init"]);
}


// 容错处理 - 只有配置正确时才加载功能
if (
    $wpcc_options != false &&
    is_array($wpcc_options) &&
    is_array($wpcc_options["wpcc_used_langs"])
) {
    // 加载遗留的核心功能模块（为了向后兼容）
    require_once dirname(__FILE__) . "/includes/wpcc-core.php";

    // 确保核心初始化与查询变量已注册（保证变体参数与重写规则生效）
    if (!has_action("init", "wpcc_init")) {
        add_action("init", "wpcc_init");
    }
    if ( ! class_exists( 'WPCC_Main' ) ) {
        add_filter("query_vars", "wpcc_insert_query_vars");
    }

    // Register stored-content conversion for admin, REST, XML-RPC, and WP-CLI saves.
    add_action( 'init', 'wpcc_init_post_conversion' );

    // 加载管理后台模块（仅在后台时加载）
    if (is_admin()) {
        require_once dirname(__FILE__) . "/includes/wpcc-admin.php";
    }
}

/**
 * 检查模块是否存在
 */
function wpcc_mobile_exist($name)
{
    $modules_dir = __DIR__ . "/includes/modules/";
    return file_exists($modules_dir . "wpcc-$name.php");
}

/**
 * 封装获取配置的函数
 */
function get_wpcc_option($option_name, $default = false)
{
    // 使用现代化的配置管理器
    global $wpcc_main;
    if ($wpcc_main && method_exists($wpcc_main, "get_config")) {
        $config = $wpcc_main->get_config();
        if ($option_name === "wpcc_options") {
            return $config->get_all_options();
        }
        return $config->get_option($option_name, $default);
    }

    // 向后兼容
    return get_option($option_name, $default);
}

/**
 * 封装更新配置的函数
 */
function update_wpcc_option($option_name, $option_value)
{
    // 始终将站点级设置保存到当前站点的 options；
    // 网络级设置在网络设置模块中使用 update_site_option 专门处理。
    return update_option($option_name, $option_value);
}
