<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * WPCC_Main 查询修正、内容转换、头部输出与搜索过滤方法。
 */
trait WPCC_Main_Rendering_Trait {

    /**
     * 处理评论提交
     */
    private function handle_comment_submission(): void {
        $php_self = isset( $_SERVER['PHP_SELF'] ) ? sanitize_text_field( wp_unslash( $_SERVER['PHP_SELF'] ) ) : '';
        $request_method = isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
        
        if ( ( $php_self && ( strpos( $php_self, 'wp-comments-post.php' ) !== false
           || strpos( $php_self, 'ajax-comments.php' ) !== false
           || strpos( $php_self, 'comments-ajax.php' ) !== false )
         ) &&
         $request_method === 'POST' &&
         isset( $_POST['variant'] ) && ! empty( $_POST['variant'] )
        ) {
            $variant = sanitize_text_field( wp_unslash( $_POST['variant'] ) );
            if ( $this->config->is_language_enabled( $variant ) ) {
                $this->config->set_target_lang( $variant );
                $this->do_conversion();
            }
        }
    }
    
    /**
     * 修复首页查询
     */
    public function fix_homepage_query( $wp_query ) {
        $qv = &$wp_query->query_vars;
        
        if ( $wp_query->is_home && 'page' == get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
            $_query = wp_parse_args( $wp_query->query );
            if ( isset( $_query['pagename'] ) && '' == $_query['pagename'] ) {
                unset( $_query['pagename'] );
            }
            if ( empty( $_query ) || ! array_diff( array_keys( $_query ), [
                    'preview', 'page', 'paged', 'cpage', 'variant'
                ] ) ) {
                $wp_query->is_page = true;
                $wp_query->is_home = false;
                $qv['page_id'] = get_option( 'page_on_front' );
                if ( ! empty( $qv['paged'] ) ) {
                    $qv['page'] = $qv['paged'];
                    unset( $qv['paged'] );
                }
            }
        }
        
        return $wp_query;
    }
    
    /**
     * 渲染不转换区块
     */
    public function render_no_conversion_block( string $block_content, array $block ): string {
        if ( isset( $block['blockName'] ) && $block['blockName'] === 'wpcc/no-conversion' ) {
            $unique_id = uniqid();
            return '<!--wpcc_NC' . $unique_id . '_START-->' . $block_content . '<!--wpcc_NC' . $unique_id . '_END-->';
        }
        return $block_content;
    }
    
    /**
     * 添加评论表单语言参数
     */
    public function add_comment_form_variant(): void {
        $target_lang = $this->config->get_target_lang();
        if ( $target_lang ) {
            echo '<input type="hidden" name="variant" value="' . esc_attr( $target_lang ) . '" />';
        }
    }
    

    /**
     * 加载转换表
     */
    private function load_conversion_table(): void {
        // 这个方法会调用原有的全局函数来保持兼容性
        if ( function_exists( 'wpcc_load_conversion_table' ) ) {
            wpcc_load_conversion_table();
        }
    }
    

