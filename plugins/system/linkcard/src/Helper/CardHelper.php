<?php

namespace Joomla\Plugin\System\Linkcard\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

class CardHelper
{
    private const LARGE_MIN_WIDTH = 300;
    private const LARGE_MIN_HEIGHT = 157;

    public function __construct(
        private DatabaseInterface $db,
        private CMSApplicationInterface $app,
        private Registry $params
    ) {
    }

    public function enabled(string $name): bool
    {
        return (int) $this->params->get($name, 1) === 1;
    }

    public function pageKind(): ?string
    {
        $input = $this->app->getInput();
        $option = $input->getCmd('option');
        $view = $input->getCmd('view');

        if ($this->isHome() && $this->enabled('enable_home')) {
            return 'home';
        }

        if ($option === 'com_content' && $view === 'article') {
            return $this->enabled('enable_article') ? 'article' : null;
        }

        return null;
    }

    public function isHome(): bool
    {
        $menu = $this->app->getMenu();
        $active = $menu->getActive();
        $default = $menu->getDefault($this->app->getLanguage()->getTag()) ?: $menu->getDefault();

        if (!$active || !$default || (int) $active->id !== (int) $default->id) {
            return false;
        }

        $query = $default->query ?? [];
        $input = $this->app->getInput();
        $option = $input->getCmd('option', $query['option'] ?? '');
        $view = $input->getCmd('view', $query['view'] ?? '');
        $homeOption = $query['option'] ?? '';
        $homeView = $query['view'] ?? '';

        if ($option !== $homeOption || $view !== $homeView) {
            return false;
        }

        if ($homeView === 'article') {
            return (int) $input->getInt('id') === (int) ($query['id'] ?? 0);
        }

        return true;
    }

    public function schemaEnabled(): bool
    {
        return PluginHelper::isEnabled('system', 'schemaorg');
    }

    /**
     * @return  array<string, mixed>
     */
    public function fields(string $kind): array
    {
        $siteName = (string) $this->app->get('sitename');
        $siteDesc = (string) $this->app->get('MetaDesc');
        $pageImage = '';
        $fields = [
            'title' => $siteName,
            'description' => $siteDesc,
            'image' => '',
            'card' => 'summary',
            'author' => '',
            'published' => '',
            'modified' => '',
            'url' => $this->absolute(Uri::current()),
            'type' => $kind === 'article' ? 'article' : 'website',
            'site_name' => $siteName,
        ];

        if ($kind === 'article') {
            $article = $this->loadArticle((int) $this->app->getInput()->getInt('id'));

            if ($article) {
                $fields['title'] = (string) $article->title;
                $fields['description'] = $this->firstText([
                    (string) $article->metadesc,
                    $siteDesc,
                ]);
                $pageImage = $this->articleImage($article);
                $fields['author'] = $this->firstText([
                    (string) ($article->created_by_alias ?? ''),
                    (string) ($article->author ?? ''),
                ]);
                $fields['published'] = $this->isoDate((string) $article->publish_up ?: (string) $article->created);
                $fields['modified'] = $this->isoDate((string) $article->modified);
                $fields['url'] = $this->articleUrl($article);
            }
        } else {
            $menu = $this->app->getMenu()->getActive();
            $menuTitle = $menu ? (string) ($menu->title ?? '') : '';
            $menuDesc = $menu ? (string) $menu->getParams()->get('menu-meta_description', '') : '';
            $fields['title'] = $menuTitle !== '' ? $menuTitle : $siteName;
            $fields['description'] = $this->firstText([$menuDesc, $siteDesc]);
            $fields['url'] = $this->homeUrl();
        }

        [$fields['image'], $fields['card']] = $this->selectCover($pageImage);

        if ($fields['description'] === '') {
            $fields['description'] = $fields['title'];
        }

        return $fields;
    }

    /**
     * @param   array<string, mixed>  $fields
     */
    public function openGraphTags(array $fields): array
    {
        $tags = [
            $this->metaProperty('og:title', (string) $fields['title']),
            $this->metaProperty('og:type', (string) $fields['type']),
            $this->metaProperty('og:url', (string) $fields['url']),
            $this->metaProperty('og:description', (string) $fields['description']),
        ];

        if ($fields['image'] !== '') {
            $tags[] = $this->metaProperty('og:image', (string) $fields['image']);
        }

        if ($fields['author'] !== '') {
            $tags[] = $this->metaProperty('article:author', (string) $fields['author']);
        }

        if ($fields['published'] !== '') {
            $tags[] = $this->metaProperty('article:published_time', (string) $fields['published']);
        }

        if ($fields['modified'] !== '') {
            $tags[] = $this->metaProperty('article:modified_time', (string) $fields['modified']);
        }

        return $tags;
    }

