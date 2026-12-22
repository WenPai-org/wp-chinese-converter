<?php

if (!defined("ABSPATH")) {
    exit();
}

trait WPCC_Network_Tab_Import_Export_Trait
{
    private static function render_tab_import_export($active_tab)
    {
        ?>
                <!-- 导入导出选项卡 -->
                <div class="wpcc-section" id="wpcc-section-import_export" style="<?php echo $active_tab !==
                "import_export"
                    ? "display: none;"
                    : ""; ?>">
                    <h2><?php esc_html_e("导入导出", "wp-chinese-converter"); ?></h2>
                    <p class="wpcc-section-desc"><?php esc_html_e(
                        "导入或导出网络设置，便于备份和迁移配置。",
                        "wp-chinese-converter",
                    ); ?></p>

                    <div class="wpcc-import-export-wrapper">
                        <div class="wpcc-export-section">
                            <h3><?php esc_html_e(
                                "导出设置",
                                "wp-chinese-converter",
                            ); ?></h3>
                            <p><?php esc_html_e(
                                "导出当前网络设置为JSON文件，包含所有网络级别的配置。",
                                "wp-chinese-converter",
                            ); ?></p>
                            <form method="post" action="edit.php?action=wpcc_export_settings">
                                <?php wp_nonce_field("wpcc_export_settings"); ?>
                                <div class="wpcc-export-options">
                                    <label><input type="checkbox" name="export_network_settings" value="1" checked> 网络管理设置</label><br>
                                    <label><input type="checkbox" name="export_basic_settings" value="1" checked> 基础设置</label><br>
                                    <label><input type="checkbox" name="export_controlled_options" value="1" checked> 网络控制选项</label>
                                </div>
                                <p>
                                    <button type="submit" class="button button-primary">导出设置</button>
                                </p>
                            </form>
                        </div>

                        <div class="wpcc-import-section">
                            <h3><?php esc_html_e(
                                "导入设置",
                                "wp-chinese-converter",
                            ); ?></h3>
                            <p><?php esc_html_e(
                                "从JSON文件导入网络设置。",
                                "wp-chinese-converter",
                            ); ?><strong><?php esc_html_e(
    "注意：这将覆盖当前设置。",
    "wp-chinese-converter",
); ?></strong></p>
                            <form method="post" action="edit.php?action=wpcc_import_settings" enctype="multipart/form-data">
                                <?php wp_nonce_field("wpcc_import_settings"); ?>
                                <table class="form-table">
                                    <tr>
                                        <th>选择文件</th>
                                        <td>
                                            <input type="file" name="import_file" accept=".json" required>
                                            <p class="description">请选择之前导出的JSON设置文件</p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>导入选项</th>
                                        <td>
                                            <label><input type="checkbox" name="import_network_settings" value="1" checked> 网络管理设置</label><br>
                                            <label><input type="checkbox" name="import_basic_settings" value="1" checked> 基础设置</label><br>
                                            <label><input type="checkbox" name="import_controlled_options" value="1" checked> 网络控制选项</label><br>
                                            <label><input type="checkbox" name="apply_to_existing_sites" value="1"> 应用到现有站点</label>
                                            <p class="description">勾选后将把导入的设置应用到所有现有站点</p>
                                        </td>
                                    </tr>
                                </table>
                                <p>
                                    <button type="submit" class="button button-primary" onclick="return confirm('确定要导入设置吗？这将覆盖当前配置。')">导入设置</button>
                                </p>
                            </form>
                        </div>


                    </div>
                </div>

        <?php
    }

