<?php

use TYPO3\CMS\Core\Core\Environment;

if (Environment::getContext()->isDevelopment()) {
	// In development context, we trust all hosts by default. This allows developers to easily access the application
	// via localhost or container IPs without having to configure trusted hosts.
	$GLOBALS['TYPO3_CONF_VARS']['SYS']['trustedHostsPattern'] = '.*';
}