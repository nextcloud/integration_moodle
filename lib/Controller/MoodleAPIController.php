<?php

namespace OCA\Moodle\Controller;

use OCA\Moodle\AppInfo\Application;
use OCA\Moodle\Service\MoodleAPIService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\FrontpageRoute;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataDisplayResponse;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\Response;
use OCP\Config\IUserConfig;
use OCP\IRequest;

class MoodleAPIController extends Controller {
	/**
	 * @var string
	 */
	private $accessToken;
	/**
	 * @var string
	 */
	private $moodleUrl;
	/**
	 * @var bool
	 */
	private $checkSsl;

	public function __construct(
		string $appName,
		IRequest $request,
		private IUserConfig $userConfig,
		private MoodleAPIService $moodleAPIService,
		private ?string $userId,
	) {
		parent::__construct($appName, $request);
		$this->accessToken = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'token');
		$this->moodleUrl = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'url');
		$this->checkSsl = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'check_ssl', '1') === '1';
	}

	/**
	 * get notification list
	 *
	 * @return DataResponse
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/url')]
	public function getMoodleUrl(): DataResponse {
		return new DataResponse($this->userConfig->getValueString($this->userId, Application::APP_ID, 'url'));
	}

	/**
	 * authenticate and get access token
	 *
	 * @param string $login
	 * @param string $password
	 * @return Response
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'POST', url: '/get-token')]
	public function getToken(string $login, string $password): Response {
		if ($this->userId === null) {
			return new Response(Http::STATUS_BAD_REQUEST);
		}
		$moodleUrl = $this->userConfig->getValueString($this->userId, Application::APP_ID, 'url');
		$result = $this->moodleAPIService->getToken($this->moodleUrl, $login, $password, $this->checkSsl);
		if (!isset($result['error'])) {
			// we save the client ID and secret and give the client ID back to the UI
			$this->userConfig->setValueString($this->userId, Application::APP_ID, 'token', $result['token']);
			$this->userConfig->setValueString($this->userId, Application::APP_ID, 'privatetoken', $result['privatetoken'] ?? '');
			// get user info
			$chosenName = $login;
			$params = [
				'wstoken' => $result['token'],
				'wsfunction' => 'core_user_get_users_by_field',
				'moodlewsrestformat' => 'json',
				'field' => 'username',
				'values' => [$login],
			];
			$info = $this->moodleAPIService->request($this->moodleUrl, 'webservice/rest/server.php', $this->checkSsl, $params);
			if (!isset($info['error']) && count($info) > 0) {
				$fullName = $info[0]['fullname'];
				$chosenName = $fullName ?: $login;
				$this->userConfig->setValueString($this->userId, Application::APP_ID, 'user_name', $chosenName);
			}
			$data = [
				'user_name' => $chosenName,
			];
			$response = new DataResponse($data);
		} else {
			$response = new DataResponse($result, 401);
		}
		return $response;
	}

	/**
	 * get moodle user avatar
	 *
	 * @param string $url
	 * @return DataDisplayResponse
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	#[FrontpageRoute(verb: 'GET', url: '/avatar')]
	public function getMoodleAvatar(string $url): DataDisplayResponse {
		$content = $this->moodleAPIService->getMoodleAvatar($url, $this->checkSsl);
		//return new DataResponse($content);
		$response = new DataDisplayResponse($content);
		$response->cacheFor(60 * 60 * 24);
		return $response;
	}

	/**
	 * get notification list
	 *
	 * @param ?int $recentSince
	 * @return DataResponse
	 */
	#[NoAdminRequired]
	#[FrontpageRoute(verb: 'GET', url: '/notifications')]
	public function getNotifications(?int $recentSince = null): DataResponse {
		if ($this->accessToken === '') {
			return new DataResponse(['error' => 'no-token'], 400);
		}
		$result = $this->moodleAPIService->getNotifications($this->moodleUrl, $this->accessToken, $this->checkSsl, $recentSince);
		if (!isset($result['error'])) {
			$response = new DataResponse($result);
		} else {
			$response = new DataResponse($result, 401);
		}
		return $response;
	}

}
