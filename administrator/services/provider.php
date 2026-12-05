<?php

defined('_JEXEC') or die;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use SMC\Component\Arbeitsstunden\Administrator\Extension\ArbeitsstundenComponent;

return new class implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->registerServiceProvider(new MVCFactory('\\SMC\\Component\\Arbeitsstunden'));
		$container->registerServiceProvider(new ComponentDispatcherFactory('\\SMC\\Component\\Arbeitsstunden'));
		$container->set(
			ComponentInterface::class,
			static function (Container $container) {
				$component = new ArbeitsstundenComponent($container->get(ComponentDispatcherFactoryInterface::class));
				$component->setMVCFactory($container->get(MVCFactoryInterface::class));

				return $component;
			}
		);
	}
};
