<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WPCC_Main 请求解析、语言检测与模板重定向方法。
 */
trait WPCC_Main_Request_Trait {

    /**
     * 添加查询变量
     */
    public function add_query_vars( array $vars ): array {
        $vars[] = 'variant';
        return $vars;
    }
    
    /**
     * 解析请求
     */
    public function parse_request( $wp ): void {
        if ( is_robots() ) {
            return;
        }

        // 兜底：若 rewrite 未捕获到 variant，但路径以语言前缀开头，则从路径中注入 variant
        $path = isset( $wp->request ) ? trim( (string) $wp->request, "\r\n\t " ) : '';
        if ( empty( $wp->query_vars['variant'] ) && is_string( $path ) && $path !== '' ) {
            $enabled = $this->config->get_enabled_languages();
            if ( ! empty( $enabled ) && is_array( $enabled ) ) {
                $reg = implode( '|', array_map( 'preg_quote', $enabled ) );
                if ( preg_match( '/^(' . $reg . '|zh|zh-reset)(?:\/)?$/i', $path, $m ) ) {
                    // 仅当是“纯前缀”（如 zh-tw/ 或 zh/）时兜底注入；
                    $wp->query_vars['variant'] = strtolower( $m[1] );
                }
            }
        }
        
        if ( is_404() ) {
            $this->config->set_noconversion_url( home_url( '/' ) );
            $this->config->set_target_lang( '' );
            return;
        }
        
        // 设置无转换URL
        $noconversion_url = $this->get_noconversion_url();
        $this->config->set_noconversion_url( $noconversion_url );
        // 向后兼容：同步全局变量
        $GLOBALS['wpcc_noconversion_url'] = $noconversion_url;
        
        // 获取目标语言
        $target_lang = $this->determine_target_language( $wp );
        $this->config->set_target_lang( $target_lang );
        // 向后兼容：同步全局变量
        $GLOBALS['wpcc_target_lang'] = $target_lang;
        
        // 若首页为静态页面且请求为根级变体路径，则直接映射到首页，避免 404
        if ( get_option( 'show_on_front' ) === 'page' && get_option( 'page_on_front' ) ) {
            $req_path = isset( $wp->request ) ? trim( (string) $wp->request, '/' ) : '';
            if ( $req_path !== '' ) {
                $enabled = $this->config->get_enabled_languages();
                if ( ! empty( $enabled ) ) {
                    $pattern = '/^(?:' . implode( '|', array_map( 'preg_quote', $enabled ) ) . '|zh|zh-reset)$/i';
                    if ( preg_match( $pattern, $req_path ) ) {
                        $wp->query_vars['page_id'] = (int) get_option( 'page_on_front' );
                        unset( $wp->query_vars['pagename'], $wp->query_vars['name'] );
                    }
                }
            }
        }

        // 处理搜索转换
        $this->handle_search_conversion();
        
        // 设置Cookie
        $this->handle_language_cookie( $target_lang );
    }
    
