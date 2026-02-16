<?php

namespace Helmich\TYPO3ContainerInit\Service;

use Doctrine\DBAL\DriverManager;
use TYPO3\CMS\Core\Database\ConnectionPool;

class DatabaseInitialization
{
	public function isDatabaseAlreadySetUp(): bool
	{
		$connectionParams = $GLOBALS['TYPO3_CONF_VARS']['DB']['Connections'][ConnectionPool::DEFAULT_CONNECTION_NAME];
		if ($connectionParams === null) {
			return false;
		}

		$connection = DriverManager::getConnection($connectionParams);

		try {
			$tableNames = $connection->createSchemaManager()->listTableNames();
			if (count($tableNames) === 0) {
				return false;
			}

			return true;
		} finally {
			$connection->close();
		}
	}
}