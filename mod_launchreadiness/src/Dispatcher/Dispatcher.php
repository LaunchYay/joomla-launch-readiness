<?php

/**
 * @package     Launch Readiness
 * @copyright   (C) 2026 LaunchYay <https://launchyay.com>
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace LaunchYay\Module\LaunchReadiness\Administrator\Dispatcher;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData()
    {
        $app = $this->getApplication();

        // it names settings of the whole site, so it is for those who may change them
        if (!$app->getIdentity() || !$app->getIdentity()->authorise('core.admin')) {
            return false;
        }

        $data          = parent::getLayoutData();
        $data['found'] = $this->getHelperFactory()->getHelper('ReadinessHelper')->check($data['params'], $app);

        return $data;
    }
}
