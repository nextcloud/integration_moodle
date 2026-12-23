<?php

namespace OCA\Moodle\Settings;

use OCA\Moodle\AppInfo\Application;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Services\IInitialState;
use OCP\Config\IUserConfig;
use OCP\Security\ICrypto;
use OCP\Settings\ISettings;

class Personal implements ISettings {

	public function __construct(
		private IAppConfig $appConfig,
		private IUserConfig $userConfig,
		private IInitialState $initialStateService,
		private ICrypto $crypto,
		private ?string $userId,
	) {
	}

	/**
	 * @return TemplateResponse
	 */
	public function getForm(): TemplateResponse {
		$token = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'token');
		$url = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'url');
		$searchCoursesEnabled = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'search_courses_enabled', '0');
		$searchModulesEnabled = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'search_modules_enabled', '0');
		$searchUpcomingEnabled = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'search_upcoming_enabled', '0');
		$userName = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'user_name');
		$checkSsl = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'check_ssl', '1') === '1';

		$searchDisabled = $this->appConfig->getAppValueString('search_disabled', '0', lazy: true) === '1';

		$userConfig = [
			'token' => $token,
			'url' => $url,
			'search_courses_enabled' => ($searchCoursesEnabled === '1'),
			'search_modules_enabled' => ($searchModulesEnabled === '1'),
			'search_upcoming_enabled' => ($searchUpcomingEnabled === '1'),
			'user_name' => $userName,
			'check_ssl' => $checkSsl,
			'search_disabled' => $searchDisabled,
		];
		$this->initialStateService->provideInitialState('user-config', $userConfig);
		return new TemplateResponse(Application::APP_ID, 'personalSettings');
	}

	public function getSection(): string {
		return 'connected-accounts';
	}

	public function getPriority(): int {
		return 10;
	}
}
