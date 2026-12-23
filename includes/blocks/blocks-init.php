<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WPCC_Blocks {

    private const BLOCK_NAMES = array(
        'wpcc/language-switcher',
        'wpcc/conversion-status',
        'wpcc/no-conversion',
    );
    
    public function __construct() {
        add_action( 'init', array( $this, 'register_blocks' ) );
        add_action( 'init', array( $this, 'register_block_styles' ) );
        add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ), 20 );
        add_filter( 'render_block', array( $this, 'maybe_enqueue_on_render_block' ), 10, 2 );
    }

    public function register_block_styles() {
        // 在 init 阶段注册样式句柄，供 block.json 中的 editorStyle 和 style 字段使用
        wp_register_style(
            'wpcc-blocks-editor',
            plugins_url( 'assets/css/block-editor.css', dirname( dirname( __FILE__ ) ) ),
            array(),
            wpcc_VERSION
        );

        wp_register_style(
            'wpcc-blocks-frontend',
            plugins_url( 'assets/css/blocks-frontend.css', dirname( dirname( __FILE__ ) ) ),
            array(),
            wpcc_VERSION
        );
    }

    public function register_blocks() {
        $blocks = array(
            'language-switcher',
            'conversion-status',
            'no-conversion'
        );

        foreach ( $blocks as $block ) {
            $this->register_single_block( $block );
        }
    }

    private function register_single_block( $block_name ) {
        $block_path = plugin_dir_path( __FILE__ ) . 'build/' . $block_name;

        // 更符合规范的做法：检测 block.json 是否存在
        if ( file_exists( $block_path . '/block.json' ) ) {
            register_block_type( $block_path );
        }
    }
    
    public function enqueue_block_editor_assets() {
        // 确保wpcc-variant脚本已加载
        if ( ! wp_script_is( 'wpcc-variant', 'registered' ) ) {
            wp_register_script( 'wpcc-variant', plugins_url( 'assets/dist/wpcc-variant.umd.js', dirname( dirname( __FILE__ ) ) ), array(), wpcc_VERSION, false );
        }

        // 样式已在 init 阶段注册，这里只需要加载即可
        wp_enqueue_style( 'wpcc-blocks-editor' );

        // 兼容层：为编辑器注册旧占位文本的 deprecated 版本，避免校验失败
        wp_enqueue_script(
            'wpcc-block-compat',
            plugins_url( 'assets/js/wpcc-block-compat.js', dirname( dirname( __FILE__ ) ) ),
            array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-hooks' ),
wpcc_VERSION,
            true
        );

        global $wpcc_options;
        $enabled_languages = $wpcc_options['wpcc_used_langs'] ?? array();

        wp_localize_script(
            'wpcc-block-compat',
            'wpccBlockSettings',
            array(
                'enabledLanguages' => $enabled_languages,
                'languageLabels' => array(
                    'zh-cn' => $wpcc_options['cntip'] ?? '简体',
                    'zh-tw' => $wpcc_options['twtip'] ?? '繁体',
                    'zh-hk' => $wpcc_options['hktip'] ?? '港澳',
                    'zh-hans' => $wpcc_options['hanstip'] ?? '简体',
                    'zh-hant' => $wpcc_options['hanttip'] ?? '繁体',
                    'zh-sg' => $wpcc_options['sgtip'] ?? '马新',
                    'zh-jp' => $wpcc_options['jptip'] ?? '日式'
                ),
                'noConversionLabel' => $wpcc_options['nctip'] ?? '不转换',
                'strings' => array(
                    'noConversionLabel' => $wpcc_options['nctip'] ?? __('不转换', 'wp-chinese-converter'),
                    'currentLanguagePrefix' => __('当前语言：', 'wp-chinese-converter'),
                    'languageSelectLabel' => __('选择语言', 'wp-chinese-converter')
                )
            )
        );
    }
    
    public function enqueue_frontend_assets() {
        $this->register_frontend_scripts();

        if ( ! $this->should_enqueue_frontend_assets() ) {
            if ( function_exists( 'wp_dequeue_style' ) ) {
                wp_dequeue_style( 'wpcc-blocks-frontend' );
            }
            return;
        }

        $this->enqueue_active_frontend_assets( $this->has_specific_block( 'wpcc/conversion-status' ) );
    }

    /**
     * 动态区块渲染兜底（如 FSE 模板部件或延迟 do_blocks 调用）：按需挂载样式与页脚脚本。
     *
     * @param string               $block_content 区块输出 HTML。
     * @param array<string, mixed> $block         解析后的区块结构。
     * @return string
     */
    public function maybe_enqueue_on_render_block( $block_content, $block ) {
        if ( function_exists( 'is_admin' ) && is_admin() ) {
            return $block_content;
        }
        $block_name = is_array( $block ) && isset( $block['blockName'] ) ? (string) $block['blockName'] : '';
        if ( in_array( $block_name, self::BLOCK_NAMES, true ) ) {
            $this->register_frontend_scripts();
            $this->enqueue_active_frontend_assets( 'wpcc/conversion-status' === $block_name );
        }
        return $block_content;
    }

    /**
     * 判断当前前台请求是否包含 WPCC 区块、经典小工具或切换器短代码。
     */
    public function should_enqueue_frontend_assets(): bool {
        $needs = $this->has_any_wpcc_block() || $this->has_widget_or_shortcode_trigger();
        if ( function_exists( 'apply_filters' ) ) {
            return (bool) apply_filters( 'wpcc_should_enqueue_frontend_assets', $needs );
        }
        return $needs;
    }

    private function has_any_wpcc_block(): bool {
        foreach ( self::BLOCK_NAMES as $block_name ) {
            if ( $this->has_specific_block( $block_name ) ) {
                return true;
            }
        }
        return false;
    }

    private function has_specific_block( string $block_name ): bool {
        if ( ! function_exists( 'has_block' ) ) {
            return false;
        }
        if ( has_block( $block_name ) ) {
            return true;
        }
        if ( function_exists( 'get_queried_object' ) ) {
            $queried = get_queried_object();
            if ( is_object( $queried ) && isset( $queried->post_content ) && has_block( $block_name, $queried ) ) {
                return true;
            }
        }
        if ( function_exists( 'get_option' ) ) {
            $widget_blocks = get_option( 'widget_block', array() );
            if ( is_array( $widget_blocks ) ) {
                foreach ( $widget_blocks as $entry ) {
                    if ( is_array( $entry ) && ! empty( $entry['content'] ) && is_string( $entry['content'] ) && has_block( $block_name, $entry['content'] ) ) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    private function has_widget_or_shortcode_trigger(): bool {
        if ( function_exists( 'is_active_widget' ) && false !== is_active_widget( false, false, 'widget_wpcc', true ) ) {
            return true;
        }
        if ( function_exists( 'has_shortcode' ) ) {
            global $post;
            if ( is_object( $post ) && ! empty( $post->post_content ) && is_string( $post->post_content ) && has_shortcode( $post->post_content, 'wp-chinese-converter' ) ) {
                return true;
            }
            if ( function_exists( 'get_queried_object' ) ) {
                $queried = get_queried_object();
                if ( is_object( $queried ) && ! empty( $queried->post_content ) && is_string( $queried->post_content ) && has_shortcode( $queried->post_content, 'wp-chinese-converter' ) ) {
                    return true;
                }
            }
            if ( function_exists( 'get_option' ) ) {
                $widget_blocks = get_option( 'widget_block', array() );
                if ( is_array( $widget_blocks ) ) {
                    foreach ( $widget_blocks as $entry ) {
                        if ( is_array( $entry ) && ! empty( $entry['content'] ) && is_string( $entry['content'] ) && has_shortcode( $entry['content'], 'wp-chinese-converter' ) ) {
                            return true;
                        }
                    }
                }
            }
        }
        return false;
    }

    private function register_frontend_scripts(): void {
        if ( ! wp_script_is( 'wpcc-variant', 'registered' ) ) {
            wp_register_script(
                'wpcc-variant',
                plugins_url( 'assets/dist/wpcc-variant.umd.js', dirname( dirname( __FILE__ ) ) ),
                array(),
                wpcc_VERSION,
                true
            );
        }

        if ( ! wp_script_is( 'wpcc-blocks-frontend', 'registered' ) ) {
            $blocks_front_js  = plugin_dir_path( dirname( __FILE__ ) ) . 'assets/js/blocks-frontend.js';
            $blocks_front_ver = file_exists( $blocks_front_js ) ? filemtime( $blocks_front_js ) : wpcc_VERSION;
            wp_register_script(
                'wpcc-blocks-frontend',
                plugins_url( 'assets/js/blocks-frontend.js', dirname( dirname( __FILE__ ) ) ),
                array( 'wpcc-variant' ),
                $blocks_front_ver,
                true
            );

            global $wpcc_options;
            $enabled_languages = $wpcc_options['wpcc_used_langs'] ?? array();

            wp_localize_script(
                'wpcc-blocks-frontend',
                'wpccFrontendSettings',
                array(
                    'enabledLanguages'  => $enabled_languages,
                    'languageLabels'    => array(
                        'zh-cn'   => $wpcc_options['cntip'] ?? '简体',
                        'zh-tw'   => $wpcc_options['twtip'] ?? '繁体',
                        'zh-hk'   => $wpcc_options['hktip'] ?? '港澳',
                        'zh-hans' => $wpcc_options['hanstip'] ?? '简体',
                        'zh-hant' => $wpcc_options['hanttip'] ?? '繁体',
                        'zh-sg'   => $wpcc_options['sgtip'] ?? '马新',
                        'zh-jp'   => $wpcc_options['jptip'] ?? '日式',
                    ),
                    'noConversionLabel' => $wpcc_options['nctip'] ?? '不转换',
                    'strings'           => array(
                        'noConversionLabel'     => $wpcc_options['nctip'] ?? __( '不转换', 'wp-chinese-converter' ),
                        'currentLanguagePrefix' => __( '当前语言：', 'wp-chinese-converter' ),
                        'languageSelectLabel'   => __( '选择语言', 'wp-chinese-converter' ),
                    ),
                )
            );
        }
    }

    private function enqueue_active_frontend_assets( bool $needs_dashicons ): void {
        if ( $needs_dashicons ) {
            wp_enqueue_style( 'dashicons' );
        }
        wp_enqueue_style( 'wpcc-blocks-frontend' );
        wp_enqueue_script( 'wpcc-blocks-frontend' );
    }
}

new WPCC_Blocks();