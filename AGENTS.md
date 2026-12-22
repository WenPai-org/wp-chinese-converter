# 文派译词（WP Chinese Converter）代理执行契约

- 仓元真源：`wenpai-plugin.json`（`slug=wp-chinese-converter` / `channel=wenpai` / `multisite_profile=M1`）
- 品牌与文档链接：插件内所有面向用户的文档与帮助链接统一指向 `https://wpcy.com/document`（写作源在 `docs.cocobook.com`，经 `wpdocs` 渲染至 `wpcy.com`）；产品主页为 `https://wpcy.com/chinese-converter`。
- 统一验证入口：
  - `bash scripts/gate.sh lint`
  - `bash scripts/gate.sh test`
  - `bash scripts/gate.sh package`
  - `bash scripts/gate.sh verify-all`
- 结构与工程红线：
  - 新增或重构业务 PHP 文件保持单文件 `<=500L`。
  - 严禁修改 `lib/wenpai-admin-ui/`，保持 `VENDOR_MANIFEST.sha256` 校验 100% 完整。
  - 严禁暂存开发期 `node_modules/`、`.codegraph/`、`build/`、`dist/`、`__pycache__/` 或非运行时开发依赖。
  - 严禁在渲染钩子发起同步外部 HTTP 请求；多站点配置读写遵循 `MultisiteOptionStore`。
- 仓库专项红线：严禁修改静态繁简转换词表 `ZhConversion.php` 与第三方解析库 `simple_html_dom.php`。
