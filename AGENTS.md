# 文派品注（WPComments）代理执行契约

- 仓元唯一真源：`wenpai-plugin.json`（`slug=wpcomments` / `channel=wenpai` / `multisite_profile=M1`）。
- 品牌与文档链接：插件内所有文档与帮助入口统一指向 `https://wpcy.com/document`（文档写作源位于 `docs.cocobook.com`，经 `wpdocs` 渲染至 `wpcy.com`）。
- 统一验证入口（修改代码、配置或打包规则后必须执行并通过）：
  - `bash scripts/gate.sh lint`
  - `bash scripts/gate.sh test`
  - `bash scripts/gate.sh package`
  - `bash scripts/gate.sh verify-all`
- 通用工程红线：
  - 单业务 PHP 文件行数保持 `<=500L`，超出时按职责拆分为独立类或 Trait。
  - 严禁修改 `lib/wenpai-admin-ui/` 目录内任何文件，保持 `VENDOR_MANIFEST.sha256` 校验完好。
  - 严禁提交 `vendor/`、`node_modules/`、`.codegraph/`、`build/`（临时构建产物）或 `__pycache__/`。
  - 严禁在前台或后台渲染钩子中发起同步阻塞外部 HTTP 请求；多站点配置读写遵循 M1 全网统筹与子站覆盖边界。
- 本仓专属红线：
  - 设置与网络设置 Trait 单文件保持 `<=500L`，新增或拆分业务 PHP 文件时必须同步更新 `tests/release-phpcs-files.txt`。
  - 发版候选包仅允许携带运行时目录与文件，严禁混入开发配置或测试脚本。
