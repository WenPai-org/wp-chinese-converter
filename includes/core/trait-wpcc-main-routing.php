<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WPCC_Main 固定链接、重写规则与链接转换过滤器方法。
 */
trait WPCC_Main_Routing_Trait {

    /**
     * 刷新重写规则（调试模式）
     */
    public function flush_rewrite_rules(): void {
        global $wp_rewrite;
        $wp_rewrite->flush_rules();
    }
    
    // 这里添加其他必要的私有方法...
    
    /**
     * 检查 WordPress 是否启用了固定链接
     */
    private function is_permalinks_enabled(): bool {
        $structure = get_option( 'permalink_structure' );
        return is_string( $structure ) && $structure !== '';
    }
    
    /**
     * 获取无转换URL
     */
    private function get_noconversion_url(): string {
        $enabled_langs = $this->config->get_enabled_languages();
        $reg = implode( '|', array_map( 'preg_quote', $enabled_langs ) );
        
        $protocol = is_ssl() ? 'https://' : 'http://';
        $host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
        $uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
        
        $tmp = trim( strtolower( remove_query_arg( 'variant', $protocol . $host . $uri ) ) );
        
        if ( preg_match( '/^(.*)\\/(' . $reg . '|zh|zh-reset)(\\/.*)?$/', $tmp, $matches ) ) {
            $tmp = user_trailingslashit( trailingslashit( $matches[1] ) . ltrim( $matches[3] ?? '', '/' ) );
            if ( $tmp === home_url() ) {
                $tmp .= '/';
            }
        }
        
        return $tmp;
    }
    
    /**
     * 设置重写规则
     */
    private function setup_rewrite_rules(): void {
        // 仅在 WP 启用了固定链接 且 插件启用了固定链接格式时设置重写规则
        if ( ! $this->is_permalinks_enabled() || ! $this->config->is_feature_enabled( 'wpcc_use_permalink' ) ) {
            return;
        }
        add_filter( 'rewrite_rules_array', [ $this, 'modify_rewrite_rules' ] );

        // 显式在规则顶端加入"根级变体"规则，确保 /zh-xx/ 能优先匹配到首页
        $enabled = $this->config->get_enabled_languages();
        if ( ! empty( $enabled ) && function_exists( 'add_rewrite_rule' ) ) {
            $reg = implode( '|', array_map( 'preg_quote', $enabled ) );
            add_rewrite_rule( '^(' . $reg . '|zh|zh-reset)/?$', 'index.php?variant=$matches[1]', 'top' );
            
            // 强制在init钩子中添加根级规则，确保优先级
            add_action( 'init', function() use ( $reg ) {
                add_rewrite_rule( '^(' . $reg . '|zh|zh-reset)/?$', 'index.php?variant=$matches[1]', 'top' );
            }, 5 ); // 优先级5，早于大部分其他规则
        }
    }

    /**
     * 如有必要，自动刷新一次重写规则，避免未刷新导致的 404
     */
    private function maybe_autoflush_rewrite_rules(): void {
        // 仅在启用了固定链接模式且 WP 启用了固定链接时尝试
        if ( ! $this->config->is_feature_enabled( 'wpcc_use_permalink' ) || ! $this->is_permalinks_enabled() ) {
            return;
        }
        
        // 延迟执行，确保所有规则都已加载
        add_action( 'wp_loaded', [ $this, 'check_and_flush_rules' ], 10 );
    }
    
