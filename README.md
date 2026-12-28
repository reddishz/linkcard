# linkcard

Joomla 链接卡片扩展。

为文章页和首页输出 Open Graph、Twitter Cards 和 JSON-LD，便于第三方站点生成链接预览。

![链接卡片示意图：没有标记、小图卡片、大图卡片](assets/card-preview.png)

产品页：[以设计为边界，代码靠 AI：两个 Joomla 插件的实战案例](https://srs.pub/case/design-centric-ai-coding.html)

## 安装

1. 在 Joomla 5.4 后台打开 **系统 → 安装 → 扩展**，两种方式任选：
   - **从网址安装**：切换到 **Install from URL**，填入下面的地址并安装。

     ```text
     https://github.com/reddishz/linkcard/releases/latest/download/pkg_linkcard.zip
     ```

   - **上传安装包**：下载 [pkg_linkcard.zip](https://github.com/reddishz/linkcard/releases/latest/download/pkg_linkcard.zip)，再切换到 **Upload Package File** 上传安装。

   以上地址始终指向最新正式版。
2. 启用 **System - Link Card**。
3. 若要由本扩展写出 JSON-LD，请关闭 **System - Schema.org**。
4. 若页面已有其他来源的 Open Graph，请关闭对方，避免重复标记。

安装后，站点会记住本产品的更新通道。之后可在 **系统 → 更新 → 扩展** 中检查并安装新版本。变更说明见 [CHANGELOG.md](CHANGELOG.md)。

## 使用

![插件设置示意图：默认大图、默认小图和卡片样式](assets/settings.png)

- 文章页输出标题、摘要、作者、日期和规范链接；有图时输出封面。
- 首页输出标题、摘要和规范链接；作者和日期有可用值时一并输出。
- 封面优先使用页面图。文章页先取全文图，没有时取简介图。可在插件参数中分别设置默认大图（建议 1200×630 像素）和默认小图（建议不小于 144×144 像素的方图），两者均可留空。页面图和默认图都没有时，不输出图片元素。
- 卡片样式可选自动、优先大图或优先小图，默认为自动：优先使用大图卡片，页面图小于 300×157 像素或只设置了默认小图时使用小图卡片。最终展示由第三方站点决定。
- 插件参数可分别开关文章页、首页、Open Graph、Twitter Cards、JSON-LD、缺图默认图和冲突提示。默认全部启用。

问题反馈：[Issues](https://github.com/reddishz/linkcard/issues)

许可证：[GPL-2.0-or-later](LICENSE)
