boot "typo3-setup" {
    command = "/bin/bash"
    args = ["/usr/local/bin/typo3-docker-setup"]
    workingDirectory = "/var/www"

    stdout = "/dev/stdout"
    stderr = "/dev/stderr"
}

file "/var/www/config/system/settings.php" {
  from = "/usr/share/typo3/templates/config/system/settings.template.php"
  overwrite = false
}

file "/var/www/config/system/additional.php" {
  from = "/usr/share/typo3/templates/config/system/additional.template.php"
  overwrite = false
}

probe "mysql" {
  wait = true
  mysql {
    host = {
      hostname = "ENV:TYPO3_DB_HOST"
      port = 3306
    }
    credentials = {
      user = "ENV:TYPO3_DB_USERNAME"
      password = "ENV:TYPO3_DB_PASSWORD"
    }
  }
}