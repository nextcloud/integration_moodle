<?php

declare(strict_types=1);

namespace OCA\Moodle\AppInfo;

use OCA\Moodle\Dashboard\MoodleWidget;
use OCA\Moodle\Reference\MoodleCoursesReferenceProvider;
use OCA\Moodle\Reference\MoodleModulesReferenceProvider;
use OCA\Moodle\Reference\MoodleUpcomingReferenceProvider;
use OCA\Moodle\Search\MoodleSearchCoursesProvider;
use OCA\Moodle\Search\MoodleSearchModulesProvider;
use OCA\Moodle\Search\MoodleSearchUpcomingProvider;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Services\IAppConfig;

class Application extends App implements IBootstrap {
	public const APP_ID = 'integration_moodle';
	/**
	 * @var mixed
	 */
	private $appConfig;

	public function __construct() {
		parent::__construct(self::APP_ID);

		$container = $this->getContainer();
		$this->appConfig = $container->get(IAppConfig::class);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerDashboardWidget(MoodleWidget::class);

		if ($this->appConfig->getAppValueString('search_disabled', '0', lazy: true) === '0') {
			$context->registerSearchProvider(MoodleSearchCoursesProvider::class);
			$context->registerSearchProvider(MoodleSearchModulesProvider::class);
			$context->registerSearchProvider(MoodleSearchUpcomingProvider::class);

			$context->registerReferenceProvider(MoodleCoursesReferenceProvider::class);
			$context->registerReferenceProvider(MoodleModulesReferenceProvider::class);
			$context->registerReferenceProvider(MoodleUpcomingReferenceProvider::class);
		}
	}

	public function boot(IBootContext $context): void {
	}
}
