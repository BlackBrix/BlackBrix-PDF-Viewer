<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('_JEXEC') or die;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use BlackBrix\Plugin\Content\Blackbrixpdfviewer\Extension\Blackbrixpdfviewer;
return new class implements ServiceProviderInterface {
    public function register(Container $container): void {
        $container->set(PluginInterface::class, static function (Container $container): PluginInterface {
            $plugin = new Blackbrixpdfviewer((array) PluginHelper::getPlugin('content', 'blackbrixpdfviewer'));
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
