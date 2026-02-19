<?php

namespace Helmich\TYPO3ContainerInit\Command;

use Helmich\TYPO3ContainerInit\DTO\SetupParameters;
use Helmich\TYPO3ContainerInit\Service\DatabaseInitialization;
use Helmich\TYPO3ContainerInit\Utility\MountPointUtility;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Package\PackageManager;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

class EntrypointCommand extends Command
{
	public function __construct(
		private readonly DatabaseInitialization $databaseInitialization,
		private readonly PackageManager $packageManager,
	)
	{
		parent::__construct();
	}

	protected function configure(): void
	{
		$this->addOption(
			name: 'database-timeout',
			mode: InputOption::VALUE_REQUIRED,
			description: 'Maximum time to wait for the database to become available (in seconds)',
			default: 30,
		);
	}

	protected function execute(
		InputInterface $input,
		OutputInterface $output,
	): int
	{
		$setupParameters = SetupParameters::fromEnvironment();
		if (!$setupParameters->enableAutoInstall) {
			$output->writeln('Auto-install is disabled. Skipping setup.');
			return 0;
		}

		$io = new SymfonyStyle($input, $output);

		/** @var int $databaseTimeout */
		$databaseTimeout = $input->getOption('database-timeout');

		if (!$this->hasRequiredEnvironmentVariables($io)) {
			return 1;
		}

		$this->warnIfSitesIsTransient($io);
		$this->warnIfVarIsTransientForSqlite($io, $setupParameters);
		$this->waitForDatabaseAvailability($output, $setupParameters, $databaseTimeout);
		$this->runSetup($output, $setupParameters);
		$this->assertDirectoryPermissions($output);
		$this->overwriteSettingsFiles($io);

		return 0;
	}

	private function overwriteSettingsFiles(SymfonyStyle $io): void
	{
		$systemConfigPath = join(DIRECTORY_SEPARATOR, [Environment::getProjectPath(), 'config', 'system']);
		$subConfigPath = join(DIRECTORY_SEPARATOR, [$systemConfigPath, 'base.d']);
		$packagePath = $this->packageManager->getPackage('container_init')?->getPackagePath();
		$templateSourcePath = join(DIRECTORY_SEPARATOR, [$packagePath, 'Resources', 'Private', 'ConfigurationTemplates']);

		if (!is_dir($systemConfigPath)) {
			mkdir($systemConfigPath, recursive: true);
		}

		if (!is_dir($subConfigPath)) {
			mkdir($subConfigPath, recursive: true);
		}

		$filesToCopy = ['settings.php', 'additional.php'];
		$subFilesToCopy = glob(join(DIRECTORY_SEPARATOR, [$templateSourcePath, 'base.d', '*.php']));
		$subFilesToCopy = array_map(fn($path) => substr($path, strlen($templateSourcePath) + 1), $subFilesToCopy);

		foreach ([...$filesToCopy, ...$subFilesToCopy] as $fileName) {
			$sourceFile = join(DIRECTORY_SEPARATOR, [$templateSourcePath, $fileName]);
			$destinationFile = join(DIRECTORY_SEPARATOR, [$systemConfigPath, $fileName]);

			// copy the file from the template to the system config directory, overwriting if it already exists
			if (!copy($sourceFile, $destinationFile)) {
				throw new RuntimeException('Failed to copy ' . $fileName);
			}

			$this->writeSuccess($io, 'Copied ' . $fileName . ' to system configuration directory');
		}
	}

	private function hasRequiredEnvironmentVariables(SymfonyStyle $output): bool
	{
		// In production mode, we want to be strict about required environment variables to avoid misconfiguration.
		// In development mode, we can be more lenient and allow defaults for easier local setup.
		//
		// This is a compromise to ensure that we have secure-be-default in production, but still enabling users
		// to do a quick "docker run" in development without the need to set a lot of environment variables.
		if (Environment::getContext()->isProduction()) {
			$encryptionKey = getenv('TYPO3_ENCRYPTION_KEY');
			if (empty($encryptionKey) || $encryptionKey === 'CHANGE_THIS_FOR_PRODUCTION') {
				$output->error('TYPO3_ENCRYPTION_KEY environment variable is required in production mode');
				return false;
			}
		}

		return true;
	}

	private function warnIfSitesIsTransient(SymfonyStyle $output): void
	{
		$sitesPath = Environment::getConfigPath() . '/sites';

		if (!MountPointUtility::isMountedAsVolume($sitesPath)) {
			$output->warning('Sites configuration directory is not mounted as a separate volume. Changes to site configurations may be lost when the container restarts.');
		}
	}

	private function warnIfVarIsTransientForSqlite(SymfonyStyle $output, SetupParameters $params): void
	{
		if ($params->databaseDriver !== "sqlite") {
			return;
		}

		$varPath = Environment::getVarPath();
		$sqlitePath = $varPath . DIRECTORY_SEPARATOR . 'sqlite';

		if (!MountPointUtility::isMountedAsVolume($sqlitePath)) {
			$output->warning('SQLite var directory is not mounted as a separate volume. Data may be lost when the container restarts.');
		}
	}


