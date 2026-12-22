<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Tab_Network_Trait
{
    private static function render_tab_network($active_tab)
    {
        ?>
                <!-- 网络管理选项卡 -->
                <div class="wpcc-section" id="wpcc-section-network" style="<?php echo $active_tab !==
                "network"
                    ? "display: none;"
                    : ""; ?>">
                    <h2><?php esc_html_e(
                        "网络管理设置",
                        "wp-chinese-converter",
                    ); ?></h2>
                    <p class="wpcc-section-desc"><?php esc_html_e(
                        "配置多站点网络的中文转换管理方式，控制子站点的设置权限。",
                        "wp-chinese-converter",
                    ); ?></p>

                    <form method="post" action="edit.php?action=wpcc_network_settings" id="wpcc-network-form">
                        <?php wp_nonce_field("wpcc_network_settings"); ?>
                        <input type="hidden" name="tab" value="network">

                        <table class="form-table">
                            <tr>
                                <th>启用网络级管理</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_network_enabled" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_network_enabled",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">在所有站点使用网络设置</span>
                                    </label>
                                    <p class="description">启用后，所有子站点将使用选定的网络设置，子站点的对应设置将被覆盖</p>
                                </td>
                            </tr>
                            <tr>
                                <th>强制使用网络设置</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_network_enforce" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_network_enforce",
                                                0,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">完全禁用子站点设置页面</span>
                                    </label>
                                    <p class="description">启用后，子站点将无法访问WP Chinese Converter设置页面，所有设置完全由网络管理员控制</p>
                                </td>
                            </tr>
                            <tr>
                                <th>网络控制选项</th>
                                <td>
                                    <?php
                                    $controlled_options = get_site_option(
                                        "wpcc_network_controlled_options",
                                        self::$default_controlled_options,
                                    );
                                    if (!is_array($controlled_options)) {
                                        $controlled_options = explode(
                                            ",",
                                            $controlled_options,
                                        );
                                    }

                                    $all_options = [
                                        "wpcc_used_langs" => "语言模块",
                                        "cntip" => "简体中文显示名",
                                        "twtip" => "台湾正体显示名",
                                        "hktip" => "港澳繁体显示名",
                                        "hanstip" => "简体中文(国际)显示名",
                                        "hanttip" => "繁体中文(国际)显示名",
                                        "sgtip" => "马新简体显示名",
                                        "jptip" => "日式汉字显示名",
                                        "nctip" => '"不转换"标签显示名',
                                        "wpcc_flag_option" => "展示形式",
                                        // Harmonize key with single-site UI
                                        "wpcc_show_more_langs" =>
                                            "扩展语言模块",
                                        "wpcc_engine" => "转换引擎",
                                        "wpcc_search_conversion" => "搜索转换",
                                        "wpcc_use_fullpage_conversion" =>
                                            "全页面转换",
                                        // Harmonize quicktags key with single-site
                                        "wpcc_no_conversion_qtag" =>
                                            "编辑器快速标签",
                                        "wpcc_enable_post_conversion" =>
                                            "发表时转换",
                                        "wpcc_post_conversion_target" =>
                                            "发表时转换目标语言",
                                        "wpcc_use_permalink" => "URL链接格式",
                                        "wpcco_sitemap_post_type" =>
                                            "站点地图内容类型",
                                        "wpcco_use_sitemap" => "多语言站点地图",
                                        "wpcc_browser_redirect" =>
                                            "浏览器语言检测",
                                        "wpcc_auto_language_recong" =>
                                            "语系内通用",
                                        "wpcc_use_cookie_variant" =>
                                            "Cookie偏好记忆",
                                        "wpcc_first_visit_default" =>
                                            "首次访问不转换",
                                        "wpcc_no_conversion_tag" => "标签排除",
                                        "wpcc_no_conversion_ja" =>
                                            "日语内容排除",
                                        "wpcc_hreflang_x_default" =>
                                            "SEO默认语言",
                                        "wpcc_enable_hreflang_tags" =>
                                            "hreflang标签",
                                        "wpcc_enable_hreflang_x_default" =>
                                            "x-default 标签",
                                        "wpcc_enable_schema_conversion" =>
                                            "Schema数据转换",
                                        "wpcc_enable_meta_conversion" =>
                                            "SEO元数据转换",
                                        "wpcc_enable_cache_addon" =>
                                            "缓存插件兼容",
                                        "wpcc_allow_uninstall" =>
                                            "允许插件卸载",
                                    ];

                                    $option_groups = [
                                        "language" => [
                                            "title" => "语言设置",
                                            "options" => [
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
                                            ],
                                        ],
                                        "engine" => [
                                            "title" => "核心功能",
                                            "options" => [
                                                "wpcc_engine",
                                                "wpcc_search_conversion",
                                                "wpcc_use_fullpage_conversion",
                                            ],
                                        ],
                                        "editor" => [
                                            "title" => "编辑器增强",
                                            "options" => [
                                                "wpcc_no_conversion_qtag",
                                                "wpcc_enable_post_conversion",
                                                "wpcc_post_conversion_target",
                                            ],
                                        ],
                                        "url_sitemap" => [
                                            "title" => "站点地图",
                                            "options" => [
                                                "wpcc_use_permalink",
                                                "wpcco_sitemap_post_type",
                                                "wpcco_use_sitemap",
                                            ],
                                        ],
                                        "detection" => [
                                            "title" => "智能检测",
                                        "options" => [
                                                "wpcc_browser_redirect",
                                                "wpcc_auto_language_recong",
                                                "wpcc_use_cookie_variant",
                                                "wpcc_first_visit_default",
                                            ],
                                        ],
                                        "filter" => [
                                            "title" => "内容过滤",
                                            "options" => [
                                                "wpcc_no_conversion_tag",
                                                "wpcc_no_conversion_ja",
                                            ],
                                        ],
                                        "seo" => [
                                            "title" => "SEO优化",
                                            "options" => [
                                                "wpcc_hreflang_x_default",
                                                "wpcc_enable_hreflang_tags",
                                                "wpcc_enable_hreflang_x_default",
                                                "wpcc_enable_schema_conversion",
                                                "wpcc_enable_meta_conversion",
                                            ],
                                        ],
                                        "compatibility" => [
                                            "title" => "缓存兼容",
                                            "options" => [
                                                "wpcc_enable_cache_addon",
                                                "wpcc_allow_uninstall",
                                            ],
                                        ],
                                    ];

                                    echo '<div class="network-control-options">';
                                    foreach (
                                        $option_groups
                                        as $group => $group_data
                                    ) {
                                        echo '<div class="option-group">';
                                        echo "<h4>" .
                                            esc_html($group_data["title"]) .
                                            "</h4>";
                                        if (isset($group_data["description"])) {
                                            echo '<p class="group-description">' .
                                                esc_html(
                                                    $group_data["description"],
                                                ) .
                                                "</p>";
                                        }

                                        foreach (
                                            $group_data["options"]
                                            as $option
                                        ) {
                                            if (isset($all_options[$option])) {
                                                echo '<label class="wpcc-checkbox">';
                                                echo '<input type="checkbox" name="wpcc_network_controlled_options[]" value="' .
                                                    esc_attr($option) .
                                                    '" ' .
                                                    (in_array(
                                                        $option,
                                                        $controlled_options,
                                                    )
                                                        ? "checked"
                                                        : "") .
                                                    ">";
                                                echo '<span class="wpcc-checkbox-label">' .
                                                    esc_html(
                                                        $all_options[$option],
                                                    ) .
                                                    "</span>";
                                                echo "</label>";
                                            }
                                        }

                                        echo "</div>";
                                    }
                                    echo "</div>";
                                    ?>
                                    <p class="description">选中的选项将在所有站点使用网络设置，未选中的选项可由站点管理员自定义。</p>
                                    <div class="wpcc-action-buttons" style="margin-top:10px;">
                                        <button type="button" id="select-all-options" class="button button-secondary"><?php esc_html_e(
                                            "全选",
                                            "wp-chinese-converter",
                                        ); ?></button>
                                        <button type="button" id="deselect-all-options" class="button button-secondary"><?php esc_html_e(
                                            "取消全选",
                                            "wp-chinese-converter",
                                        ); ?></button>
                                        <button type="button" id="reset-default-options" class="button button-secondary"><?php esc_html_e(
                                            "恢复默认",
                                            "wp-chinese-converter",
                                        ); ?></button>
                                    </div>
                                </td>
                            </tr>
                        </table>

                        <div class="wpcc-submit-wrapper">
                            <button type="submit" class="button button-primary">保存设置</button>
                        </div>
                    </form>
                </div>

        <?php
    }
}