    /**
     * 检查并刷新规则
     */
    public function check_and_flush_rules(): void {
        // 6 小时内最多尝试一次
        $last = (int) get_option( 'wpcc_rewrite_autoflush_ts', 0 );
        if ( $last && ( time() - $last ) < 6 * 3600 ) {
            return;
        }
        
        // 检查当前规则中是否已经包含根级的语言捕获规则
        $rules = get_option( 'rewrite_rules' );
        if ( ! is_array( $rules ) ) {
            $rules = [];
        }
        
        $enabled_langs = $this->config->get_enabled_languages();
        if ( empty( $enabled_langs ) ) {
            return;
        }
        
        $reg = implode( '|', $enabled_langs );
        $expected = '^(' . $reg . '|zh|zh-reset)/?$';
        $has_expected = false;
        
        foreach ( $rules as $regex => $query ) {
            if ( $regex === $expected && strpos( $query, 'variant=' ) !== false ) {
                $has_expected = true;
                break;
            }
        }
        
        if ( ! $has_expected && function_exists( 'flush_rewrite_rules' ) ) {
            // 刷新一次规则
            flush_rewrite_rules( false );
            update_option( 'wpcc_rewrite_autoflush_ts', time() );
            
            // 记录日志
            if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
                error_log( 'WPCC: Auto-flushed rewrite rules for language variants' );
            }
        }
    }
    
    /**
     * 修改重写规则
     */
    public function modify_rewrite_rules( array $rules ): array {
        $enabled_langs = $this->config->get_enabled_languages();
        $reg = implode( '|', $enabled_langs );
        $rules2 = [];
        
        $use_permalink = $this->config->get_option( 'wpcc_use_permalink', 0 );
        
        // 首先添加根级语言规则，确保最高优先级
        $root_rule_key = '^(' . $reg . '|zh|zh-reset)/?$';
        $rules2[ $root_rule_key ] = 'index.php?variant=$matches[1]';
        
        if ( $use_permalink == 1 ) {
            foreach ( $rules as $key => $value ) {
                if ( strpos( $key, 'trackback' ) !== false || strpos( $key, 'print' ) !== false || strpos( $value, 'lang=' ) !== false ) {
                    continue;
                }
                if ( substr( $key, -3 ) == '/?$' ) {
                    if ( ! preg_match_all( '/\\$matches\\[(\\d+)\\]/', $value, $matches, PREG_PATTERN_ORDER ) ) {
                        continue;
                    }
                    $number = count( $matches[0] ) + 1;
                    $rules2[ substr( $key, 0, -3 ) . '/(' . $reg . '|zh|zh-reset)/?$' ] = $value . '&variant=$matches[' . $number . ']';
                }
            }
        } else {
            foreach ( $rules as $key => $value ) {
                if ( strpos( $key, 'trackback' ) !== false || strpos( $key, 'print' ) !== false || strpos( $value, 'lang=' ) !== false ) {
                    continue;
                }
                if ( substr( $key, -3 ) == '/?$' ) {
                    $rules2[ '(' . $reg . '|zh|zh-reset)/' . $key ] = preg_replace_callback( '/\\$matches\\[(\\d+)\\]/', [ $this, 'permalink_preg_callback' ], $value ) . '&variant=$matches[1]';
                }
            }
        }
        
        return array_merge( $rules2, $rules );
    }
    
    /**
     * URL重写回调函数
     */
    private function permalink_preg_callback( array $matches ): string {
        return '$matches[' . ( intval( $matches[1] ) + 1 ) . ']';
    }
    

    /**
     * 转换链接
     */
    private function convert_link( string $link, string $variant ): string {
        static $wp_home;
        if ( empty( $wp_home ) ) {
            $wp_home = home_url();
        }

        if ( empty( $variant ) ) {
            return $link;
        }

        // 仅当路径段或查询参数中已包含有效变体时，认为“已包含”
        $enabled = $this->config->get_enabled_languages();
        $enabled = is_array( $enabled ) ? $enabled : [];
        $variant_regex = '#/(?:' . implode( '|', array_map( 'preg_quote', $enabled ) ) . '|zh|zh-reset)(/|$)#i';

        $qpos = strpos( $link, '?' );
        $path = $qpos !== false ? substr( $link, 0, $qpos ) : $link;
        $qs   = $qpos !== false ? substr( $link, $qpos ) : '';
        $path_only = wp_parse_url( $path, PHP_URL_PATH );
        if ( $path_only === null ) { $path_only = $path; }

        // 如路径中已有变体，仅清理冗余的 variant 查询参数然后返回
        if ( preg_match( $variant_regex, (string) $path_only ) ) {
            if ( $qpos !== false ) {
                $qs = preg_replace( '/([?&])variant=[^&]*(&|$)/', '$1', $qs );
                $qs = rtrim( $qs, '?&' );
                if ( $qs && $qs[0] !== '?' ) { $qs = '?' . ltrim( $qs, '?' ); }
            }
            return $path . $qs;
        }

        $style = (int) $this->config->get_option( 'wpcc_use_permalink', 0 );

        // 查询字符串模式或未启用固定链接（WP未启用固定链接时也回退到查询参数）
        if ( $style === 0 || ! $this->config->is_feature_enabled( 'wpcc_use_permalink' ) || ! $this->is_permalinks_enabled() ) {
            return add_query_arg( 'variant', $variant, $link );
        }

        if ( $style === 1 ) {
            // 后缀模式: .../permalink/.../zh-xx/
            return user_trailingslashit( trailingslashit( $path ) . $variant ) . $qs;
        }

        // 前缀模式 (style 2): .../zh-xx/permalink/...
        return str_replace( $wp_home, "$wp_home/$variant", $path ) . $qs;
    }
    

    /**
     * 添加链接转换过滤器
     */
    private function add_link_conversion_filters(): void {
        add_filter( 'post_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'month_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'day_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'year_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'page_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'tag_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'author_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'category_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'feed_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'attachment_link', [ $this, 'filter_link_conversion' ] );
        add_filter( 'search_feed_link', [ $this, 'filter_link_conversion' ] );

        // 添加链接修复过滤器（重要！）
        if ( function_exists( 'wpcc_fix_link_conversion' ) ) {
            add_filter( 'category_feed_link', 'wpcc_fix_link_conversion' );
            add_filter( 'tag_feed_link', 'wpcc_fix_link_conversion' );
            add_filter( 'author_feed_link', 'wpcc_fix_link_conversion' );
            add_filter( 'post_comments_feed_link', 'wpcc_fix_link_conversion' );
            add_filter( 'get_comments_pagenum_link', 'wpcc_fix_link_conversion' );
            add_filter( 'get_comment_link', 'wpcc_fix_link_conversion' );
        }

        // 添加取消转换过滤器
        if ( function_exists( 'wpcc_cancel_link_conversion' ) ) {
            add_filter( 'attachment_link', 'wpcc_cancel_link_conversion' );
            add_filter( 'trackback_url', 'wpcc_cancel_link_conversion' );
        }

        // 添加分页链接修复
        if ( function_exists( 'wpcc_pagenum_link_fix' ) ) {
            add_filter( 'get_pagenum_link', 'wpcc_pagenum_link_fix' );
        }
    }
    
    /**
     * 过滤链接转换
     */
    public function filter_link_conversion( string $link ): string {
        // 使用全局函数以保持一致性
        if ( function_exists( 'wpcc_link_conversion' ) ) {
            return wpcc_link_conversion( $link, $this->config->get_target_lang() );
        }
        return $this->convert_link( $link, $this->config->get_target_lang() );
    }


    /**
     * 过滤 home_url，使首页链接带上变体（仅前台且存在目标语言时）
     */
    public function filter_home_url( string $url, string $path, ?string $orig_scheme, ?int $blog_id ): string {
        if ( is_admin() ) { return $url; }
        $target = $this->config->get_target_lang();
        if ( ! $target ) { return $url; }
        return $this->convert_link( $url, $target );
    }

    /**
     * 调整自定义 Logo 的链接 href（仅前台且存在目标语言时）
     */
    public function filter_custom_logo( string $html ): string {
        if ( is_admin() ) { return $html; }
        $target = $this->config->get_target_lang();
        if ( ! $target ) { return $html; }
        $home = home_url();
        $that = $this;
        $out = preg_replace_callback('/href=(\"|\')(.*?)(\1)/i', function($m) use ($home, $target, $that) {
            $href = $m[2];
            if ( strpos( $href, $home ) === 0 ) {
                $new = $that->convert_link( $href, $target );
                return 'href=' . $m[1] . esc_url( $new ) . $m[1];
            }
            return $m[0];
        }, $html );
        return $out ?: $html;
    }

    /**
     * 调整经典菜单（wp_nav_menu）输出中的 href（仅前台且存在目标语言时）
     */
    public function filter_wp_nav_menu( string $nav_menu, $args ): string {
        if ( is_admin() ) { return $nav_menu; }
        $target = $this->config->get_target_lang();
        if ( ! $target ) { return $nav_menu; }
        $home = home_url();
        $that = $this;
        $out = preg_replace_callback('/href=(\"|\')(.*?)(\1)/i', function($m) use ($home, $target, $that) {
            $href = html_entity_decode( $m[2] );
            // 仅转换本站链接
            if ( strpos( $href, $home ) === 0 ) {
                $new = $that->convert_link( $href, $target );
                return 'href=' . $m[1] . esc_url( $new ) . $m[1];
            }
            return $m[0];
        }, $nav_menu );
        return $out ?: $nav_menu;
    }

}
