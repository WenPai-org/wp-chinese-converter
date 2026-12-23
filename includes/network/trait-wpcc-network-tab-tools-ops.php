<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Tab_Tools_Ops_Trait
{
    private static function render_tab_tools_operations()
    {
        ?>
                    <h3><?php esc_html_e("缓存兼容性", "wp-chinese-converter"); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th>
                                <?php esc_html_e(
                                    "缓存插件状态",
                                    "wp-chinese-converter",
                                ); ?>
                                <a href="https://wpcc.net/document/cache-compatibility" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="<?php esc_attr_e(
                                    "查看详细说明",
                                    "wp-chinese-converter",
                                ); ?>">↗</a>
                            </th>
                            <td>
                                <?php
                                $cache_plugins = [
                                    "wp_super_cache" => [
                                        "name" => "WP Super Cache",
                                        "check" =>
                                            function_exists(
                                                "wp_cache_is_enabled",
                                            ) ||
                                            function_exists(
                                                "wp_super_cache_init",
                                            ),
                                    ],
                                    "wp_rocket" => [
                                        "name" => "WP Rocket",
                                        "check" => function_exists(
                                            "rocket_clean_domain",
                                        ),
                                    ],
                                    "litespeed_cache" => [
                                        "name" => "LiteSpeed Cache",
                                        "check" => class_exists(
                                            "LiteSpeed\Core",
                                        ),
                                    ],
                                    "w3_total_cache" => [
                                        "name" => "W3 Total Cache",
                                        "check" => function_exists(
                                            "w3tc_flush_all",
                                        ),
                                    ],
                                    "wp_fastest_cache" => [
                                        "name" => "WP Fastest Cache",
                                        "check" => class_exists(
                                            "WpFastestCache",
                                        ),
                                    ],
                                    "autoptimize" => [
                                        "name" => "Autoptimize",
                                        "check" =>
                                            class_exists("autoptimizeMain") ||
                                            function_exists(
                                                "autoptimize_autoload",
                                            ),
                                    ],
                                    "jetpack_boost" => [
                                        "name" => "Jetpack Boost",
                                        "check" =>
                                            defined("JETPACK_BOOST_VERSION") ||
                                            class_exists(
                                                "Automattic\Jetpack_Boost\Jetpack_Boost",
                                            ),
                                    ],
                                ];

                                $active_cache_plugins = [];
                                foreach ($cache_plugins as $key => $plugin) {
                                    if ($plugin["check"]) {
                                        $active_cache_plugins[$key] =
                                            $plugin["name"];
                                    }
                                }

                                if (!empty($active_cache_plugins)) {
                                    echo '<div style="margin-bottom: 15px; padding: 12px; background: #e7f3ff; border-left: 4px solid #0073aa; border-radius: 4px;">';
                                    echo '<div style="font-weight: 600; color: #0073aa; margin-bottom: 8px;">检测到的缓存插件:</div>';
                                    echo '<div style="display: flex; flex-wrap: wrap; gap: 8px;">';
                                    foreach (
                                        $active_cache_plugins
                                        as $plugin_name
                                    ) {
                                        echo '<span style="padding: 4px 10px; background: #fff; border: 1px solid #0073aa; border-radius: 16px; font-size: 12px; color: #0073aa;">' .
                                            esc_html($plugin_name) .
                                            "</span>";
                                    }
                                    echo "</div>";
                                    echo "</div>";

                                    // 检查缓存兼容设置
                                    $cache_controlled = in_array(
                                        "wpcc_enable_cache_addon",
                                        get_site_option(
                                            "wpcc_network_controlled_options",
                                            [],
                                        ),
                                    );
                                    if ($cache_controlled) {
                                        $cache_enabled = get_site_option(
                                            "wpcc_default_enable_cache_addon",
                                            1,
                                        );
                                        if ($cache_enabled) {
                                            echo '<div style="padding: 10px; background: #d1e7dd; border-left: 4px solid #0f5132; border-radius: 4px; margin-bottom: 10px;">';
                                            echo '<span style="color: #0f5132; font-weight: 500;">网络级缓存兼容已启用</span><br>';
                                            echo '<span style="color: #0f5132; font-size: 12px;">所有子站点将自动使用缓存兼容功能</span>';
                                            echo "</div>";
                                        } else {
                                            echo '<div style="padding: 10px; background: #f8d7da; border-left: 4px solid #721c24; border-radius: 4px; margin-bottom: 10px;">';
                                            echo '<span style="color: #721c24; font-weight: 500;">网络级缓存兼容已禁用</span><br>';
                                            echo '<span style="color: #721c24; font-size: 12px;">子站点的缓存兼容功能将不可用</span>';
                                            echo "</div>";
                                        }
                                    } else {
                                        echo '<div style="padding: 10px; background: #fff3cd; border-left: 4px solid #856404; border-radius: 4px; margin-bottom: 10px;">';
                                        echo '<span style="color: #856404; font-weight: 500;">缓存兼容选项未被网络控制</span><br>';
                                        echo '<span style="color: #856404; font-size: 12px;">各子站点可自行配置缓存兼容功能</span>';
                                        echo "</div>";
                                    }
                                } else {
                                    echo '<div style="padding: 12px; background: #f9f9f9; border-radius: 4px; color: #666; text-align: center;">';
                                    echo "未检测到活跃的缓存插件";
                                    echo "</div>";
                                }
                                ?>
                            </td>
                        </tr>
                    </table>

                    <?php if (
                        get_site_option("wpcc_enable_bulk_operations", 0)
                    ): ?>
                    <h3 style="color: #d63638;"><?php esc_html_e(
                        "危险操作区域",
                        "wp-chinese-converter",
                    ); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th style="color: #d63638;">
                                <?php esc_html_e(
                                    "批量重置站点设置",
                                    "wp-chinese-converter",
                                ); ?>
                                <a href="https://wpcc.net/document/bulk-operations" target="_blank" rel="noopener noreferrer" class="wpcc-doc-link" title="<?php esc_attr_e(
                                    "查看详细说明",
                                    "wp-chinese-converter",
                                ); ?>">↗</a>
                            </th>
                            <td>
                                <div style="padding: 15px; background: #fdf2f2; border: 1px solid #f5c2c7; border-radius: 4px; margin-bottom: 15px;">
                                    <div style="color: #721c24; font-weight: 600; margin-bottom: 8px;">危险操作警告</div>
                                    <div style="color: #721c24; font-size: 14px; line-height: 1.5;">
                                        此操作将重置网络中所有站点的 WP Chinese Converter 设置为默认值。<br>
                                        <strong>此操作不可逆，请谨慎使用！</strong>
                                    </div>
                                </div>

                                <form method="post" action="edit.php?action=wpcc_bulk_reset_sites" style="border: 2px dashed #d63638; padding: 15px; border-radius: 4px;">
                                    <?php wp_nonce_field(
                                        "wpcc_bulk_reset_sites",
                                    ); ?>

                                    <div style="margin-bottom: 15px;">
                                        <label class="wpcc-switch">
                                            <input type="checkbox" name="wpcc_bulk_reset_confirm" required />
                                            <span class="wpcc-slider"></span>
                                            <span class="wpcc-switch-label" style="color: #d63638; font-weight: 500;">我确认要批量重置所有站点设置 (此操作不可逆)</span>
                                        </label>
                                    </div>

                                    <div>
                                        <button type="submit" class="button button-secondary" style="background: #d63638; border-color: #d63638; color: #fff;"
                                               onclick="return confirm('最后确认：您确定要重置网络中所有 <?php echo esc_js(
                                                   count(get_sites()),
                                               ); ?> 个站点的设置吗？\n\n此操作将：\n- 删除所有站点的 WPCC 配置\n- 无法恢复已删除的设置\n- 需要重新配置所有站点\n\n请输入 RESET 确认：') && prompt('请输入 RESET 确认此操作：') === 'RESET'">
                                            批量重置所有站点设置
                                        </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    </table>
                    <?php else: ?>
                    <div style="padding: 15px; background: #f0f6fc; border-left: 4px solid #0073aa; border-radius: 4px; margin-top: 20px;">
                        <div style="color: #0073aa; font-weight: 600; margin-bottom: 5px;">批量操作已禁用</div>
                        <div style="color: #0073aa; font-size: 14px;">
                            为了安全考虑，批量重置等危险操作已被禁用。如需启用，请在上方的"网络控制选项"中开启"启用批量操作"。
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

        <?php
    }
}
