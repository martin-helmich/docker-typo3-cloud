<?php

use Psr\Log\LogLevel;
use TYPO3\CMS\Core\Log\Writer\FileWriter;

/**
 * We configure the logging to write its errors to the STDERR stream of the init process.
 * This way, the logs are available in the container logs and can be easily accessed via
 * `docker logs` or similar commands.
 */

$GLOBALS['TYPO3_CONF_VARS']['LOG']['writerConfiguration'] = [
	LogLevel::ERROR => [
		FileWriter::class => [
			'logFile' => '/var/log/typo3/error.log',
		],
	],
];