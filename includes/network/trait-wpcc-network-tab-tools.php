<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Tab_Tools_Trait
{
    private static function render_tab_tools($active_tab)
    {
        ?>
                <!-- 工具维护选项卡 -->
                <div class="wpcc-section" id="wpcc-section-tools" style="<?php echo $active_tab !==
                "tools"
                    ? "display: none;"
                    : ""; ?>">
                    <h2><?php esc_html_e("工具维护", "wp-chinese-converter"); ?></h2>
                    <p class="wpcc-section-desc"><?php esc_html_e(
                        "网络级别的插件管理和维护工具。",
                        "wp-chinese-converter",
                    ); ?></p>

                    <form method="post" action="edit.php?action=wpcc_network_settings" id="wpcc-tools-form">
                        <?php wp_nonce_field("wpcc_network_settings"); ?>
                        <input type="hidden" name="tab" value="tools">

                        <h3><?php esc_html_e(
                            "网络控制选项",
                            "wp-chinese-converter",
                        ); ?></h3>
                        <table class="form-table">
                            <tr>
                                <th>启用工具维护功能</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_enable_network_tools" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_enable_network_tools",
                                                1,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用网络工具维护功能</span>
                                    </label>
                                    <p class="description">启用后，网络管理员可以使用批量管理、统计监控等高级功能</p>
                                </td>
                            </tr>

                            <tr>
                                <th>启用批量操作</th>
                                <td>
                                    <label class="wpcc-switch">
                                        <input type="checkbox" name="wpcc_enable_bulk_operations" value="1" <?php checked(
                                            get_site_option(
                                                "wpcc_enable_bulk_operations",
                                                0,
                                            ),
                                        ); ?>>
                                        <span class="wpcc-slider"></span>
                                        <span class="wpcc-switch-label">启用批量重置等危险操作</span>
                                    </label>
                                    <p class="description">启用后，可以执行批量重置站点设置等操作。建议谨慎启用</p>
                                </td>
                            </tr>
                        </table>

                        <div class="wpcc-submit-wrapper">
                            <button type="submit" class="button button-primary">保存工具设置</button>
                        </div>
                    </form>

                    <?php if (
                        get_site_option("wpcc_enable_network_tools", 1)
                    ): ?>
                    <h3><?php esc_html_e(
                        "网络统计概览",
                        "wp-chinese-converter",
                    ); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th>
                                <?php esc_html_e("站点统计", "wp-chinese-converter"); ?>
                                <a href="https://wpcc.net/document/network-statistics" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="<?php esc_attr_e(
                                    "查看详细说明",
                                    "wp-chinese-converter",
                                ); ?>">↗</a>
                            </th>
                            <td>
                                <?php
                                $sites = get_sites();
                                $total_sites = count($sites);
                                $active_sites = 0;
                                $engine_stats = [
                                    "mediawiki" => 0,
                                    "opencc" => 0,
                                    "other" => 0,
                                ];
                                $language_stats = [];

                                foreach ($sites as $site) {
                                    switch_to_blog($site->blog_id);
                                    $options = get_option("wpcc_options", []);

                                    if (!empty($options)) {
                                        $active_sites++;

                                        // 统计引擎使用情况
                                        $engine =
                                            $options["wpcc_engine"] ??
                                            "mediawiki";
                                        if (isset($engine_stats[$engine])) {
                                            $engine_stats[$engine]++;
                                        } else {
                                            $engine_stats["other"]++;
                                        }

                                        // 统计语言使用情况
                                        $used_langs =
                                            $options["wpcc_used_langs"] ?? [];
                                        foreach ($used_langs as $lang) {
                                            if (
                                                !isset($language_stats[$lang])
                                            ) {
                                                $language_stats[$lang] = 0;
                                            }
                                            $language_stats[$lang]++;
                                        }
                                    }

                                    restore_current_blog();
                                }
                                ?>

                                <div class="wpcc-stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 20px;">
                                    <div class="wpcc-stat-card" style="padding: 15px; background: #f0f6fc; border-left: 4px solid #0073aa; border-radius: 4px;">
                                        <div style="font-size: 24px; font-weight: 600; color: #0073aa;"><?php echo esc_html(
                                            $total_sites,
                                        ); ?></div>
                                        <div style="color: #666; font-size: 14px;">总站点数</div>
                                    </div>
                                    <div class="wpcc-stat-card" style="padding: 15px; background: #f0f9f0; border-left: 4px solid #00a32a; border-radius: 4px;">
                                        <div style="font-size: 24px; font-weight: 600; color: #00a32a;"><?php echo esc_html(
                                            $active_sites,
                                        ); ?></div>
                                        <div style="color: #666; font-size: 14px;">已激活站点</div>
                                    </div>
                                    <div class="wpcc-stat-card" style="padding: 15px; background: #fdf2f2; border-left: 4px solid #d63638; border-radius: 4px;">
                                        <div style="font-size: 24px; font-weight: 600; color: #d63638;"><?php echo esc_html(
                                            $total_sites - $active_sites,
                                        ); ?></div>
                                        <div style="color: #666; font-size: 14px;">未激活站点</div>
                                    </div>
                                </div>

                                <?php if ($active_sites > 0): ?>
                                <div style="margin-top: 20px;">
                                    <h4 style="margin-bottom: 10px;">转换引擎分布</h4>
                                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 15px;">
                                        <?php foreach (
                                            $engine_stats
                                            as $engine => $count
                                        ): ?>
                                            <?php if ($count > 0): ?>
                                                <span style="padding: 4px 12px; background: #e7f3ff; border: 1px solid #0073aa; border-radius: 20px; font-size: 12px; color: #0073aa;">
                                                    <?php echo esc_html(
                                                        ucfirst($engine),
                                                    ); ?>: <?php echo esc_html(
    $count,
); ?>
                                                </span>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>

                                    <?php if (!empty($language_stats)): ?>
                                    <h4 style="margin-bottom: 10px;">语言模块使用情况</h4>
                                    <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                        <?php
                                        $lang_names = [
                                            "zh-cn" => "简体中文",
                                            "zh-tw" => "台湾正体",
                                            "zh-hk" => "港澳繁体",
                                            "zh-hans" => "简体中文(国际)",
                                            "zh-hant" => "繁体中文(国际)",
                                            "zh-sg" => "马新简体",
                                            "zh-jp" => "日式汉字",
                                        ];
                                        foreach (
                                            $language_stats
                                            as $lang => $count
                                        ):
                                            $lang_name = isset(
                                                $lang_names[$lang],
                                            )
                                                ? $lang_names[$lang]
                                                : $lang; ?>
                                            <span style="padding: 4px 12px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 20px; font-size: 12px; color: #856404;">
                                                <?php echo esc_html(
                                                    $lang_name,
                                                ); ?>: <?php echo esc_html(
    $count,
); ?>
                                            </span>
                                        <?php
                                        endforeach;
                                        ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                    <?php endif; ?>

                    <?php if (get_site_option("wpcc_allow_site_details", 1)): ?>
                    <h3><?php esc_html_e("站点管理", "wp-chinese-converter"); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th>
                                <?php esc_html_e("站点列表", "wp-chinese-converter"); ?>
                                <a href="https://wpcc.net/document/network-site-management" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="<?php esc_attr_e(
                                    "查看详细说明",
                                    "wp-chinese-converter",
                                ); ?>">↗</a>
                            </th>
                            <td>
                                <div class="wpcc-sites-container" style="border: 1px solid #ddd; border-radius: 4px; max-height: 400px; overflow-y: auto;">
                                    <table class="wp-list-table widefat fixed striped" style="margin: 0; border: none;">
                                        <thead>
                                            <tr style="background: #f9f9f9;">
                                                <th style="padding: 12px; border-bottom: 1px solid #ddd; font-weight: 600;">站点信息</th>
                                                <th style="padding: 12px; border-bottom: 1px solid #ddd; font-weight: 600;">状态</th>
                                                <th style="padding: 12px; border-bottom: 1px solid #ddd; font-weight: 600;">配置</th>
                                                <th style="padding: 12px; border-bottom: 1px solid #ddd; font-weight: 600;">操作</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $lang_names = [
                                                "zh-cn" => "简体",
                                                "zh-tw" => "繁体",
                                                "zh-hk" => "港澳",
                                                "zh-hans" => "简体(国际)",
                                                "zh-hant" => "繁体(国际)",
                                                "zh-sg" => "马新",
                                                "zh-jp" => "日式",
                                            ];

                                            $sites = get_sites();
                                            foreach ($sites as $site) {
                                                switch_to_blog($site->blog_id);
                                                $options = get_option(
                                                    "wpcc_options",
                                                    [],
                                                );
                                                $site_details = get_blog_details(
                                                    $site->blog_id,
                                                );

                                                echo "<tr>";

                                                // 站点信息
                                                echo '<td style="padding: 12px; border-bottom: 1px solid #eee;">';
                                                echo '<div style="font-weight: 600; margin-bottom: 4px;">' .
                                                    esc_html(
                                                        $site_details->blogname,
                                                    ) .
                                                    "</div>";
                                                echo '<div style="font-size: 12px; color: #666;">' .
                                                    esc_html(
                                                        $site_details->domain .
                                                            $site_details->path,
                                                    ) .
                                                    "</div>";
                                                echo "</td>";

                                                // 状态
                                                echo '<td style="padding: 12px; border-bottom: 1px solid #eee;">';
                                                if (!empty($options)) {
                                                    echo '<span style="display: inline-block; padding: 2px 8px; background: #d1e7dd; color: #0f5132; border-radius: 12px; font-size: 11px; font-weight: 500;">✓ 已激活</span>';
                                                } else {
                                                    echo '<span style="display: inline-block; padding: 2px 8px; background: #f8d7da; color: #721c24; border-radius: 12px; font-size: 11px; font-weight: 500;">✗ 未激活</span>';
                                                }
                                                echo "</td>";

                                                // 配置信息
                                                echo '<td style="padding: 12px; border-bottom: 1px solid #eee;">';
                                                if (!empty($options)) {
                                                    $engine =
                                                        $options[
                                                            "wpcc_engine"
                                                        ] ?? "mediawiki";
                                                    echo '<div style="margin-bottom: 4px;">';
                                                    echo '<span style="font-size: 11px; color: #666;">引擎:</span> ';
                                                    echo '<span style="padding: 1px 6px; background: #e7f3ff; color: #0073aa; border-radius: 8px; font-size: 10px;">' .
                                                        esc_html(
                                                            ucfirst($engine),
                                                        ) .
                                                        "</span>";
                                                    echo "</div>";

                                                    if (
                                                        isset(
                                                            $options[
                                                                "wpcc_used_langs"
                                                            ],
                                                        ) &&
                                                        !empty(
                                                            $options[
                                                                "wpcc_used_langs"
                                                            ]
                                                        )
                                                    ) {
                                                        echo "<div>";
                                                        echo '<span style="font-size: 11px; color: #666;">语言:</span> ';
                                                        $lang_tags = [];
                                                        foreach (
                                                            $options[
                                                                "wpcc_used_langs"
                                                            ]
                                                            as $lang
                                                        ) {
                                                            $lang_name = isset(
                                                                $lang_names[
                                                                    $lang
                                                                ],
                                                            )
                                                                ? $lang_names[
                                                                    $lang
                                                                ]
                                                                : $lang;
                                                            $lang_tags[] =
                                                                '<span style="padding: 1px 4px; background: #fff3cd; color: #856404; border-radius: 6px; font-size: 9px;">' .
                                                                esc_html(
                                                                    $lang_name,
                                                                ) .
                                                                "</span>";
                                                        }
                                                        echo wp_kses_post(implode(
                                                            " ",
                                                            $lang_tags,
                                                        ));
                                                        echo "</div>";
                                                    }
                                                } else {
                                                    echo '<span style="color: #999; font-size: 12px;">未配置</span>';
                                                }
                                                echo "</td>";

                                                // 操作
                                                echo '<td style="padding: 12px; border-bottom: 1px solid #eee;">';
                                                $site_admin_url = get_admin_url(
                                                    $site->blog_id,
                                                    "options-general.php?page=wp-chinese-converter",
                                                );
                                                echo '<a href="' .
                                                    esc_url($site_admin_url) .
                                                    '" target="_blank" rel="noopener noreferrer" class="button button-small" style="font-size: 11px; padding: 4px 8px; text-decoration: none;">管理设置</a>';
                                                echo "</td>";

                                                echo "</tr>";

                                                restore_current_blog();
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="description" style="margin-top: 10px;">
                                    <?php esc_html_e(
                                        '显示网络中所有站点的插件状态和配置信息。点击"管理设置"可直接访问对应站点的设置页面。',
                                        "wp-chinese-converter",
                                    ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    <?php endif; ?>

        <?php self::render_tab_tools_operations(); ?>
        <?php
    }
}