    private static function render_page_assets()
    {
        ?>
                <div class="wpcc-clearfix" style="clear: both;"></div>
                </div>
            </div>
        </div>

        <style>
            /* Keep WP admin footer at the bottom on this page (no overlay) */
            body.network-admin.settings_page_wpcc-network #wpfooter {
                position: static !important;
                left: auto !important;
                bottom: auto !important;
                right: auto !important;
                width: auto !important;
            }
            body.network-admin.settings_page_wpcc-network #wpbody-content {
                padding-bottom: 0 !important;
            }

            /* Ensure admin footer stays below our content on this page */
            .wpcc-settings:after,
            .wpcc-card:after {
                content: "";
                display: block;
                clear: both;
            }

            .wpcc-card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                margin-top: 20px;
                padding: 20px;
                box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
            }

            .wpcc-sync-tabs {
                display: flex;
                flex-wrap: wrap;
                gap: 5px;
                border-bottom: 1px solid #c3c4c7;
                margin-bottom: 20px;
            }

            .wpcc-section-desc {
                color: #666;
                margin-bottom: 20px;
                font-size: 14px;
            }

            .network-control-options {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 15px;
                margin: 15px 0;
            }

            .option-group {
                padding: 30px;
                border-radius: 6px;
                background: #fafafa;
            }

            .option-group h4 {
                margin-top: 0;
                margin-bottom: 10px;
                padding-bottom: 5px;
                color: #1d2327;
                font-size: 14px;
                font-weight: 600;
                border-bottom: 1px solid #eee;
            }

            .group-description {
                margin: 0 0 12px 0;
                font-size: 12px;
                color: #646970;
                font-style: italic;
            }

            .wpcc-checkbox {
                display: block;
                margin-bottom: 10px;
                padding: 2px 0;
            }

            .wpcc-checkbox-label {
                margin-left: 8px;
                font-size: 13px;
                color: #1d2327;
            }

            .wpcc-info-box {
                border-radius: 4px;
                padding: 12px;
                margin-bottom: 15px;
                border-left: 4px solid #2271b1;
            }

            .wpcc-import-export-wrapper {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 20px;
                margin-top: 20px;
            }

            .wpcc-export-section,
            .wpcc-import-section {
                border: 1px solid #e0e0e0;
                padding: 20px;
                border-radius: 6px;
                background: #fafafa;
            }

            .wpcc-export-section h3,
            .wpcc-import-section h3 {
                margin-top: 0;
                margin-bottom: 15px;
                color: #1d2327;
                font-weight: 600;
            }
        </style>

        <script>
            jQuery(document).ready(function($) {
                $('.wpcc-tab').click(function() {
                    var tab = $(this).data('tab');
                    $('.wpcc-tab').removeClass('active');
                    $(this).addClass('active');
                    $('.wpcc-section').hide();
                    $('#wpcc-section-' + tab).show();

                    var url = new URL(window.location);
                    url.searchParams.set('tab', tab);
                    window.history.pushState({}, '', url);
                });

                $('#select-all-options').click(function() {
                    $('input[name="wpcc_network_controlled_options[]"]').prop('checked', true);
                });

                $('#deselect-all-options').click(function() {
                    $('input[name="wpcc_network_controlled_options[]"]').prop('checked', false);
                });

                $('#reset-default-options').click(function() {
                    $('input[name="wpcc_network_controlled_options[]"]').prop('checked', false);
                    $('input[value="wpcc_engine"], input[value="wpcc_used_langs"], input[value="wpcc_search_conversion"]').prop('checked', true);
                });

                $('#preview-control-effect').click(function() {
                    var controlledOptions = [];
                    $('input[name="wpcc_network_controlled_options[]"]:checked').each(function() {
                        controlledOptions.push($(this).val());
                    });

                    var previewContent = '<h5>被网络控制的选项：</h5>';
                    if (controlledOptions.length === 0) {
                        previewContent += '<p style="color: #666;">没有选择任何控制选项，子站点可以自由修改所有设置。</p>';
                    } else {
                        previewContent += '<ul style="margin: 10px 0; padding-left: 20px;">';
                        controlledOptions.forEach(function(option) {
                            var optionText = $('input[value="' + option + '"]').siblings('.wpcc-checkbox-label').text();
                            previewContent += '<li style="margin-bottom: 5px; color: #d63638;"><strong>' + optionText + '</strong> - 将在子站点显示为禁用状态</li>';
                        });
                        previewContent += '</ul>';
                        previewContent += '<p style="color: #0073aa; font-weight: 500;">✓ 子站点管理员将看到这些选项被禁用，并显示"由网络管理员控制"的提示。</p>';
                    }

                    $('#preview-content').html(previewContent);
                    $('#control-preview').slideDown();
                });

                // 联动：显示更多语言 开关控制扩展语言模块显示
                function toggleExtendedLanguages() {
                    var enabled = $('#wpcc_default_enable_extended_langs').is(':checked');
                    $('.wpcc-extended-languages').toggle(enabled);
                }
                $('#wpcc_default_enable_extended_langs').on('change', toggleExtendedLanguages);
                toggleExtendedLanguages();

                // 回滚：不在网络 UI 上根据引擎禁用语言，改由管理员自主勾选

                // 联动：发表时转换 -> 目标语言显示/隐藏
                function toggleNetPostConv() {
                    var enabled = $('input[name="wpcc_default_enable_post_conversion"]').is(':checked');
                    $('#wpcc-network-post-conv-options').toggle(enabled);
                }
                $('input[name="wpcc_default_enable_post_conversion"]').on('change', toggleNetPostConv);
                toggleNetPostConv();

                // 联动：x-default 标签 -> 默认语言行显示/隐藏
                function toggleNetXDefault() {
                    var enabled = $('input[name="wpcc_default_enable_hreflang_x_default"]').is(':checked');
                    $('#wpcc-network-x-default-options').toggle(enabled);
                }
                $('input[name="wpcc_default_enable_hreflang_x_default"]').on('change', toggleNetXDefault);
                toggleNetXDefault();

            });
        </script>
<?php
    }
}
