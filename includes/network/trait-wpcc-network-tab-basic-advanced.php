<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Tab_Basic_Advanced_Trait
{
    private static function render_tab_basic_advanced_sections()
    {
        ?>
                        <h3>URL 和站点地图设置</h3>
                        <table class="form-table">
                            <tr>
                                <th>链接格式 <a href="https://wpcc.net/document/permalink-format" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <?php $wpcc_network_base = esc_html( rtrim( network_home_url(), '/' ) ); ?>
                                    <label><input type="radio" name="wpcc_default_use_permalink" value="0" <?php checked(
                                        get_site_option(
                                            "wpcc_default_use_permalink",
                                            0,
                                        ),
                                        0,
                                    ); ?>> <?php echo esc_html($wpcc_network_base); ?>/blog/%year%/%monthnum%/%day%/%postname%/?variant=zh-tw (默认)</label><br>
                                    <label><input type="radio" name="wpcc_default_use_permalink" value="1" <?php checked(
                                        get_site_option(
                                            "wpcc_default_use_permalink",
                                            0,
                                        ),
                                        1,
                                    ); ?>> <?php echo esc_html($wpcc_network_base); ?>/blog/%year%/%monthnum%/%day%/%postname%/zh-tw/</label><br>
                                    <label><input type="radio" name="wpcc_default_use_permalink" value="2" <?php checked(
                                        get_site_option(
                                            "wpcc_default_use_permalink",
                                            0,
                                        ),
                                        2,
                                    ); ?>> <?php echo esc_html($wpcc_network_base); ?>/zh-tw/blog/%year%/%monthnum%/%day%/%postname%/</label>
                                    <p class="description">注意：此选项影响插件生成的转换页面链接。提示：若未开启固定链接，则只能选第一种默认URL形式。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>地图内容类型 <a href="https://wpcc.net/document/sitemap-post-types" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <input type="text" name="wpcc_default_sitemap_post_type" value="<?php echo esc_attr(
                                        get_site_option(
                                            "wpcc_default_sitemap_post_type",
                                            "post,page",
                                        ),
                                    ); ?>" placeholder="默认为:post,page" class="regular-text" />
                                    <p class="description">默认为 post 和 page 生成地图，如需添加自定义 post_type 请用逗号分隔。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>多语言地图 <a href="https://wpcc.net/document/multilingual-sitemap" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_use_sitemap" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_use_sitemap",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用多语言网站地图</span>
                                    </label>
                                    <?php $wpcc_network_base2 = esc_html( rtrim( network_home_url(), '/' ) ); ?>
<?php 
                                        $default_langs = get_site_option('wpcc_default_used_langs', array('zh-cn','zh-tw'));
                                        if (!is_array($default_langs)) { $default_langs = array('zh-cn','zh-tw'); }
                                        $sample_lang = !empty($default_langs) ? $default_langs[0] : 'zh-cn';
                                    ?>
                                    <p class="description">网站地图访问地址：<?php echo esc_html($wpcc_network_base2); ?>/<?php echo esc_html($sample_lang); ?>/sitemap.xml/</p>
                                </td>
                            </tr>
                        </table>

                        <h3>智能检测功能</h3>
                        <table class="form-table">
                            <tr>
                                <th>浏览器语言 <a href="https://wpcc.net/document/browser-language" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <select name="wpcc_default_browser_redirect" class="regular-text">
                                        <option value="2" <?php selected(
                                            get_site_option(
                                                "wpcc_default_browser_redirect",
                                                0,
                                            ),
                                            1,
                                        ); ?>>显示为对应繁简版本</option>
                                        <option value="1" <?php selected(
                                            get_site_option(
                                                "wpcc_default_browser_redirect",
                                                0,
                                            ),
                                            2,
                                        ); ?>>跳转至对应繁简页面</option>
                                        <option value="0" <?php selected(
                                            get_site_option(
                                                "wpcc_default_browser_redirect",
                                                0,
                                            ),
                                            0,
                                        ); ?>>关闭（默认值）</option>
                                    </select>
                                    <p class="description">注意：此项设置不会应用于搜索引擎。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>首次访问</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_first_visit_default" value="1" <?php checked(
                                            get_site_option('wpcc_default_first_visit_default', 0),
                                            1
                                        ); ?> />
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">首次访问不转换（保持站点默认语言）</span>
                                    </label>
                                    <p class="description">开启后，首次访问根路径时不根据浏览器语言自动转换，避免首页内容与默认语言不一致；用户选择语言后仍按其它策略生效。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>Cookie偏好 <a href="https://wpcc.net/document/cookie-preference" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <select name="wpcc_default_use_cookie_variant" class="regular-text">
                                        <option value="2" <?php selected(
                                            get_site_option(
                                                "wpcc_default_use_cookie_variant",
                                                0,
                                            ),
                                            1,
                                        ); ?>>显示为对应繁简版本</option>
                                        <option value="1" <?php selected(
                                            get_site_option(
                                                "wpcc_default_use_cookie_variant",
                                                0,
                                            ),
                                            2,
                                        ); ?>>跳转至对应繁简页面</option>
                                        <option value="0" <?php selected(
                                            get_site_option(
                                                "wpcc_default_use_cookie_variant",
                                                0,
                                            ),
                                            0,
                                        ); ?>>关闭（默认值）</option>
                                    </select>
                                    <p class="description">记住用户的语言选择偏好，下次访问时自动应用。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>语系内通用</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_auto_language_recong" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_auto_language_recong",
                                                0,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">允许不同语系内通用</span>
                                    </label>
                                </td>
                            </tr>
                        </table>

                        <h3>内容过滤设置</h3>
                        <table class="form-table">
                            <tr>
                                <th>标签排除 <a href="https://wpcc.net/document/tag-exclusion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <textarea name="wpcc_default_no_conversion_tag" rows="3" class="large-text" placeholder="推荐默认值: pre,code,pre.wp-block-code,pre.wp-block-preformatted"><?php echo esc_textarea(
                                        get_site_option(
                                            "wpcc_default_no_conversion_tag",
                                            "",
                                        ),
                                    ); ?></textarea>
                                    <p class="description">这里输入的HTML标签或选择器内内容将不进行中文繁简转换，推荐设置 <strong>pre,code,pre.wp-block-code,pre.wp-block-preformatted</strong> 来排除区块编辑器的代码块与预格式化内容。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>日语内容排除 <a href="https://wpcc.net/document/japanese-exclusion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_no_conversion_ja" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_no_conversion_ja",
                                                0,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">排除日语内容转换</span>
                                    </label>
                                    <p class="description">启用后，标记为日语（lang="ja"）的内容将不进行中文繁简转换，避免日语汉字被错误转换。</p>
                                </td>
                            </tr>
                        </table>

                        <h3>SEO 优化功能</h3>
                        <table class="form-table">
                            <tr>
                                <th>hreflang 标签 <a href="https://wpcc.net/document/hreflang-tags" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_enable_hreflang_tags" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_enable_hreflang_tags",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用 hreflang 标签生成</span>
                                    </label>
                                    <p class="description">自动为每个语言版本生成 hreflang 标签，提升多语言 SEO 效果。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>x-default 标签</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_enable_hreflang_x_default" value="1" <?php checked(get_site_option('wpcc_default_enable_hreflang_x_default', 1)); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用 x-default hreflang 标签</span>
                                    </label>
                                </td>
                            </tr>
                            <tr id="wpcc-network-x-default-options" style="<?php echo get_site_option('wpcc_default_enable_hreflang_x_default', 1) ? '' : 'display:none;'; ?>">
                                <th>默认语言 <a href="https://wpcc.net/document/default-language" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <select name="wpcc_default_hreflang_x_default" class="regular-text">
                                        <option value="zh-cn" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-cn",
                                        ); ?>>简体中文 (zh-cn)</option>
                                        <option value="zh-tw" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-tw",
                                        ); ?>>台湾正体 (zh-tw)</option>
                                        <option value="zh-hk" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-hk",
                                        ); ?>>香港繁体 (zh-hk)</option>
                                        <option value="zh-hans" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-hans",
                                        ); ?>>简体中文 (zh-hans)</option>
                                        <option value="zh-hant" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-hant",
                                        ); ?>>繁体中文 (zh-hant)</option>
                                        <option value="zh-sg" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-sg",
                                        ); ?>>马新简体 (zh-sg)</option>
                                        <option value="zh-jp" <?php selected(
                                            get_site_option(
                                                "wpcc_default_hreflang_x_default",
                                                "zh-cn",
                                            ),
                                            "zh-jp",
                                        ); ?>>日式汉字 (zh-jp)</option>
                                    </select>
                                    <p class="description">设置 x-default hreflang 标签指向的默认语言版本。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>Schema 数据 <a href="https://wpcc.net/document/schema-conversion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_enable_schema_conversion" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_enable_schema_conversion",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用 Schema 结构化数据转换</span>
                                    </label>
                                    <p class="description">自动转换 JSON-LD 结构化数据中的文本内容，支持 Article、Product、Organization 等类型。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>元数据转换 <a href="https://wpcc.net/document/meta-conversion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_enable_meta_conversion" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_enable_meta_conversion",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用 SEO 元数据转换</span>
                                    </label>
                                    <p class="description">转换页面标题、描述、Open Graph 和 Twitter Card 等元数据。</p>
                                </td>
                            </tr>
                        </table>

                        <h3>缓存和兼容性</h3>
                        <table class="form-table">
                            <tr>
                                <th>缓存兼容 <a href="https://wpcc.net/document/cache-compatibility" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_enable_cache_addon" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_enable_cache_addon",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用缓存插件兼容</span>
                                    </label>
                                    <p class="description">支持 WP Super Cache、WP Rocket、LiteSpeed Cache、W3 Total Cache 等流行的缓存插件。</p>
                                </td>
                            </tr>

                        </table>



                        <div class="wpcc-submit-wrapper">
                            <button type="submit" class="button button-primary">保存设置</button>
                            <button type="button" class="button button-secondary" onclick="location.reload()">重置选项</button>
                        </div>
                    </form>
                </div>

        <?php
    }
}
