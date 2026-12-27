<?php

namespace Joomla\Plugin\System\Linkcard\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Application\AfterRouteEvent;
use Joomla\CMS\Event\Application\BeforeCompileHeadEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Plugin\System\Linkcard\Helper\CardHelper;

final class Linkcard extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return [
            'onAfterRoute' => 'onAfterRoute',
            'onBeforeCompileHead' => 'onBeforeCompileHead',
        ];
    }

    public function onAfterRoute(AfterRouteEvent $event): void
    {
        $app = $event->getApplication();

        if (!$app->isClient('administrator')) {
            return;
        }

        $helper = $this->helper();

        if (!$helper->enabled('enable_conflict')) {
            return;
        }

        $app->getLanguage()->load('plg_system_linkcard', JPATH_ADMINISTRATOR);

        if ($helper->schemaEnabled() && $helper->enabled('enable_jsonld')) {
            $app->enqueueMessage(Text::_('PLG_SYSTEM_LINKCARD_CONFLICT_SCHEMA'), 'warning');
        }
    }

    public function onBeforeCompileHead(BeforeCompileHeadEvent $event): void
    {
        $app = $event->getApplication();

        if (!$app->isClient('site') || $app->get('offline')) {
            return;
        }

        $document = $event->getDocument();

        if (!($document instanceof HtmlDocument) || $document->getType() !== 'html') {
            return;
        }

        $helper = $this->helper();
        $kind = $helper->pageKind();

        if ($kind === null) {
            return;
        }

        $fields = $helper->fields($kind);
        $head = $document->getHeadData();
        $hasOg = $helper->headHasOpenGraph($head);

        if ($helper->enabled('enable_og')) {
            if ($hasOg) {
                if ($helper->enabled('enable_conflict') && $app->getIdentity()?->authorise('core.admin')) {
                    $app->getLanguage()->load('plg_system_linkcard', JPATH_ADMINISTRATOR);
                    $app->enqueueMessage(Text::_('PLG_SYSTEM_LINKCARD_CONFLICT_OG'), 'warning');
                }
            } else {
                foreach ($helper->openGraphTags($fields) as $tag) {
                    $document->addCustomTag($tag);
                }
            }
        }

        if ($helper->enabled('enable_twitter')) {
            foreach ($helper->twitterTags($fields) as $tag) {
                $document->addCustomTag($tag);
            }
        }

        if ($helper->enabled('enable_jsonld') && !$helper->schemaEnabled()) {
            $document->addCustomTag($helper->jsonLd($kind, $fields));
        }
    }

    private function helper(): CardHelper
    {
        return new CardHelper($this->getDatabase(), $this->getApplication(), $this->params);
    }
}
