boot "typo3-setup" {
    command = "/var/www/vendor/bin/typo3"
    args = ["docker:entrypoint"]
    workingDirectory = "/var/www"

    stdout = "/dev/stdout"
    stderr = "/dev/stderr"
}

job "typo3-logs" {
    command = "tail"
    args = ["-f", "/var/log/typo3/error.log"]

    stdout = "/dev/stdout"
    stderr = "/dev/stderr"
}