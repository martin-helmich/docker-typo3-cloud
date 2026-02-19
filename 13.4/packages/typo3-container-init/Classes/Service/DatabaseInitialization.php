<?php

namespace Helmich\TYPO3ContainerInit\Service;

use Doctrine\DBAL\DriverManager;
use Helmich\TYPO3ContainerInit\DTO\SetupParameters;
use TYPO3\CMS\Core\Database\ConnectionPool;

class DatabaseInitialization
{
	public function isDatabaseAlreadySetUp(SetupParameters $params): bool
	{
		$connectionParams = $params->buildDatabaseConnectionParams();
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