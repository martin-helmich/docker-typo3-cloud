job "nginx" {
    command = "/usr/sbin/nginx"
    args = ["-g", "daemon off;"]
    workingDirectory = "/"
}