<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Tab_Basic_Trait
{
    private static function render_tab_basic($active_tab)
    {
        ?>
                <!-- 基础设置选项卡 -->
                <div class="wpcc-section" id="wpcc-section-basic" style="<?php echo $active_tab !==
                "basic"
                    ? "display: none;"
                    : ""; ?>">
                    <h2><?php esc_html_e("基础设置", "wp-chinese-converter"); ?></h2>
                    <p class="wpcc-section-desc"><?php esc_html_e(
                        "配置网络默认设置，新建站点将自动应用这些设置。",
                        "wp-chinese-converter",
                    ); ?></p>

                    <form method="post" action="edit.php?action=wpcc_network_settings" id="wpcc-basic-form">
                        <?php wp_nonce_field("wpcc_network_settings"); ?>
                        <input type="hidden" name="tab" value="basic">

                        <h3>语言和界面设置</h3>
                        <table class="form-table">
                            <tr>
                                <th>语言模块 <a href="https://wpcc.net/document/language-modules" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <div class="wpcc-language-section">
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-cn" value="1" <?php checked(
                                                    in_array(
                                                        "zh-cn",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">中国大陆 (zh-cn)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_cntip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_cntip",
                                                    "简体",
                                                ),
                                            ); ?>" placeholder="中国大陆" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-tw" value="1" <?php checked(
                                                    in_array(
                                                        "zh-tw",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">台灣正體 (zh-tw)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_twtip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_twtip",
                                                    "繁体",
                                                ),
                                            ); ?>" placeholder="台灣正體" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-hk" value="1" <?php checked(
                                                    in_array(
                                                        "zh-hk",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">港澳繁體 (zh-hk)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_hktip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_hktip",
                                                    "港澳",
                                                ),
                                            ); ?>" placeholder="港澳繁體" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                    </div>

<div class="wpcc-extended-languages" style="margin-top: 15px; <?php echo get_site_option(
    "wpcc_default_enable_extended_langs",
    1,
)
    ? ""
    : "display: none;"; ?>">
                                        <h4>扩展语言模块（国际）</h4>
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-hans" value="1" <?php checked(
                                                    in_array(
                                                        "zh-hans",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">简体中文 (zh-hans)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_hanstip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_hanstip",
                                                    "简体",
                                                ),
                                            ); ?>" placeholder="简体中文" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-hant" value="1" <?php checked(
                                                    in_array(
                                                        "zh-hant",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">繁体中文 (zh-hant)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_hanttip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_hanttip",
                                                    "繁体",
                                                ),
                                            ); ?>" placeholder="繁体中文" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-sg" value="1" <?php checked(
                                                    in_array(
                                                        "zh-sg",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">马新简体 (zh-sg)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_sgtip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_sgtip",
                                                    "马新",
                                                ),
                                            ); ?>" placeholder="马新简体" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                        <div style="margin-bottom: 10px;">
                                            <label class="wpcc-switch">
                                                <input type="checkbox" name="wpcc_default_variant_zh-jp" value="1" <?php checked(
                                                    in_array(
                                                        "zh-jp",
                                                        get_site_option(
                                                            "wpcc_default_used_langs",
                                                            ["zh-cn", "zh-tw"],
                                                        ),
                                                    ),
                                                ); ?>>
                                                <span class="wpcc-slider"></span>
                                                <span class="wpcc-switch-label">日式汉字 (zh-jp) (仅 OpenCC 引擎)</span>
                                            </label>
                                            <input type="text" name="wpcc_default_jptip" value="<?php echo esc_attr(
                                                get_site_option(
                                                    "wpcc_default_jptip",
                                                    "日式",
                                                ),
                                            ); ?>" placeholder="日式汉字" class="regular-text wpcc-input" style="margin-left: 20px;" />
                                        </div>
                                    </div>
                                    <p class="description">请至少勾选一种中文语言，否则插件无法正常运行。支持自定义名称，留空为默认值。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>"不转换"标签 <a href="https://wpcc.net/document/no-conversion-tag" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <input type="text" name="wpcc_default_nctip" value="<?php echo esc_attr(
                                        get_site_option(
                                            "wpcc_default_nctip",
                                            "简体",
                                        ),
                                    ); ?>" placeholder="请输入显示名（默认值如左）" class="regular-text" />
                                    <p class="description">自定义小工具中"不转换"链接的显示名称。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>展示形式 <a href="https://wpcc.net/document/display-format" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label><input type="radio" name="wpcc_default_flag_option" value="1" <?php checked(
                                        get_site_option(
                                            "wpcc_default_flag_option",
                                            1,
                                        ),
                                        1,
                                    ); ?>> 平铺</label><br>
                                    <label><input type="radio" name="wpcc_default_flag_option" value="0" <?php checked(
                                        get_site_option(
                                            "wpcc_default_flag_option",
                                            1,
                                        ),
                                        0,
                                    ); ?>> 下拉列表</label>
                                    <p class="description">选择语言切换按钮的展现方式。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>显示更多语言 <a href="https://wpcc.net/document/extended-languages" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
<input type="checkbox" id="wpcc_default_enable_extended_langs" name="wpcc_default_enable_extended_langs" value="1" <?php checked(
    get_site_option("wpcc_default_enable_extended_langs", 1),
); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用扩展语言模块</span>
                                    </label>
                                    <p class="description">启用后将显示更多中文语言变体选项，包括 zh-hans、zh-hant、zh-sg、zh-jp 等。</p>
                                </td>
                            </tr>
                        </table>

                        <h3>转换引擎和核心功能</h3>
                        <table class="form-table">
                            <tr>
                                <th>转换引擎 <a href="https://wpcc.net/document/conversion-engine" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
