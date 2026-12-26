<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace BlackBrix\Plugin\Content\Blackbrixpdfviewer\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;

final class Blackbrixpdfviewer extends CMSPlugin implements SubscriberInterface
{
    private const VIEWS = [
        'com_content.article'  => 'article',
        'com_content.category' => 'category',
        'com_content.featured' => 'featured',
        'com_content.archive'  => 'archive',
    ];

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'prepare'];
    }

    public function prepare(ContentPrepareEvent $event): void
    {
        $app = $this->getApplication();
        $view = self::VIEWS[$event->getContext()] ?? null;
        if ($view === null || !$app->isClient('site')) {
            return;
        }

        // Category descriptions share the blog context but have no article introtext.
        $item = $event->getItem();
        if (!isset($item->id, $item->catid, $item->introtext, $item->text)
            || !is_string($item->text) || stripos($item->text, '{pdf-') === false) {
            return;
        }

        $input = $app->getInput();
        if ($input->getCmd('option') !== 'com_content' || $input->getCmd('view') !== $view) {
            return;
        }

        // mod_articles can also send com_content.article. The core single-article
        // view sets readmore_link before dispatch, even with no read-more break.
        if ($view === 'article' && ((int) $item->id !== $input->getInt('id') || !isset($item->readmore_link))) {
            return;
        }

        $item->text = Renderer::render(
            $item->text,
            Uri::root(true),
            trim((string) $this->params->get('directory', 'media/pdfjs/')),
            (bool) $this->params->get('lazy', 1),
            (bool) $this->params->get('debug', 0),
            (bool) $this->params->get('newtab', 1)
        );
    }
}