    /**
     * @param   array<string, mixed>  $fields
     */
    public function twitterTags(array $fields): array
    {
        $tags = [
            $this->metaName('twitter:card', (string) $fields['card']),
            $this->metaName('twitter:title', (string) $fields['title']),
            $this->metaName('twitter:description', (string) $fields['description']),
        ];

        if ($fields['image'] !== '') {
            $tags[] = $this->metaName('twitter:image', (string) $fields['image']);
        }

        return $tags;
    }

    /**
     * @param   array<string, mixed>  $fields
     */
    public function jsonLd(string $kind, array $fields): string
    {
        $orgId = Uri::root() . '#organization';
        $siteId = Uri::root() . '#website';
        $pageId = $fields['url'] . '#webpage';
        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $orgId,
                'name' => $fields['site_name'],
                'url' => Uri::root(),
            ],
            [
                '@type' => 'WebSite',
                '@id' => $siteId,
                'name' => $fields['site_name'],
                'url' => Uri::root(),
                'publisher' => ['@id' => $orgId],
            ],
            [
                '@type' => 'WebPage',
                '@id' => $pageId,
                'name' => $fields['title'],
                'description' => $fields['description'],
                'url' => $fields['url'],
                'isPartOf' => ['@id' => $siteId],
            ],
        ];

        if ($fields['image'] !== '') {
            $graph[2]['image'] = $fields['image'];
        }

        if ($kind === 'article') {
            $article = [
                '@type' => 'Article',
                '@id' => $fields['url'] . '#article',
                'headline' => $fields['title'],
                'description' => $fields['description'],
                'url' => $fields['url'],
                'mainEntityOfPage' => ['@id' => $pageId],
                'publisher' => ['@id' => $orgId],
            ];

            if ($fields['author'] !== '') {
                $article['author'] = [
                    '@type' => 'Person',
                    'name' => $fields['author'],
                ];
            }

            if ($fields['published'] !== '') {
                $article['datePublished'] = $fields['published'];
            }

            if ($fields['modified'] !== '') {
                $article['dateModified'] = $fields['modified'];
            }

            if ($fields['image'] !== '') {
                $article['image'] = $fields['image'];
            }

            $graph[] = $article;
        }

        $payload = [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];

        return '<script type="application/ld+json">'
            . json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            . '</script>';
    }

    public function headHasOpenGraph(array $head): bool
    {
        $blob = json_encode($head);

        return \is_string($blob) && (bool) preg_match('/og:(title|type|url|image|description)/i', $blob);
    }

    private function loadArticle(int $id): ?object
    {
        if ($id < 1) {
            return null;
        }

        $query = $this->db->getQuery(true)
            ->select([
                $this->db->quoteName('c.id'),
                $this->db->quoteName('c.title'),
                $this->db->quoteName('c.alias'),
                $this->db->quoteName('c.introtext'),
                $this->db->quoteName('c.metadesc'),
                $this->db->quoteName('c.images'),
                $this->db->quoteName('c.created'),
                $this->db->quoteName('c.created_by_alias'),
                $this->db->quoteName('c.publish_up'),
                $this->db->quoteName('c.modified'),
                $this->db->quoteName('c.catid'),
                $this->db->quoteName('c.language'),
                $this->db->quoteName('u.name', 'author'),
            ])
            ->from($this->db->quoteName('#__content', 'c'))
            ->join('LEFT', $this->db->quoteName('#__users', 'u') . ' ON ' . $this->db->quoteName('u.id') . ' = ' . $this->db->quoteName('c.created_by'))
            ->where($this->db->quoteName('c.id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $row = $this->db->setQuery($query)->loadObject();

        if ($row) {
            $row->images = new Registry($row->images);
        }

        return $row ?: null;
    }

    /**
     * Choose the cover image and the matching Twitter card type.
     *
     * @return  array{0: string, 1: string}
     */
    private function selectCover(string $pageImage): array
    {
        $style = $this->cardStyle();

        if ($pageImage !== '') {
            $small = $style === 'small' || ($style === 'auto' && $this->isTooSmall($pageImage));

            return [$this->imageUrl($pageImage), $small ? 'summary' : 'summary_large_image'];
        }

        if (!$this->enabled('enable_default_image')) {
            return ['', 'summary'];
        }

        $large = trim((string) $this->params->get('default_image', ''));
        $small = trim((string) $this->params->get('default_image_small', ''));

        if ($style === 'small') {
            return [$this->imageUrl($small !== '' ? $small : $large), 'summary'];
        }

        if ($large !== '') {
            return [$this->imageUrl($large), 'summary_large_image'];
        }

        return [$this->imageUrl($small), 'summary'];
    }

    private function cardStyle(): string
    {
        $style = (string) $this->params->get('card_style', 'auto');

        return \in_array($style, ['auto', 'large', 'small'], true) ? $style : 'auto';
    }

    /**
     * An image whose size cannot be determined is not treated as too small.
     */
    private function isTooSmall(string $raw): bool
    {
        [$width, $height] = $this->imageSize($raw);

        return $width > 0 && $height > 0
            && ($width < self::LARGE_MIN_WIDTH || $height < self::LARGE_MIN_HEIGHT);
    }

    /**
     * Read the size from the local file, then from the media field data. Remote images are not fetched.
     *
     * @return  array{0: int, 1: int}
     */
    private function imageSize(string $raw): array
    {
        $file = $this->localFile($this->imageUrl($raw));
        $info = $file !== null ? @getimagesize($file) : false;

        if ($info && $info[0] > 0 && $info[1] > 0) {
            return [(int) $info[0], (int) $info[1]];
        }

        $attributes = HTMLHelper::_('cleanImageUrl', $raw)->attributes ?? [];

        return [(int) ($attributes['width'] ?? 0), (int) ($attributes['height'] ?? 0)];
    }

    private function localFile(string $url): ?string
    {
        $root = preg_replace('#^https?://#i', '', $this->siteRoot());
        $target = preg_replace('#^https?://#i', '', $url);

        if (stripos($target, $root) !== 0) {
            return null;
        }

        $path = preg_replace('/[?#].*$/s', '', substr($target, \strlen($root)));
        $base = realpath(JPATH_ROOT);

        foreach ([$path, rawurldecode($path)] as $candidate) {
            if ($candidate === '' || str_contains($candidate, "\0")) {
                continue;
            }

            $file = realpath(JPATH_ROOT . '/' . $candidate);

            if ($base !== false && $file !== false && is_file($file) && str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
                return $file;
            }
        }

        return null;
    }

    private function imageUrl(string $raw): string
    {
        if ($raw === '') {
            return '';
        }

        $clean = HTMLHelper::_('cleanImageUrl', $raw);

        return $this->absolute((string) ($clean->url ?? $raw));
    }

    private function articleImage(object $article): string
    {
        $intro = trim((string) $article->images->get('image_intro', ''));
        $full = trim((string) $article->images->get('image_fulltext', ''));

        return $intro !== '' ? $intro : $full;
    }

    private function articleUrl(object $article): string
    {
        $this->app->bootComponent('com_content');
        $route = RouteHelper::getArticleRoute(
            (int) $article->id . ':' . $article->alias,
            (int) $article->catid,
            $article->language
        );

        return Route::link('site', $route, false, Route::TLS_IGNORE, true);
    }

    private function homeUrl(): string
    {
        $menu = $this->app->getMenu()->getDefault($this->app->getLanguage()->getTag())
            ?: $this->app->getMenu()->getDefault();

        if ($menu) {
            return Route::link('site', 'index.php?Itemid=' . (int) $menu->id, false, Route::TLS_IGNORE, true);
        }

        return $this->siteRoot();
    }

    private function siteRoot(): string
    {
        return rtrim(Uri::root(), '/') . '/';
    }

    private function absolute(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }

        $path = ltrim($url, '/');

        if (str_starts_with($path, 'index.php/')) {
            $path = substr($path, 10);
        }

        return $this->siteRoot() . $path;
    }

    private function firstText(array $values): string
    {
        foreach ($values as $value) {
            $value = trim(html_entity_decode(strip_tags((string) $value), ENT_QUOTES, 'UTF-8'));

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function isoDate(string $value): string
    {
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return '';
        }

        try {
            return Factory::getDate($value)->toISO8601();
        } catch (\Throwable) {
            return '';
        }
    }

    private function metaProperty(string $property, string $content): string
    {
        return '<meta property="' . htmlspecialchars($property, ENT_QUOTES, 'UTF-8')
            . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '" />';
    }

    private function metaName(string $name, string $content): string
    {
        return '<meta name="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8')
            . '" content="' . htmlspecialchars($content, ENT_QUOTES, 'UTF-8') . '" />';
    }
}
