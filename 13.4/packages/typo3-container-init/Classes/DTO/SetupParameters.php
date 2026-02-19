<?php

namespace Helmich\TYPO3ContainerInit\DTO;

use TYPO3\CMS\Core\Core\Environment;

readonly class SetupParameters
{
	public string $doctrineDriver;
	public ?int $databasePort;
	public string $databaseCharset;

	public function __construct(
		public bool $enableAutoInstall,
		public string $databaseDriver,
		public ?string $databaseHost,
		?int $databasePort,
		public ?string $databaseName,
		public ?string $databaseUser,
		public ?string $databasePassword,
		?string $databaseCharset = null,
	)
	{
		$this->doctrineDriver = match ($this->databaseDriver) {
			'mysqli' => 'mysqli',
			'postgres' => 'pdo_pgsql',
			'sqlite' => 'pdo_sqlite',
			default => throw new \InvalidArgumentException('Unsupported database driver: ' . $this->databaseDriver),
		};

		$this->databasePort = $databasePort ?? match ($this->databaseDriver) {
			'mysqli' => 3306,
			'postgres' => 5432,
			'sqlite' => null,
			default => throw new \InvalidArgumentException('Unsupported database driver: ' . $this->databaseDriver),
		};

		$this->databaseCharset = $databaseCharset ?? match ($this->databaseDriver) {
			'mysqli' => 'utf8mb4',
			default => 'utf8',
		};
	}

	public function buildDatabaseConnectionParams(): array
	{
		return match ($this->databaseDriver) {
			'mysqli', 'postgres' => [
				'driver' => $this->doctrineDriver,
				'host' => $this->databaseHost,
				'port' => $this->databasePort,
				'dbname' => $this->databaseName,
				'user' => $this->databaseUser,
				'password' => $this->databasePassword,
			],
			'sqlite' => [
				'charset' => $this->databaseCharset,
				'driver' => 'pdo_sqlite',
				'path' => Environment::getVarPath() . '/sqlite/typo3.sqlite',
			],
			default => throw new \InvalidArgumentException('Unsupported database driver: ' . $this->databaseDriver),
		};
	}

	public static function fromEnvironment(): self
	{
		$isTruthy = static fn(string $value) =>
			in_array(strtolower($value), ['1', 'true', 'yes'], true);

		return new self(
			enableAutoInstall: $isTruthy(getenv('TYPO3_AUTOINSTALL')),
			databaseDriver: getenv('TYPO3_DB_DRIVER') ?: 'sqlite',
			databaseHost: getenv('TYPO3_DB_HOST') ?: null,
			databasePort: getenv('TYPO3_DB_PORT') ? (int)getenv('TYPO3_DB_PORT') : null,
			databaseName: getenv('TYPO3_DB_DBNAME') ?: null,
			databaseUser: getenv('TYPO3_DB_USERNAME') ?: null,
			databasePassword: getenv('TYPO3_DB_PASSWORD') ?: null,
			databaseCharset: getenv('TYPO3_DB_CHARSET') ?: null,
		);
	}
}