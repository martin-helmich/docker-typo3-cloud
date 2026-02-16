<?php

namespace Helmich\TYPO3ContainerInit\Controller;

use Helmich\TYPO3ContainerInit\Utility\MountPointUtility;
use TYPO3\CMS\Backend\Backend\Event\SystemInformationToolbarCollectorEvent;
use TYPO3\CMS\Backend\Backend\ToolbarItems\SystemInformationToolbarItem;
use TYPO3\CMS\Backend\Toolbar\InformationStatus;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;

class SystemInformationController
{

	#[AsEventListener('belog/show-latest-errors')]
	public function appendMessage(SystemInformationToolbarCollectorEvent $event): void
	{
		$toolbarItem = $event->getToolbarItem();

		$this->addSitesPathWarning($toolbarItem);
		$this->addSqlitePathWarning($toolbarItem);
	}

	private function addSitesPathWarning(SystemInformationToolbarItem $toolbarItem): void
	{
		$sitesPath = Environment::getConfigPath() . '/sites';

		if (!MountPointUtility::isMountedAsVolume($sitesPath)) {
			$toolbarItem->addSystemMessage(
				text: 'The "config/sites" directory is not mounted as a volume. Changes to site configuration will not persist across container restarts.',
				status: InformationStatus::WARNING,
			);
		}
	}

	private function addSqlitePathWarning(SystemInformationToolbarItem $toolbarItem): void
	{
		$connectionParams = $GLOBALS['TYPO3_CONF_VARS']['DB']['Connections'][ConnectionPool::DEFAULT_CONNECTION_NAME];
		if ($connectionParams['driver'] !== 'pdo_sqlite') {
			return;
		}

		$varPath    = Environment::getVarPath();
		$sqlitePath = $varPath . DIRECTORY_SEPARATOR . 'sqlite';

		if (!MountPointUtility::isMountedAsVolume($sqlitePath)) {
			$toolbarItem->addSystemMessage(
				text: 'The "var/sqlite" directory is not mounted as a volume. Changes to the SQLite database will not persist across container restarts.',
				status: InformationStatus::WARNING,
			);
		}
	}
}