<?php

$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['dbname'] = getenv('TYPO3_DB_DBNAME');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['host'] = getenv('TYPO3_DB_HOST');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['password'] = getenv('TYPO3_DB_PASSWORD');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['user'] = getenv('TYPO3_DB_USERNAME');
$GLOBALS['TYPO3_CONF_VARS']['DB']['Connections']['Default']['port'] = intval(getenv('TYPO3_DB_PORT'));

{{ range $key, $value := .Env -}}
  {{- if hasPrefix "TYPO3_CONF_" $key}}
    {{- $parts := split "_" (trimPrefix "TYPO3_CONF_" $key) -}}
$GLOBALS['TYPO3_CONF_VARS']{{- range $i, $part := $parts -}}['{{ $part }}']{{- end }} = getenv('{{$key}}');
  {{- end -}}
{{- end }}

{{ if and (.Env.TYPO3_REDIS_HOST) (.Env.TYPO3_REDIS_PORT) -}}
// Redis cache configuration
$redisHost = '{{ .Env.TYPO3_REDIS_HOST }}';
$redisPort = {{ .Env.TYPO3_REDIS_PORT }};

$redisCaches = [
    'pages' => [
        'defaultLifetime' => 86400 * 7, // 1 week
        'compression' => true,
    ],
    'pagesection' => [
        'defaultLifetime' => 86400 * 7,
    ],
    'hash' => [],
    'rootline' => [],
];

$redisDatabase = 0;
foreach ($redisCaches as $name => $values) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations'][$name]['backend']
        = \TYPO3\CMS\Core\Cache\Backend\RedisBackend::class;
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations'][$name]['options'] = [
        'database' => $redisDatabase++,
        'hostname' => $redisHost,
        'port' => $redisPort,
    ];

  if (isset($values['defaultLifetime'])) {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations'][$name]['options']['defaultLifetime']
            = $values['defaultLifetime'];
  }

  if (isset($values['compression'])) {
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations'][$name]['options']['compression']
            = $values['compression'];
  }
}

$GLOBALS['TYPO3_CONF_VARS']['SYS']['session']['BE']['backend'] = \TYPO3\CMS\Core\Session\Backend\RedisSessionBackend::class;
$GLOBALS['TYPO3_CONF_VARS']['SYS']['session']['BE']['options'] = [
    'hostname' => $redisHost,
    'port' => $redisPort,
    'database' => $redisDatabase,
];

$GLOBALS['TYPO3_CONF_VARS']['SYS']['session']['FE']['backend'] = \TYPO3\CMS\Core\Session\Backend\RedisSessionBackend::class;
$GLOBALS['TYPO3_CONF_VARS']['SYS']['session']['FE']['options'] = [
    'hostname' => $redisHost,
    'port' => $redisPort,
    'database' => $redisDatabase,
];
{{ end -}}