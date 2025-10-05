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