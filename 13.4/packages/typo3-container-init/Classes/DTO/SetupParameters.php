<?php

namespace Helmich\TYPO3ContainerInit\DTO;

readonly class SetupParameters
{
	public string $doctrineDriver;
	public ?int $databasePort;

	public function __construct(
		public bool $enableAutoInstall,
		public string $databaseDriver,
		public ?string $databaseHost,
		?int $databasePort,
		public ?string $databaseName,
		public ?string $databaseUser,
		public ?string $databasePassword,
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
		);
	}
}