<select name="wpcc_default_engine" id="wpcc_default_engine" class="regular-text">
                                        <option value="opencc" <?php selected(
                                            get_site_option(
                                                "wpcc_default_engine",
                                                "opencc",
                                            ),
                                            "opencc",
                                        ); ?>>OpenCC - 智能词汇级别转换</option>
                                        <option value="mediawiki" <?php selected(
                                            get_site_option(
                                                "wpcc_default_engine",
                                                "opencc",
                                            ),
                                            "mediawiki",
                                        ); ?>>MediaWiki - 快速字符映射转换</option>
                                    </select>
                                    <p class="description">词汇级转换, 地区习惯用词, 异体字转换</p>
                                </td>
                            </tr>
                            <tr>
                                <th>搜索转换 <a href="https://wpcc.net/document/search-conversion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <select name="wpcc_default_search_conversion" class="regular-text">
                                        <option value="2" <?php selected(
                                            get_site_option(
                                                "wpcc_default_search_conversion",
                                                1,
                                            ),
                                            2,
                                        ); ?>>开启</option>
                                        <option value="0" <?php selected(
                                            get_site_option(
                                                "wpcc_default_search_conversion",
                                                1,
                                            ),
                                            0,
                                        ); ?>>关闭</option>
                                        <option value="1" <?php selected(
                                            get_site_option(
                                                "wpcc_default_search_conversion",
                                                1,
                                            ),
                                            1,
                                        ); ?>>仅语言非"不转换"时开启（默认）</option>
                                    </select>
                                    <p class="description">此功能将增加搜索时数据库负担，低配服务器建议关闭。</p>
                                </td>
                            </tr>
                            <tr>
                                <th>全页面转换 <a href="https://wpcc.net/document/fullpage-conversion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_use_fullpage_conversion" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_use_fullpage_conversion",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用全页面转换</span>
                                    </label>
                                    <p class="description">如果遇到异常（包括中文转换错误，HTML页面错误或PHP错误等），请关闭此选项。</p>
                                </td>
                            </tr>
                        </table>

                        <h3>编辑器增强</h3>
                        <table class="form-table">
                            <tr>
                                <th>快速标签 <a href="https://wpcc.net/document/quick-tags" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_no_conversion_qtag" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_no_conversion_qtag",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用编辑器快速标签</span>
                                    </label>
                                    <p class="description">在经典编辑器工具栏中添加"wpcc_NC"按钮。区块编辑器可直接用 [wpcc_nc] 简码，示例：[wpcc_nc]文派墨图，文风笔笙[/wpcc_nc]</p>
                                </td>
                            </tr>
                            <tr>
                                <th>发表时转换 <a href="https://wpcc.net/document/post-conversion" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="查看详细说明">↗</a></th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_default_enable_post_conversion" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_default_enable_post_conversion",
                                                0,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用发表时自动转换</span>
                                    </label>
                                    <div id="wpcc-network-post-conv-options" style="margin-top:10px; <?php echo get_site_option(
                                        "wpcc_default_enable_post_conversion",
                                        0,
                                    )
                                        ? ""
                                        : "display:none;"; ?>">
                                        <label for="wpcc_default_post_conversion_target">转换目标语言：</label>
                                        <select name="wpcc_default_post_conversion_target" id="wpcc_default_post_conversion_target" class="regular-text" style="margin-left:10px;">
                                            <?php
                                            $default_used_langs = get_site_option(
                                                "wpcc_default_used_langs",
                                                ["zh-cn", "zh-tw"],
                                            );
                                            $names = [
                                                "zh-cn" => get_site_option(
                                                    "wpcc_default_cntip",
                                                    "简体",
                                                ),
                                                "zh-tw" => get_site_option(
                                                    "wpcc_default_twtip",
                                                    "繁体",
                                                ),
                                                "zh-hk" => get_site_option(
                                                    "wpcc_default_hktip",
                                                    "港澳",
                                                ),
                                                "zh-hans" => get_site_option(
                                                    "wpcc_default_hanstip",
                                                    "简体",
                                                ),
                                                "zh-hant" => get_site_option(
                                                    "wpcc_default_hanttip",
                                                    "繁体",
                                                ),
                                                "zh-sg" => get_site_option(
                                                    "wpcc_default_sgtip",
                                                    "马新",
                                                ),
                                                "zh-jp" => get_site_option(
                                                    "wpcc_default_jptip",
                                                    "日式",
                                                ),
                                            ];
                                            $current_target = get_site_option(
                                                "wpcc_default_post_conversion_target",
                                                "zh-cn",
                                            );
                                            foreach (
                                                $default_used_langs
                                                as $code
                                            ) {
                                                if (isset($names[$code])) {
                                                    echo '<option value="' .
                                                        esc_attr($code) .
                                                        '"' .
                                                        selected(
                                                            $current_target,
                                                            $code,
                                                            false,
                                                        ) .
                                                        ">" .
                                                        esc_html(
                                                            $names[$code],
                                                        ) .
                                                        " (" .
                                                        esc_html($code) .
                                                        ")</option>";
                                                }
                                            }
                                            ?>
                                        </select>
                                    </div>
                                    <p class="description">启用后，在发布或更新文章时自动转换内容。</p>
                                </td>
                            </tr>
                        </table>

        <?php self::render_tab_basic_advanced_sections(); ?>
        <?php
    }
}
