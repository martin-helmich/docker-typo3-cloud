<?php

$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['dbname'] = getenv('TYPO3_DB_DBNAME');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['host'] = getenv('TYPO3_DB_HOST');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['password'] = getenv('TYPO3_DB_PASSWORD');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['user'] = getenv('TYPO3_DB_USERNAME');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['port'] = intval(getenv('TYPO3_DB_PORT'));

$allEnv = getenv();
foreach ($allEnv as $envKey => $envValue) {
	if (str_starts_with($envKey, 'TYPO3_CONF_')) {
		$confPath = substr($envKey, strlen('TYPO3_CONF_'));
		$confPathParts = explode('_', $confPath);

		$confRef = &$GLOBALS['TYPO3_CONF_VARS'];
		foreach ($confPathParts as $part) {
			if (!isset($confRef[$part]) || !is_array($confRef[$part])) {
				$confRef[$part] = [];
			}
			$confRef = &$confRef[$part];
		}
		$confRef = $envValue;
	}
}

// Include additional configuration files from base.d directory
// This base.d directory is meant to be used for configuration snippets that are
// provided by the system or the image itself and are not meant to be overridden
// by the user. This is meant to keep the main configuration files modular and clean.
//
// Also, when building a custom image, this allows to add additional configuration
// snippets without the need to override the main configuration files.
$additionalSystemProvidedFiles = glob(__DIR__ . '/base.d/*.php');
foreach ($additionalSystemProvidedFiles as $file) {
	include $file;
}

// Include additional configuration files from conf.d directory
// This conf.d directory is meant to be mounted into the container and can
// be used to provide additional configuration snippets without the need to
// build a custom image.
$additionalUserProvidedFiles = glob(__DIR__ . '/conf.d/*.php');
foreach ($additionalUserProvidedFiles as $file) {
	include $file;
}
