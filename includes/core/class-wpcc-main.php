<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once __DIR__ . '/trait-wpcc-main-request.php';
require_once __DIR__ . '/trait-wpcc-main-routing.php';
require_once __DIR__ . '/trait-wpcc-main-rendering.php';

/**
 * WPCC插件主类
 * 
 * 使用单例模式管理插件的核心功能，减少全局变量依赖
 */
class WPCC_Main {
    
    use WPCC_Main_Request_Trait;
    use WPCC_Main_Routing_Trait;
    use WPCC_Main_Rendering_Trait;

    private static ?self $instance = null;
    private WPCC_Config $config;
    private WPCC_Converter_Factory $converter_factory;
    private WPCC_Module_Manager $module_manager;
    private WPCC_Conversion_Cache $cache;
    
    private function __construct() {
        $this->config = WPCC_Config::get_instance();
        $this->converter_factory = new WPCC_Converter_Factory();
        $this->module_manager = WPCC_Module_Manager::get_instance();
        $this->cache = new WPCC_Conversion_Cache();
        
        $this->init_hooks();
    }
    
    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 初始化WordPress钩子
     */
    private function init_hooks(): void {
        add_action( 'init', [ $this, 'init' ], 1 );
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
        // 在 WordPress 基于重写规则生成 query_vars 之后，优先级0先行修正 pagename=zh-xx 的场景
        add_filter( 'request', [ $this, 'filter_request_vars' ], 0 );
        add_action( 'parse_request', [ $this, 'parse_request' ] );
        add_action( 'template_redirect', [ $this, 'template_redirect' ], -100 );
        
        // 进一步兜底：在主查询生成前修正“纯语言前缀”为首页查询
        add_action( 'pre_get_posts', [ $this, 'pre_get_posts_fix' ], 0 );
        
        // 调试模式钩子
        if ( WP_DEBUG || ( defined( 'wpcc_DEBUG' ) && wpcc_DEBUG ) ) {
            add_action( 'init', [ $this, 'flush_rewrite_rules' ] );
            add_action( 'wp_footer', [ $this, 'debug_output' ] );
        }
    }
    
    /**
     * 插件初始化
     */
    public function init(): void {
        // 验证配置
        $config_errors = $this->config->validate_config();
        if ( ! empty( $config_errors ) ) {
            $this->handle_config_errors( $config_errors );
            return;
        }
    
        // 标记 AJAX/REST/wc-ajax 请求为"直接输出"，跳过页面级转换
        $is_ajax = function_exists('wp_doing_ajax') ? wp_doing_ajax() : ( defined('DOING_AJAX') && DOING_AJAX );
        $is_rest = defined('REST_REQUEST') && REST_REQUEST;
        $is_wc_ajax = isset( $_REQUEST['wc-ajax'] ) && is_string( $_REQUEST['wc-ajax'] ) && '' !== sanitize_key( wp_unslash( $_REQUEST['wc-ajax'] ) );
        $this->config->set_direct_conversion_flag( (bool) ( $is_ajax || $is_rest || $is_wc_ajax ) );
        
        // 初始化模块
        $this->init_modules();
        
        // 设置重写规则
        if ( $this->config->is_feature_enabled( 'wpcc_use_permalink' ) ) {
            $this->setup_rewrite_rules();
            // 自愈：在启用固定链接模式但尚未生成 WPCC 语言规则时，尝试一次性刷新重写规则，避免 /zh-xx/ 访问 404
            $this->maybe_autoflush_rewrite_rules();
        }
        
        // 处理评论提交
        $this->handle_comment_submission();
        
        // 修复首页显示问题
        if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
            add_action( 'parse_query', [ $this, 'fix_homepage_query' ] );
        }
        
