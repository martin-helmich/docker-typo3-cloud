<?php

use TYPO3\CMS\Core\Core\Environment;

$driver = getenv('TYPO3_DB_DRIVER') ?: 'sqlite';

if ($driver === 'sqlite') {
	$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default'] = [
		'charset' => getenv('TYPO3_DB_CHARSET') ?? 'utf8',
		'driver' => 'pdo_sqlite',
		'path' => Environment::getVarPath() . '/sqlite/typo3.sqlite',
	];
}

if ($driver === 'mysqli') {
	$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default'] = [
		'charset'             => 'utf8mb4',
		'dbname'              => getenv('TYPO3_DB_DBNAME'),
		'defaultTableOptions' => [
			'charset'   => getenv('TYPO3_DB_CHARSET') ?? 'utf8mb4',
			'collation' => getenv('TYPO3_DB_COLLATION') ?? 'utf8mb4_unicode_ci',
		],
		'driver'              => 'mysqli',
		'host'                => getenv('TYPO3_DB_HOST'),
		'password'            => getenv('TYPO3_DB_PASSWORD'),
		'port'                => intval(getenv('TYPO3_DB_PORT') ?? 3306),
		'user'                => getenv('TYPO3_DB_USERNAME'),
	];
}