    /**
     * 过滤 request 阶段的 query_vars：
     * - 当 pagename 等于语言前缀（zh-xx|zh|zh-reset）时，注入 variant 并指向首页，避免 404
     */
    public function filter_request_vars( array $qv ): array {
        if ( is_admin() ) { return $qv; }
        $enabled = $this->config->get_enabled_languages();
        if ( empty( $enabled ) ) { return $qv; }
        $candidate = '';
        if ( isset( $qv['pagename'] ) && is_string( $qv['pagename'] ) ) {
            $candidate = trim( $qv['pagename'], '/' );
        } elseif ( isset( $qv['name'] ) && is_string( $qv['name'] ) ) {
            $candidate = trim( $qv['name'], '/' );
        }
        if ( $candidate === '' ) { return $qv; }
        $langs = array_map( 'strtolower', $enabled );
        $candidate_l = strtolower( $candidate );
        if ( in_array( $candidate_l, $langs, true ) || $candidate_l === 'zh' || $candidate_l === 'zh-reset' ) {
            // 注入 variant
            $qv['variant'] = $candidate_l;
            // 指向首页
            if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
                $qv['page_id'] = (int) get_option( 'page_on_front' );
                if ( ! empty( $qv['paged'] ) ) { $qv['page'] = $qv['paged']; unset( $qv['paged'] ); }
            } else {
                // 文章作为首页：移除 pagename/name，交由 is_home 处理
                unset( $qv['pagename'], $qv['name'] );
            }
        }
        return $qv;
    }


    /**
     * pre_get_posts 兜底：当请求仅为语言前缀时，强制首页查询，避免 404。
     */
    public function pre_get_posts_fix( $q ): void {
        if ( is_admin() || ! $q || ! method_exists( $q, 'is_main_query' ) || ! $q->is_main_query() ) {
            return;
        }
        $enabled = $this->config->get_enabled_languages();
        if ( empty( $enabled ) ) { return; }
        $path = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] )
            ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) )
            : '';
        if ( $path === '' ) { return; }
        $path = trim( $path, '/' );
        $candidate = $path;
        // 仅当整个路径就是语言前缀（忽略末尾斜杠和查询串）
        if ( strpos( $candidate, '/' ) !== false ) {
            // 含有更多段，忽略
            return;
        }
        $langs = array_map( 'strtolower', $enabled );
        $candidate_l = strtolower( $candidate );
        if ( in_array( $candidate_l, $langs, true ) || $candidate_l === 'zh' || $candidate_l === 'zh-reset' ) {
            // 注入 variant
            $q->set( 'variant', $candidate_l );
            // 修正首页查询
            if ( 'page' === get_option( 'show_on_front' ) && get_option( 'page_on_front' ) ) {
                $q->set( 'page_id', (int) get_option( 'page_on_front' ) );
                if ( $q->get( 'paged' ) ) { $q->set( 'page', $q->get( 'paged' ) ); $q->set( 'paged', 0 ); }
            } else {
                $q->set( 'pagename', '' );
                $q->set( 'name', '' );
            }
            // 避免被错误判为 404
            if ( method_exists( $q, 'is_404' ) ) {
                $q->is_404 = false;
            }
        }
    }

    /**
     * 取消错误 canonical 跳转，参考旧版逻辑
     */
    public function cancel_incorrect_redirect( $redirect_to, $redirect_from ) {
        if ( ! is_string( $redirect_to ) || ! is_string( $redirect_from ) ) { return $redirect_to; }

        // 动态构建允许的语言前缀集合
        $langs = method_exists( 'WPCC_Language_Config', 'get_valid_language_codes' ) ? WPCC_Language_Config::get_valid_language_codes() : [ 'zh-cn','zh-tw','zh-hk','zh-hans','zh-hant','zh-sg','zh-jp' ];
        $reg = implode( '|', array_map( 'preg_quote', $langs ) );

        // 如果来源是变体路径（根级或包含变体段），阻止将其规范化到非变体路径（例如首页 /）
        if ( preg_match( '/\/(' . $reg . '|zh|zh-reset)(\/|$)/i', $redirect_from ) ) {
            // 允许仅修正末尾斜杠
            global $wp_rewrite;
            if ( ( $wp_rewrite && $wp_rewrite->use_trailing_slashes && substr( $redirect_from, -1 ) != '/' ) ||
                 ( $wp_rewrite && ! $wp_rewrite->use_trailing_slashes && substr( $redirect_from, -1 ) == '/' ) ) {
                return user_trailingslashit( $redirect_from );
            }
            return false; // 阻止从变体路径跳到非变体路径
        }

        // 如果目标是变体路径，确保不因斜杠规范导致错误跳转
        if ( preg_match( '/\/(' . $reg . '|zh|zh-reset)(\/|$)/i', $redirect_to ) ) {
            global $wp_rewrite;
            if ( ( $wp_rewrite && $wp_rewrite->use_trailing_slashes && substr( $redirect_from, -1 ) != '/' ) ||
                 ( $wp_rewrite && ! $wp_rewrite->use_trailing_slashes && substr( $redirect_from, -1 ) == '/' ) ) {
                return user_trailingslashit( $redirect_from );
            }
            return false; // 阻止多余跳转
        }

        return $redirect_to;
    }
    
    /**
     * 添加内容转换过滤器
     */
    private function add_content_conversion_filters(): void {
        $has_no_conv_ja  = ! empty( $this->config->get_option( 'wpcc_no_conversion_ja', 0 ) );
        $has_no_conv_tag = ! empty( $this->config->get_option( 'wpcc_no_conversion_tag', '' ) );

        if ( ( $has_no_conv_ja || $has_no_conv_tag ) && function_exists( 'wpcc_no_conversion_filter' ) ) {
            if ( ! function_exists( 'str_get_html' ) ) {
                require_once __DIR__ . '/simple_html_dom.php';
            }
            add_filter( 'the_content', 'wpcc_no_conversion_filter', 15 );
            add_filter( 'the_content_rss', 'wpcc_no_conversion_filter', 15 );
            add_filter( 'the_excerpt', 'wpcc_no_conversion_filter', 15 );
        }

        if ( function_exists( 'wpcc_wrap_nc_markers' ) ) {
            add_filter( 'the_content', 'wpcc_wrap_nc_markers', 1 );
            add_filter( 'the_excerpt', 'wpcc_wrap_nc_markers', 1 );
        }

        add_filter( 'the_content', 'zhconversion2', 20 );
        add_filter( 'the_content_rss', 'zhconversion2', 20 );
        add_filter( 'the_excerpt', 'zhconversion2', 20 );
        add_filter( 'the_excerpt_rss', 'zhconversion2', 20 );
        add_filter( 'the_title', 'zhconversion' );
        add_filter( 'comment_text', 'zhconversion' );
        add_filter( 'bloginfo', 'zhconversion' );
        add_filter( 'the_tags', 'zhconversion_deep' );
        add_filter( 'term_links-post_tag', 'zhconversion_deep' );
        add_filter( 'wp_tag_cloud', 'zhconversion' );
        add_filter( 'the_category', 'zhconversion' );
        add_filter( 'list_cats', 'zhconversion' );
        add_filter( 'category_description', 'zhconversion' );
        add_filter( 'single_cat_title', 'zhconversion' );
        add_filter( 'single_post_title', 'zhconversion' );
        add_filter( 'bloginfo_rss', 'zhconversion' );
        add_filter( 'the_title_rss', 'zhconversion' );
        add_filter( 'comment_text_rss', 'zhconversion' );
    }
    
    /**
     * 输出头部信息
     */
    public function output_header(): void {
        $target_lang = $this->config->get_target_lang();
        $noconversion_url = $this->config->get_noconversion_url();
        $langs_urls = $this->config->get_langs_urls();
        
        // 当启用了“浏览器语言”或“Cookie偏好”的显示模式时，为“不转换”链接注入 zh 哨兵，确保能覆盖浏览器/Cookie策略
        $browser_pref = (int) $this->config->get_option( 'wpcc_browser_redirect', 0 );
        $cookie_pref  = (int) $this->config->get_option( 'wpcc_use_cookie_variant', 0 );
        $noconv_forced = $noconversion_url;
        if ( ($browser_pref === 2 || $cookie_pref === 2) && $target_lang ) {
            $noconv_forced = $this->convert_link( $noconversion_url, 'zh' );
        }
        
        echo "\n" . '<!-- WP Chinese Converter Plugin Version ' . esc_html( wpcc_VERSION ) . ' -->';
        
        $script_data = [
            'wpcc_target_lang' => $target_lang ? sanitize_key( $target_lang ) : '',
            'wpcc_noconversion_url' => $noconv_forced ? esc_url_raw( $noconv_forced ) : '',
            'wpcc_langs_urls' => []
        ];
        
        if ( is_array( $langs_urls ) ) {
            foreach ( $langs_urls as $key => $value ) {
                $safe_key = preg_match( '/^[a-z-]+$/', $key ) ? $key : '';
                if ( $safe_key && filter_var( $value, FILTER_VALIDATE_URL ) ) {
                    $script_data['wpcc_langs_urls'][ $safe_key ] = esc_url_raw( $value );
                }
            }
        }
        
        echo '<script type="text/javascript">';
        echo '/* <![CDATA[ */';
        echo 'var wpcc_target_lang=' . wp_json_encode( $script_data['wpcc_target_lang'] ) . ';';
        echo 'var wpcc_noconversion_url=' . wp_json_encode( $script_data['wpcc_noconversion_url'] ) . ';';
        echo 'var wpcc_langs_urls=' . wp_json_encode( $script_data['wpcc_langs_urls'] ) . ';';
        echo '/* ]]> */';
        echo '</script>';
    }
    
    /**
     * 输出canonical链接
     */
    public function output_canonical(): void {
        if ( ! is_singular() ) {
            return;
        }
        global $wp_the_query;
        if ( ! $id = $wp_the_query->get_queried_object_id() ) {
            return;
        }
		$link        = get_permalink( $id );
		$target_lang = $this->config->get_target_lang();
		if ( $target_lang ) {
			$link = $this->convert_link( $link, $target_lang );
		}
		echo '<link rel="canonical" href="' . esc_url( $link ) . '" />' . "\n";
    }
    
    /**
     * 全页面转换回调
     */
    public function full_page_conversion_callback( string $buffer ): string {
        $target_lang = $this->config->get_target_lang();
        if ( $target_lang && ! $this->config->get_direct_conversion_flag() ) {
            $home_url = $this->convert_link( home_url( '/' ), $target_lang );
            $home_pattern = preg_quote( esc_url( home_url( '' ) ), '|' );
            $buffer = preg_replace( '|(<a\s(?!class=\"wpcc_link\")[^<>]*?href=([\'\"]))' . $home_pattern . '/?(\2[^<>]*?>)|', '${1}' . esc_url( $home_url ) . '${3}', $buffer );
        }
        $has_no_conv_ja  = ! empty( $this->config->get_option( 'wpcc_no_conversion_ja', 0 ) );
        $has_no_conv_tag = ! empty( $this->config->get_option( 'wpcc_no_conversion_tag', '' ) );
        if ( ( $has_no_conv_ja || $has_no_conv_tag ) && function_exists( 'wpcc_no_conversion_filter' ) ) {
            $buffer = wpcc_no_conversion_filter( $buffer );
        }
        return zhconversion2( $buffer ) . "\n" . '<!-- WP Chinese Converter Full Page Converted. Target Lang: ' . $target_lang . ' -->';
    }
    
    /**
     * 过滤搜索查询
     */
    public function filter_search_query( string $where ): string {
        // 调用原有的全局函数来保持兼容性
        if ( function_exists( 'wpcc_filter_search_rule' ) ) {
            return wpcc_filter_search_rule( $where );
        }
        return $where;
    }
}
