<?php
/**
 * Copyright (C) 2016-2025  Martin Helmich <martin.helmich@typo3.org>
 *                           and contributors <https://github.com/martin-helmich/docker-typo3-cloudnative/graphs/contributors>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

namespace Helmich\TYPO3ContainerInit\Command;

use Doctrine\DBAL\DriverManager;
use Helmich\TYPO3ContainerInit\Service\DatabaseInitialization;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;

class SetupStatusCommand extends Command
{
	private DatabaseInitialization $databaseInitialization;

	public function __construct(DatabaseInitialization $databaseInitialization)
	{
		parent::__construct();

		$this->databaseInitialization = $databaseInitialization;
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		if ($this->databaseInitialization->isDatabaseAlreadySetUp()) {
			$output->writeln('Database is already set up');
			return self::FAILURE;
		}

		$output->writeln('Database is empty');
		return self::SUCCESS;
	}
}