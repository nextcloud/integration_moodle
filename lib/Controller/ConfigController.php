<?php

namespace OCA\Moodle\Controller;

use OCA\Moodle\AppInfo\Application;
use OCA\Moodle\Service\UtilsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\Config\IUserConfig;
use OCP\IAppConfig;
use OCP\IRequest;

class ConfigController extends Controller {

	public function __construct(
		string $appName,
		IRequest $request,
		private IAppConfig $appConfig,
		private IUserConfig $userConfig,
		private UtilsService $utilsService,
		private ?string $userId,
	) {
		parent::__construct($appName, $request);
	}

	/**
	 * set config values
	 *
	 * @param array $values
	 * @return Response
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'PUT', url: '/config')]
	public function setConfig(array $values): Response {
		if ($this->userId === null) {
			return new Response(Http::STATUS_BAD_REQUEST);
		}
		foreach ($values as $key => $value) {
			if ($key == 'token') {
				$this->utilsService->setEncryptedUserValue($this->userId, $key, $value);
			} else {
				$this->userConfig->setValueString($this->userId, Application::APP_ID, $key, $value);
			}

		}
		if (isset($values['token']) && $values['token'] === '') {
			$this->userConfig->deleteUserConfig($this->userId, Application::APP_ID, 'token');
			$this->userConfig->deleteUserConfig($this->userId, Application::APP_ID, 'user_name');
			$this->userConfig->deleteUserConfig($this->userId, Application::APP_ID, 'privatetoken');
		}
		return new DataResponse(1);
	}

	/**
	 * set admin config values
	 *
	 * @param array $values
	 * @return DataResponse
	 */
	#[FrontpageRoute(verb: 'PUT', url: '/admin-config')]
	public function setAdminConfig(array $values): DataResponse {
		foreach ($values as $key => $value) {
			$this->appConfig->setValueString(Application::APP_ID, $key, $value, lazy: true);
		}
		return new DataResponse(1);
	}
}
