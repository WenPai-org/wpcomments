<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".wordpress-org/og-1200x630-dark.png">
    <source media="(prefers-color-scheme: light)" srcset=".wordpress-org/og-1200x630.png">
    <img alt="文派品注（WPComments）" src=".wordpress-org/og-1200x630.png" width="100%">
  </picture>
</p>

# 文派品注（WPComments）

模块化 WordPress 评论治理与审核增强插件。管理员可按需一键关闭全站评论，或组合启用常用快捷回复、评论字数限制、私密评论、评论置顶、角色徽章、评论举报、邮件订阅提醒与待审批量清理等模块。

## 核心能力

- **按需模块化开关**：所有增强模块默认按需开启，不启用时不额外挂载前台脚本或数据库查询。
- **多站点网络治理**：支持 WordPress 多站点网络统一配置、策略下发与子站覆盖管理。
- **审核效率增强**：内置常用审核回复模板、评论举报记录表与待审评论清理工具。
- **生态协同**：与文派叶子、文派头像及文派验证协同工作，支持白标模式自动隐藏官方外链。

## 相关链接

- 产品主页：https://wpcy.com/comments
- 使用文档：https://wpcy.com/document
- 社区支持：https://meta.cyberforums.com/c/wenpai-org/2

## 本地验证

```bash
bash scripts/gate.sh verify-all
```