        // 注册区块渲染过滤器
        add_filter( 'render_block', [ $this, 'render_no_conversion_block' ], 5, 2 );
    }
    
    /**
     * 处理配置错误
     */
    private function handle_config_errors( array $errors ): void {
        if ( is_admin() ) {
            foreach ( $errors as $error ) {
                add_action( 'admin_notices', function() use ( $error ) {
                    printf(
                        '<div class="notice notice-error"><p>WP Chinese Converter: %s</p></div>',
                        esc_html( $error )
                    );
                });
            }
        }
        
        // 记录错误日志
        error_log( 'WPCC Config Errors: ' . implode( ', ', $errors ) );
    }
    
    /**
     * 初始化模块
     */
    private function init_modules(): void {
        $modules_dir = dirname( dirname( __FILE__ ) ) . '/modules/';
        
        // 注册核心模块
        $this->module_manager->register_module( 'WPCC_Cache_Addon', $modules_dir . 'wpcc-cache-addon.php' );
        // $this->module_manager->register_module( 'WPCC_Network', $modules_dir . 'wpcc-network.php' ); // 已被新的网络设置模块替代
        $this->module_manager->register_module( 'WPCC_Rest_Api', $modules_dir . 'wpcc-rest-api.php' );
        $this->module_manager->register_module( 'WPCC_Modern_Cache', $modules_dir . 'wpcc-modern-cache.php' );
        $this->module_manager->register_module( 'WPCC_SEO_Enhancement', $modules_dir . 'wpcc-seo-enhancement.php' );
        
        // 自动发现并加载模块
        $this->module_manager->auto_discover_modules();
    }
    
    /**
     * 按需注册前台变体切换运行时（置于页脚，仅在区块/小工具/短代码实际使用时入队，消除无区块页 <head> 阻塞）。
     */
    public function enqueue_scripts(): void {
        if ( ! wp_script_is( 'wpcc-variant', 'registered' ) ) {
            wp_register_script(
                'wpcc-variant',
                plugins_url( '/assets/dist/wpcc-variant.umd.js', dirname( dirname( __FILE__ ) ) ),
                [],
                wpcc_VERSION,
                true
            );
        }

        wp_register_script(
            'wpcc-block-script',
            plugins_url( '/assets/js/wpcc-block-script-ok.js', dirname( dirname( __FILE__ ) ) ),
            [ 'wpcc-variant' ],
            wpcc_VERSION,
            true
        );

        wp_localize_script( 'wpcc-block-script', 'wpcc_config', [
            'use_permalink' => $this->config->get_option( 'wpcc_use_permalink', 0 ),
            'target_lang' => $this->config->get_target_lang(),
            'enabled_languages' => $this->config->get_enabled_languages(),
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( 'wpcc_nonce' )
        ] );

        if ( $this->page_has_switcher_surface() ) {
            wp_enqueue_script( [ 'wpcc-variant', 'wpcc-block-script' ] );
        }
    }

    private function page_has_switcher_surface(): bool {
        if ( function_exists( 'is_active_widget' ) && false !== is_active_widget( false, false, 'widget_wpcc', true ) ) {
            return true;
        }
        if ( function_exists( 'has_block' ) ) {
            foreach ( [ 'wpcc/language-switcher', 'wpcc/conversion-status', 'wpcc/no-conversion' ] as $block_name ) {
                if ( has_block( $block_name ) ) {
                    return true;
                }
            }
        }
        if ( function_exists( 'has_shortcode' ) ) {
            global $post;
            if ( is_object( $post ) && ! empty( $post->post_content ) && is_string( $post->post_content ) && has_shortcode( $post->post_content, 'wp-chinese-converter' ) ) {
                return true;
            }
        }
        return false;
    }
    

    /**
     * 获取配置实例
     */
    public function get_config(): WPCC_Config {
        return $this->config;
    }
    
    /**
     * 获取转换器工厂
     */
    public function get_converter_factory(): WPCC_Converter_Factory {
        return $this->converter_factory;
    }
    
    /**
     * 获取模块管理器
     */
    public function get_module_manager(): WPCC_Module_Manager {
        return $this->module_manager;
    }
    
    /**
     * 获取缓存实例
     */
    public function get_cache(): WPCC_Conversion_Cache {
        return $this->cache;
    }
    
    /**
     * 调试输出
     */
    public function debug_output(): void {
        if ( ! ( WP_DEBUG || ( defined( 'wpcc_DEBUG' ) && wpcc_DEBUG ) ) ) {
            return;
        }
        
        $debug_data = $this->config->get_debug_data();
        if ( empty( $debug_data ) ) {
            return;
        }
        
        echo '<!-- WPCC Debug Data -->';
        echo '<script type="text/javascript">';
        echo 'console.log("WPCC Debug:", ' . wp_json_encode( $debug_data ) . ');';
        echo '</script>';
    }
    
}