	private function assertDirectoryPermissions(OutputInterface $output): void
	{
		$fileadminPath = Environment::getPublicPath() . '/fileadmin';
		$typo3tempPath = Environment::getPublicPath() . '/typo3temp';
		$varPath = Environment::getVarPath();
		$sitesPath = Environment::getConfigPath() . '/sites';

		mkdir($fileadminPath, recursive: true);

		system('chown -R www-data:www-data ' . escapeshellarg($fileadminPath));
		system('chown -R www-data:www-data ' . escapeshellarg($varPath));
		system('chown -R www-data:www-data ' . escapeshellarg($sitesPath));
		system('chown -R www-data:www-data ' . escapeshellarg($typo3tempPath));

		$this->writeSuccess($output, 'Ensured all required writeable directories exist and are writable');
	}

	private function runSetup(OutputInterface $output, SetupParameters $params): void
	{
		if ($this->databaseInitialization->isDatabaseAlreadySetUp($params)) {
			$this->writeSuccess($output, 'Database is already set up; skipping setup');
			return;
		}

		$command = ['vendor/bin/typo3', 'setup', '--no-interaction'];
		$output->writeln(sprintf('<fg=yellow>*</> Running setup command: %s', implode(' ', $command)));

		$setup = proc_open(
			command: $command,
			descriptor_spec: [STDIN, STDOUT, STDERR],
			pipes: $pipes,
			cwd: Environment::getProjectPath(),
			env_vars: $this->buildEnvironmentForSetup($params),
		);

		if (!is_resource($setup)) {
			throw new RuntimeException('Failed to start setup process');
		}

		$returnValue = proc_close($setup);
		if ($returnValue !== 0) {
			throw new RuntimeException('Setup command failed with exit code ' . $returnValue);
		}

		if ($params->databaseDriver === 'sqlite') {
			$sqliteFile = glob(Environment::getVarPath() . '/sqlite/*.sqlite');
			if (count($sqliteFile) === 0) {
				throw new RuntimeException('Setup completed but no SQLite database file was created');
			}

			$target = dirname($sqliteFile[0]) . '/typo3.sqlite';
			rename($sqliteFile[0], $target);

			$this->writeSuccess($output, "Renamed SQLite database " . basename($sqliteFile[0]) . " to typo3.sqlite");
		}
	}

	private function buildEnvironmentForSetup(SetupParameters $params): array
	{
		$env = getenv();
		$env['TYPO3_DB_DRIVER'] = $params->databaseDriver;

		if ($params->databaseHost !== null) {
			$env['TYPO3_DB_HOST'] = $params->databaseHost;
		}
		if ($params->databasePort !== null) {
			$env['TYPO3_DB_PORT'] = $params->databasePort;
		}
		if ($params->databaseName !== null) {
			$env['TYPO3_DB_DBNAME'] = $params->databaseName;
		}
		if ($params->databaseUser !== null) {
			$env['TYPO3_DB_USERNAME'] = $params->databaseUser;
		}
		if ($params->databasePassword !== null) {
			$env['TYPO3_DB_PASSWORD'] = $params->databasePassword;
		}

		return $env;
	}

	private function waitForDatabaseAvailability(OutputInterface $output, SetupParameters $params, int $timeout): void
	{
		if ($params->databaseDriver === 'sqlite') {
			// SQLite doesn't require waiting for a database server, so we can skip this step.
			return;
		}

		$backoffTime = 2;
		$elapsedTime = 0;
		$connectionParams = [
			'driver' => $params->doctrineDriver,
			'host' => $params->databaseHost,
			'port' => $params->databasePort,
			'dbname' => $params->databaseName,
			'user' => $params->databaseUser,
			'password' => $params->databasePassword,
		];

		while (true) {
			if ($elapsedTime >= $timeout) {
				throw new \Exception('Database connection timed out after ' . $timeout . ' seconds.');
			}

			try {
				$connection = \Doctrine\DBAL\DriverManager::getConnection($connectionParams);
				$connection->executeQuery('SELECT 1');
				$connection->close();

				$this->writeSuccess($output, 'Database is available');

				break;
			} catch (\Exception $e) {
				$output->writeln('<fg=yellow>*</> Waiting for database to become available...');
				sleep($backoffTime);
				$elapsedTime += $backoffTime;
			}
		}
	}

	protected function writeSuccess(OutputInterface $output, string $message): void
	{
		$output->writeln('<fg=green>✓</> ' . $message);
	}

	protected function writeError(OutputInterface $output, string $message): void
	{
		$output->writeln('<fg=red>☓</> [Error]: ' . $message);
	}
}