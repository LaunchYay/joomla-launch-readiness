<?php

/**
 * @package     Launch Readiness
 * @copyright   (C) 2026 LaunchYay <https://launchyay.com>
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\Service\Provider\HelperFactory;
use Joomla\CMS\Extension\Service\Provider\Module;
use Joomla\CMS\Extension\Service\Provider\ModuleDispatcherFactory;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new ModuleDispatcherFactory('\\LaunchYay\\Module\\LaunchReadiness'));
        $container->registerServiceProvider(new HelperFactory('\\LaunchYay\\Module\\LaunchReadiness\\Administrator\\Helper'));
        $container->registerServiceProvider(new Module());
    }
};
