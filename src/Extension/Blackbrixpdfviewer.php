<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace BlackBrix\Plugin\Content\Blackbrixpdfviewer\Extension;
defined('_JEXEC') or die;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\Event\SubscriberInterface;
final class Blackbrixpdfviewer extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array { return ['onContentPrepare' => 'prepare']; }
    public function prepare(ContentPrepareEvent $event): void
    {
        if (!$this->getApplication()->isClient('site')) return;
        $item = $event->getItem();
        if (!isset($item->text) || !is_string($item->text) || stripos($item->text, '{pdf-') === false) return;
        $item->text = Renderer::render($item->text, Uri::root(true), trim((string)$this->params->get('directory','media/pdfjs/')), (bool)$this->params->get('lazy',1), (bool)$this->params->get('debug',0), (bool)$this->params->get('newtab',1));
    }
}
