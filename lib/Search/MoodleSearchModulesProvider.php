<?php

declare(strict_types=1);

/**
 * @copyright Copyright (c) 2020, Julien Veyssier
 *
 * @author Julien Veyssier <eneiluj@posteo.net>
 *
 * @license AGPL-3.0
 *
 * This code is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License, version 3,
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License, version 3,
 * along with this program. If not, see <http://www.gnu.org/licenses/>
 *
 */

namespace OCA\Moodle\Search;

use OCA\Moodle\AppInfo\Application;
use OCA\Moodle\Service\MoodleAPIService;
use OCP\App\IAppManager;
use OCP\Config\IUserConfig;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\Search\IExternalProvider;
use OCP\Search\IProvider;
use OCP\Search\ISearchQuery;
use OCP\Search\SearchResult;

class MoodleSearchModulesProvider implements IProvider, IExternalProvider {

	/**
	 *
	 * @param IAppManager $appManager
	 * @param IL10N $l10n
	 * @param IUserConfig $userConfig
	 * @param IURLGenerator $urlGenerator
	 * @param MoodleAPIService $service
	 */
	public function __construct(
		private IAppManager $appManager,
		private IL10N $l10n,
		private IUserConfig $userConfig,
		private IURLGenerator $urlGenerator,
		private MoodleAPIService $service,
	) {
	}

	/**
	 * @inheritDoc
	 */
	public function getId(): string {
		return 'moodle-search-modules';
	}

	/**
	 * @inheritDoc
	 */
	public function getName(): string {
		return $this->l10n->t('Moodle course modules');
	}

	/**
	 * @inheritDoc
	 */
	public function getOrder(string $route, array $routeParameters): int {
		if (strpos($route, Application::APP_ID . '.') === 0) {
			// Active app, prefer Moodle results
			return -1;
		}

		return 20;
	}

	/**
	 * @inheritDoc
	 */
	public function search(IUser $user, ISearchQuery $query): SearchResult {
		if (!$this->appManager->isEnabledForUser(Application::APP_ID, $user)) {
			return SearchResult::complete($this->getName(), []);
		}

		$limit = $query->getLimit();
		$term = $query->getTerm();
		$offset = $query->getCursor();
		$offset = $offset ? intval($offset) : 0;

		$theme = $this->userConfig->getValueString($user->getUID(), 'accessibility', 'theme');
		$thumbnailUrl = ($theme === 'dark')
			? $this->urlGenerator->imagePath(Application::APP_ID, 'app.svg')
			: $this->urlGenerator->imagePath(Application::APP_ID, 'app-dark.svg');

		$moodleUrl = $this->userConfig->getValueString($user->getUID(), Application::APP_ID, 'url');
		$accessToken = $this->userConfig->getValueString($user->getUID(), Application::APP_ID, 'token');
		$checkSsl = $this->userConfig->getValueString($user->getUID(), Application::APP_ID, 'check_ssl', '1') === '1';
		$searchModulesEnabled = $this->userConfig->getValueString($user->getUID(), Application::APP_ID, 'search_modules_enabled', '0') === '1';
		if ($accessToken === '' || !$searchModulesEnabled) {
			return SearchResult::paginated($this->getName(), [], 0);
		}

		$searchResults = $this->service->searchModules($moodleUrl, $accessToken, $checkSsl, $term, $offset, $limit);
		if ($searchResults['error'] || $searchResults['exception']) {
			return SearchResult::paginated($this->getName(), [], 0);
		}

		$formattedResults = array_map(function (array $entry) use ($thumbnailUrl, $moodleUrl): MoodleSearchResultEntry {
			return new MoodleSearchResultEntry(
				$this->getThumbnailUrl($entry, $thumbnailUrl),
				$this->getMainText($entry),
				$this->getSubline($entry),
				$this->getLinkToMoodle($entry),
				'',
				false
			);
		}, $searchResults);

		return SearchResult::paginated(
			$this->getName(),
			$formattedResults,
			$offset + $limit
		);
	}

	/**
	 * @param array $entry
	 * @return string
	 */
	protected function getMainText(array $entry): string {
		return $entry['name'];
	}

	/**
	 * @param array $entry
	 * @return string
	 */
	protected function getSubline(array $entry): string {
		return $this->truncate($entry['course_name'], 10) . '/' . $entry['section_name'];
	}

	/**
	 * @param string $s
	 * @param int $len
	 * @return string
	 */
	private function truncate(string $s, int $len): string {
		return strlen($s) > $len
			? substr($s, 0, $len) . '…'
			: $s;
	}

	/**
	 * @param array $entry
	 * @return string
	 */
	protected function getLinkToMoodle(array $entry): string {
		return $entry['url'];
	}

	/**
	 * @param array $entry
	 * @param string $thumbnailUrl
	 * @return string
	 */
	protected function getThumbnailurl(array $entry, string $thumbnailUrl): string {
		return $thumbnailUrl;
		//		return $entry['modicon']
		//			? $this->urlGenerator->linkToRoute('integration_moodle.moodleAPI.getMoodleAvatar', []) . '?url=' . urlencode($entry['modicon'])
		//			: $thumbnailUrl;
	}

	public function isExternalProvider(): bool {
		return true;
	}
}