    /**
     * 确定目标语言
     */
    private function determine_target_language( $wp ): string {
        $request_lang = isset( $wp->query_vars['variant'] ) ? sanitize_text_field( $wp->query_vars['variant'] ) : '';
        $cookie_lang = isset( $_COOKIE[ 'wpcc_variant_' . COOKIEHASH ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ 'wpcc_variant_' . COOKIEHASH ] ) ) : '';
        $redirect_session = isset( $_COOKIE[ 'wpcc_is_redirect_' . COOKIEHASH ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ 'wpcc_is_redirect_' . COOKIEHASH ] ) ) : '';
        
        // 检查URL参数中的语言
        if ( $request_lang && $this->config->is_language_enabled( $request_lang ) ) {
            return $request_lang;
        }
        
        // 处理特殊的'zh'重定向（用户明确选择“原始/不转换”）
        if ( $request_lang === 'zh' && ! is_admin() ) {
            $this->handle_zh_redirect();
            return '';
        }
        
        // 如果Cookie中记录了'zh'哨兵，则优先恢复为“不转换”
        if ( $cookie_lang === 'zh' ) {
            return '';
        }
        
        // 未启用持久语言 Cookie 时，显式“不转换”通过会话 Cookie 阻止浏览器检测立即再次转换。
        if ( $redirect_session === '1' ) {
            return '';
        }

        // 浏览器语言检测
        if ( $this->config->is_feature_enabled( 'wpcc_browser_redirect' ) ) {
            $browser_lang = $this->detect_browser_language();
            if ( $browser_lang ) {
                return $browser_lang;
            }
        }
        
        // Cookie语言偏好
        if ( $this->config->is_feature_enabled( 'wpcc_use_cookie_variant' ) && $cookie_lang ) {
            if ( $this->config->is_language_enabled( $cookie_lang ) ) {
                return $cookie_lang;
            }
        }
        
        return '';
    }
    
    /**
     * 处理'zh'重定向
     */
    private function handle_zh_redirect(): void {
        $cookie_key = 'wpcc_variant_' . COOKIEHASH;
        
        if ( $this->config->is_feature_enabled( 'wpcc_use_cookie_variant' ) ) {
            setcookie( $cookie_key, 'zh', [
                'expires'  => time() + 30000000,
                'path'     => COOKIEPATH,
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ] );
        } else {
            setcookie( 'wpcc_is_redirect_' . COOKIEHASH, '1', [
                'expires'  => 0,
                'path'     => COOKIEPATH,
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ] );
        }
        
        wp_safe_redirect( $this->config->get_noconversion_url() );
        exit;
    }
    
    /**
     * 检测浏览器语言
     */
    private function detect_browser_language(): string {
        $accept_language = isset( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) : '';
        if ( empty( $accept_language ) ) {
            return '';
        }
        
        return wpcc_get_prefered_language(
            $accept_language,
            $this->config->get_enabled_languages(),
            $this->config->get_option( 'wpcc_auto_language_recong', 0 )
        ) ?: '';
    }
    
    /**
     * 处理语言Cookie
     */
    private function handle_language_cookie( string $target_lang ): void {
        if ( ! $target_lang || ! $this->config->is_feature_enabled( 'wpcc_use_cookie_variant' ) ) {
            return;
        }
        
        $cookie_key = 'wpcc_variant_' . COOKIEHASH;
        $current_cookie = isset( $_COOKIE[ $cookie_key ] ) && is_string( $_COOKIE[ $cookie_key ] )
            ? sanitize_key( wp_unslash( $_COOKIE[ $cookie_key ] ) )
            : '';
        
        if ( $current_cookie !== $target_lang ) {
            setcookie( $cookie_key, $target_lang, [
                'expires'  => time() + 30000000,
                'path'     => COOKIEPATH,
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ] );
        }
    }
    
    /**
     * 处理搜索转换
     */
    private function handle_search_conversion(): void {
        $search_option = $this->config->get_option( 'wpcc_search_conversion', 0 );
        $target_lang = $this->config->get_target_lang();
        
        if ( $search_option === 2 || ( $target_lang && $search_option === 1 ) ) {
            add_filter( 'posts_where', [ $this, 'filter_search_query' ], 100 );
            add_filter( 'posts_distinct', function() { return 'DISTINCT'; } );
        }
    }
    
    /**
     * 模板重定向处理
     */
    public function template_redirect(): void {
        // 排除 WooCommerce 关键页面（结算、购物车、我的账户等），避免转换影响功能
        if ( function_exists( 'is_checkout' ) && is_checkout() ) {
            return;
        }
        if ( function_exists( 'is_cart' ) && is_cart() ) {
            return;
        }
        if ( function_exists( 'is_account_page' ) && is_account_page() ) {
            return;
        }
        
        $this->set_language_urls();
        
        // 处理“根级语言前缀”访问：/zh-xx/ 或 /zh/
        if ( ! is_admin() ) {
            global $wp;
            $req = isset( $wp->request ) ? trim( (string) $wp->request, "/" ) : '';
            if ( $req !== '' ) {
                $enabled = $this->config->get_enabled_languages();
                $pattern = '/^(?:' . implode( '|', array_map( 'preg_quote', $enabled ) ) . '|zh|zh-reset)$/i';
                if ( preg_match( $pattern, $req ) ) {
                    // 禁用本次自动重定向（避免将根级变体再次重定向到其它 URL）
                    if ( method_exists( $this->config, 'set_redirect_to' ) ) {
                        $this->config->set_redirect_to( false );
                    }
                    $v = strtolower( $req );

                    // 仅 zh/zh-reset 使用哨兵重定向到不转换首页；其它根级变体在当前 URL 下渲染（避免缓存都命中 /）
                    if ( $v === 'zh' || $v === 'zh-reset' ) {
                        $this->handle_zh_redirect();
                        return;
                    }

                    // 在根级变体 URL 下渲染首页：由下游 pre_get_posts/filter_request_vars 修正查询为首页
                    // 注入头部脚本供前端使用
                    add_action( 'wp_head', [ $this, 'output_header' ] );
                }
            }
        }
        
        // 处理重定向
        if ( ! is_404() && $this->config->get_redirect_to() && ! is_admin() ) {
            $redirect_url = $this->config->get_langs_urls()[ $this->config->get_redirect_to() ];
            setcookie( 'wpcc_is_redirect_' . COOKIEHASH, '1', [
                'expires'  => 0,
                'path'     => COOKIEPATH,
                'domain'   => COOKIE_DOMAIN,
                'secure'   => is_ssl(),
                'httponly' => true,
                'samesite' => 'Lax',
            ] );
            wp_safe_redirect( $redirect_url, 302 );
            exit;
        }
        
        $target_lang = $this->config->get_target_lang();
        if ( ! $target_lang ) {
            // 即使是“未选择语言（不转换）”也输出头部数据，供前端开关生成漂亮链接
            add_action( 'wp_head', [ $this, 'output_header' ] );
            return;
        }
        
        // 添加评论表单语言参数
        add_action( 'comment_form', [ $this, 'add_comment_form_variant' ] );
        
        // 执行转换
        $this->do_conversion();
    }
    
    /**
     * 设置各语言版本的URL
     */
    private function set_language_urls(): void {
        $langs_urls = [];
        $noconversion_url = $this->config->get_noconversion_url();
        $style = (int) $this->config->get_option( 'wpcc_use_permalink', 0 );
        $style_effective = $this->is_permalinks_enabled() ? $style : 0;
        
        // 语言映射
        foreach ( $this->config->get_enabled_languages() as $lang ) {
            if ( $style_effective !== 0 && $noconversion_url === home_url( '/' ) ) {
                $langs_urls[$lang] = $noconversion_url . $lang . '/';
            } else {
                $langs_urls[$lang] = $this->convert_link( $noconversion_url, $lang );
            }
        }
        
        // 增加 zh 哨兵映射，便于前端/菜单快速回到“不转换”状态
        // 在前缀/后缀模式下输出漂亮链接；在查询参数模式下回退为 ?variant=zh
        $langs_urls['zh'] = $this->convert_link( $noconversion_url, 'zh' );
        
        $this->config->set_langs_urls( $langs_urls );
        // 向后兼容：同步全局变量
        $GLOBALS['wpcc_langs_urls'] = $langs_urls;
    }
    
    /**
     * 执行转换
     */
    private function do_conversion(): void {
        // 若是 AJAX/REST/wc-ajax 等非 HTML 响应，直接跳过所有转换，避免破坏 JSON/片段
        if ( $this->config->get_direct_conversion_flag() ) {
            return;
        }
        
        // 加载转换表
        $this->load_conversion_table();
        
        // 输出头部信息
        add_action( 'wp_head', [ $this, 'output_header' ] );
        
        if ( ! $this->config->get_direct_conversion_flag() ) {
			// Let an active SEO plugin own canonical output. Otherwise replace the
			// WordPress canonical with a variant-aware WPCC canonical.
			$seo_manages_canonical = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || function_exists( 'aioseo' );
			if ( ! $seo_manages_canonical ) {
				remove_action( 'wp_head', 'rel_canonical' );
				add_action( 'wp_head', [ $this, 'output_canonical' ] );
			}
            
            // 添加链接转换过滤器
            $this->add_link_conversion_filters();

            // 导航与 Logo 链接也加入变体（兼容经典菜单与站点 Logo）
            // 注意：不在 home_url 上挂钩，避免 convert_link 内部调用 home_url 时产生递归
            add_filter( 'get_custom_logo', [ $this, 'filter_custom_logo' ], 10, 1 );
            add_filter( 'wp_nav_menu', [ $this, 'filter_wp_nav_menu' ], 20, 2 );

            // 取消错误的 canonical 跳转，避免语言前缀被 WP 错误重定向
            add_filter( 'redirect_canonical', [ $this, 'cancel_incorrect_redirect' ], 10, 2 );
        }
        
        // 内容转换过滤器
        $this->add_content_conversion_filters();
        
        // 全页面转换模式（跳过 AJAX / Cron / REST / XML-RPC / Feed / WP-CLI 等非前台 HTML 边界）
        if ( $this->config->is_feature_enabled( 'wpcc_use_fullpage_conversion' ) && $this->can_start_fullpage_buffer() ) {
            ob_start( [ $this, 'full_page_conversion_callback' ] );
        }
    }

    /**
     * 判断当前上下文是否允许开启全页输出缓冲转换。
     */
    public function can_start_fullpage_buffer(): bool {
        if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) ) {
            return false;
        }
        if ( ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
            return false;
        }
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
            return false;
        }
        if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
            return false;
        }
        if ( function_exists( 'is_feed' ) && is_feed() ) {
            return false;
        }
        if ( defined( 'WP_CLI' ) && WP_CLI ) {
            return false;
        }
        return true;
    }

}
