file "/etc/php-fpm.conf" {
  from = "/etc/php-fpm.conf.tmpl"
}

file "/etc/php-fpm.d/typo3.conf" {
  from = "/etc/php-fpm.d/typo3.conf.tmpl"
}

job "fpm" {
    command = "/usr/local/sbin/php-fpm"
    args = ["--nodaemonize", "--force-stderr", "--fpm-config", "/etc/php-fpm.conf"]
    workingDirectory = "/"
}