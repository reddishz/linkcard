# linkcard

Link cards for Joomla.

Article pages and the home page publish Open Graph, Twitter Cards and JSON-LD, so other sites can show a link preview.

![Before: a chat message is only a long address. After: the same link shows a cover, title and summary.](assets/card-compare-en.png)

Product page: [以设计为边界，代码靠 AI：两个 Joomla 插件的实战案例](https://srs.pub/case/design-centric-ai-coding.html)

## Install

1. In the Joomla 5.4 administrator, open **System → Install → Extensions**. Use either method:
   - **Install from URL**: switch to **Install from URL**, paste the address below, and install.

     ```text
     https://github.com/reddishz/linkcard/releases/latest/download/pkg_linkcard.zip
     ```

   - **Upload the package**: download [pkg_linkcard.zip](https://github.com/reddishz/linkcard/releases/latest/download/pkg_linkcard.zip), switch to **Upload Package File**, and upload it.

   Both addresses always point to the latest stable release.
2. Enable **System - Link Card**.
3. To let this extension write JSON-LD, disable **System - Schema.org**.
4. If the page already has Open Graph from another source, disable that source so the tags are not duplicated.

After installation, the site remembers this product's update channel. Later versions can be checked and installed under **System → Update → Extensions**. See [CHANGELOG.md](CHANGELOG.md).

## Use

![Plugin settings: default large image, default small image, and card style.](assets/settings-en.png)

- Article pages publish the title, summary, author, date and canonical link, and the cover when there is an image.
- The home page publishes the title, summary and canonical link. Author and date are included when a value is available.
- The cover prefers the page image. On an article page that is the full-article image, or the intro image if there is no full-article image. The plugin can set a default large image (suggested 1200×630 pixels) and a default small image (suggested square image of at least 144×144 pixels). Either may be left empty. If there is no page image and no default image, no image tag is published.
- Card style can be Automatic, Prefer large, or Prefer small. The default is Automatic: a large card is preferred, and a small card is used when the page image is smaller than 300×157 pixels or only the default small image is set. The receiving site decides the final display.
- Article pages, the home page, Open Graph, Twitter Cards, JSON-LD, the missing-image default, and the duplicate-output warning can each be switched off. All are on by default.

Issues: [Issues](https://github.com/reddishz/linkcard/issues)

License: [GPL-2.0-or-later](LICENSE)

---

# linkcard

Joomla 链接卡片扩展。

为文章页和首页输出 Open Graph、Twitter Cards 和 JSON-LD，便于第三方站点生成链接预览。

![之前：聊天里只有一长串地址。之后：同一个链接带上封面、标题和摘要。](assets/card-compare.png)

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
