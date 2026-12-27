# linkcard

Joomla 链接卡片扩展。

为文章页和首页输出 Open Graph、Twitter Cards 和 JSON-LD，便于第三方站点生成链接预览。

## 安装

1. 在 Joomla 后台安装本产品的安装包。
2. 启用 **System - Link Card**。
3. 若要由本扩展写出 JSON-LD，请关闭 **System - Schema.org**。
4. 若页面已有其他来源的 Open Graph，请关闭对方，避免重复标记。

## 使用

- 文章页输出标题、摘要、作者、日期和规范链接；有图时输出封面。
- 首页输出标题、摘要和规范链接；作者和日期有可用值时一并输出。
- 封面优先使用页面图。可在插件参数中设置可选默认图。页面图和默认图都没有时，不输出图片元素。
- 插件参数可分别开关文章页、首页、Open Graph、Twitter Cards、JSON-LD、缺图默认图和冲突提示。默认全部启用。

许可证：GPL-2.0-or-later。
