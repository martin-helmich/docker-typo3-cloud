# TYPO3 Official Docker Image -- Architectural Draft

## Goals

### Target use cases

Main goals:

1. Provide integrators with a stable base image to build project-specific Docker images (adding custom extensions, themes, and configuration)
2. Provide interested potential users the possibility to quickly try out TYPO3 (ideally with the TYPO3 v14 Camino theme preinstalled) 

### Principles

- **Sane defaults, opinionated beyond that.** The image ships with carefully chosen defaults that work for most use cases. While configuration is possible via environment variables, the image does not aim to support every possible deployment scenario — it favors proven patterns (Nginx + PHP-FPM, Mittnite, Redis) over maximum flexibility.

- **Zero-configuration for evaluation.** A user should be able to run `docker run typo3/typo3` and get a working TYPO3 instance without providing any environment variables. SQLite as the default database and auto-installation enabled by default make this possible.

- **Secure in production, lenient in development.** The `TYPO3_CONTEXT` variable controls strictness: Development mode allows defaults and skips validation for quick local testing; Production mode enforces secure configuration (encryption keys, credentials) and refuses to start if requirements are not met.

- **12-factor app compliance.** Configuration flows through environment variables, logs go to stdout/stderr, the container is stateless, and backing services (database, Redis) are attached via configuration. This enables deployment on any container platform without modification.

- **Extensibility over minimalism.** The image prioritizes ease of extension over minimal image size. A full Debian base with package manager allows derived images to install additional packages. Mittnite configuration in `/etc/mittnite.d/` can be extended or overridden. The `typo3-container-init` extension can be replaced entirely.

- **Fail fast, fail loud.** The container validates its environment at startup and fails immediately with clear error messages if misconfigured, rather than starting in a broken state. Warnings about transient storage are surfaced both at startup and in the TYPO3 backend.

### Functional goals

#### Supported database platforms

- SQLite (default when the container is started without configuring a database host)
- MySQL/MariaDB
- PostgreSQL

#### Desired target environments

- Local containers (for evaluation purposes)
- Small-scale container deployments (self-hosted Docker server)
- Container-as-a-Service providers (AWS ECS, mittwald, ...)
- Large-scale Kubernetes/OpenShift deployments

#### Auto-installation & bootstrapping

- Automatic TYPO3 setup on first container start (database schema creation, admin user creation)
- Optional automatic site creation via `TYPO3_SETUP_CREATE_SITE`
- Support for both fresh installations and connecting to existing databases

#### Configuration

- Configuration via environment variables (12 factor app)
- Support common TYPO3 configuration options via environment variables, reducing or eliminating the need to mount custom `additional.php` files for typical deployments
- Easily connect common external services for caching (see section "Caching"), SMTP, S3, ...

#### Caching

- Use Redis automatically when provided with a `TYPO3_REDIS_HOST` environment variable

#### Statelessness

- To discuss: Start with a preconfigured S3 integration (when provided with a `TYPO3_S3_BASE_URL` variable?)
  - To note: Not a core feature, will require 3rd party extensions
- Test if data directories (like `public/fileadmin`, `var/sqlite`, ...) are being stored in a transient container file system that might be lost after a container is re-created, and warn the user accordingly

#### Health & readiness

- Provide health check endpoints for container orchestrators
- Distinguish between "container is running" and "TYPO3 is fully initialized and ready to serve requests"

#### PHP version support

- Support multiple PHP versions (currently 8.4 and 8.5) to allow users to match their project requirements

#### Extensibility

- Serve as a base image for project-specific images (adding custom extensions, themes, and configuration)
- The `typo3-container-init` extension can be extended or replaced in derived images

### Quality goals

- **Usability.** Users should be able to start a container from this image without having to provide many (ideally any) environment variables.
- **Security by default.** This image should implement security best practices out of the box, including refusing to start with default/weak credentials in Production context.
- **Cloud-native best practices.** The image should follow established patterns for containerized applications:
  - Logs written to stdout/stderr in a format suitable for log aggregation
  - Health and readiness endpoints for orchestrators
  - Graceful shutdown on SIGTERM
  - Configuration via environment variables (12-factor app principles)
- **Performance.** PHP and Nginx should be configured with sensible defaults for production workloads (opcache enabled, appropriate worker/process counts).
- **Portability.** The image should work across different container runtimes (Docker, containerd, Podman) and orchestrators without modification.
- **Predictability.** Container behavior should be deterministic and reproducible given the same environment variables and mounted volumes. 

### Non-Goals

- **Development environment.** This image is _not_ intended as a development environment. DDEV does this job already and does it well.
- **SSL/TLS termination.** HTTPS should be handled by a reverse proxy, ingress controller, or load balancer in front of the container.
- **Multiple container instances.** Each container runs a single TYPO3 PHP process group. Running multiple independent TYPO3 instances in one container is not supported. (Note: TYPO3's native multi-site capability within a single instance is fully supported.)
- **FPM/Web server separation.** The image is designed as a single image; it contains both a PHP-FPM daemon and a NGINX webserver-
- **Built-in database server.** The container does not include a database server (except SQLite for evaluation). External database services should be used for production.
- **Horizontal scaling coordination.** The image does not include mechanisms for coordinating state across multiple replicas (e.g., distributed cache invalidation). However, the image should make horizontal scaling as easy as possible by facilitating shared caches (Redis) and network file systems.
- **Opinionated towards battle-proven best practices, no maximum flexibility.** This image contains a curated and opinionated set best practices and tool selections that have proven to work well in production environments (NGINX + PHP-FPM). Variants for other webservers or other PHP environments may be added at a later time, but are not the primary goal at this moment.
- **Distroless images.** While distroless images offer a smaller attack surface and reduced image size, they are explicitly not a goal. The base images retain a full Debian distribution with package manager (`apt`) to allow users building derived images to install additional system packages as needed (e.g., additional PHP extensions, command-line tools, or libraries required by TYPO3 extensions).
- **Backward compatibility with legacy images.** This is a new architecture and does not aim to be a drop-in replacement for existing `martinhelmich/docker-typo3` images.


## Solution strategy

### High-level view

The architecture follows a **layered image approach** that separates concerns and enables reuse:

```
User-built images (FROM distribution images)
|
+-- Project-Specific Image        -- Custom extensions, themes, configuration, built by users
|
+-- Camino Demo Image             -- Camino introduction theme + sample content (TYPO3 v14 only)


Distribution images (FROM base-nginx)
|
+-- typo3-cloud:13.4              -- TYPO3 13.4 + typo3-container-init extension
|
+-- typo3-cloud:14.0              -- TYPO3 14.0 + typo3-container-init extension


Base images
|
+-- typo3-base-nginx:8.x          -- Nginx + Mittnite process manager
|   |
|   +-- typo3-base-php:8.x        -- PHP-FPM + TYPO3 extensions + Composer
|       |
|       +-- php:8.x-fpm-bookworm  -- Official PHP image (Debian Bookworm)
```

The image hierarchy serves two primary use cases:

1. **Evaluation/Demo:** The TYPO3 14 Camino image (built on the 14.0 distribution) provides a ready-to-run TYPO3 instance with the Camino introduction theme and sample content preinstalled. Users can start exploring TYPO3 immediately with `docker run`.

2. **Production deployments:** Integrators build project-specific images on top of the distribution images, adding custom extensions, themes, and configuration. The base images handle all infrastructure concerns (PHP, Nginx, process management, auto-installation).

The container uses **Mittnite** as the init system, managing both PHP-FPM and Nginx as supervised processes while executing boot jobs for TYPO3 initialization. Configuration flows entirely through **environment variables**, following 12-factor app principles.

### Specific solution concepts

#### Image layering and PHP version support

**Goal addressed:** Support multiple PHP versions; serve as extensible base image for project-specific builds.

The three-layer image hierarchy enables:

1. **Base PHP images** (`base-images/php-8.4/`, `base-images/php-8.5/`): Contain PHP-FPM with all TYPO3-required extensions (mysqli, soap, gd, zip, opcache, intl, pgsql, pdo_pgsql, exif, redis), GraphicsMagick for image processing, and Composer. These images are PHP-version-specific but TYPO3-version-agnostic.

2. **Base Nginx images** (`base-images/nginx-8.4/`, `base-images/nginx-8.5/`): Add Nginx as web server and Mittnite as process manager. Include configuration templates that are rendered at container startup using environment variables.

3. **TYPO3 distribution images** (`13.4/`, `14.0/`): Install a specific TYPO3 version via Composer and include the `container_init` extension for bootstrapping.

For extensibility, integrators create derived images:

```dockerfile
FROM typo3/cloud:13.4

# Add project-specific extensions
RUN composer require vendor/extension

# Add custom configuration and sites configuration
COPY config/system/conf.d/ /var/www/config/system/conf.d/
COPY config/sites/ /var/www/config/sites/
```

User-provided configuration files in `/var/www/config/system/conf.d/` are automatically loaded after the base configuration, allowing overrides without modifying the base image.

#### Process management with Mittnite

**Goals addressed:**  
- Run multiple processes (PHP-FPM, Nginx) in a single container with proper signal handling and boot-time initialization.
- Make the image easy to extend by user-specific requirements

Mittnite serves as the container entrypoint (`/usr/sbin/mittnite up --config-dir /etc/mittnite.d`) and provides:

- **Process supervision:** Manages PHP-FPM and Nginx as long-running processes, restarting them if they fail
- **Boot jobs:** One-time initialization tasks that run before main processes start
- **Configuration templating:** Renders `.tmpl` files using Go templates with environment variable substitution
- **Signal handling:** Properly handles SIGTERM for graceful container shutdown

The Mittnite configuration consists of HCL files:

```hcl
# /etc/mittnite.d/fpm.hcl - PHP-FPM process
job "fpm" {
    command = "/usr/local/sbin/php-fpm"
    args = ["--nodaemonize", "--force-stderr", "--fpm-config", "/etc/php-fpm.conf"]

    # Render configuration templates before starting
    file "/etc/php-fpm.conf" { from = "/etc/php-fpm.conf.tmpl" }
    file "/etc/php-fpm.d/typo3.conf" { from = "/etc/php-fpm.d/typo3.conf.tmpl" }
}

# /etc/mittnite.d/nginx.hcl - Nginx process
job "nginx" {
    command = "/usr/sbin/nginx"
    args = ["-g", "daemon off;"]
}

# /etc/mittnite.d/typo3-setup.hcl - Boot job for TYPO3 initialization
boot "typo3-setup" {
    command = "/var/www/vendor/bin/typo3"
    args = ["docker:entrypoint"]
    workdir = "/var/www"
}
```

This construct also makes the image easy to extent, because downstream images can both replace these existing files, as well as add new files to the `/etc/mittnite.d` directory.

#### Auto-installation and bootstrapping

**Goal addressed:** Automatic TYPO3 setup on first container start; support both fresh installations and existing databases.

The `container_init` extension provides a Symfony console command (`docker:entrypoint`) that orchestrates initialization:

1. **Check auto-install flag:** Respects `TYPO3_AUTOINSTALL` environment variable (default: `1`)
2. **Validate environment:** In Production context, enforces that `TYPO3_ENCRYPTION_KEY` is set to a non-default value
3. **Warn about transient storage:** Checks if critical directories are mounted as volumes (see [Statelessness](#statelessness-1))
4. **Wait for database:** For MySQL/PostgreSQL, performs connection attempts with exponential backoff until the database is available (configurable timeout, default 30s)
5. **Run setup if needed:** Checks if database already contains tables; if not, runs `typo3 setup --no-interaction`
6. **Fix permissions:** Ensures `/public/fileadmin`, `/var`, `/config/sites`, and `/public/typo3temp` are owned by `www-data`
7. **Copy configuration templates:** Deploys environment-driven configuration files to `/config/system/`

The setup detects existing databases by checking if any tables exist. This allows the container to connect to an existing TYPO3 database without attempting re-installation.

#### Configuration via environment variables

**Goal addressed:** Configuration via environment variables (12-factor app); reduce need for custom configuration files.

All TYPO3 configuration is driven by environment variables. The `container_init` extension deploys PHP configuration files that read from the environment at runtime:

**Database configuration:**
- `TYPO3_DB_DRIVER`: `sqlite` (default), `mysqli`, or `postgres`
- `TYPO3_DB_HOST`, `TYPO3_DB_PORT`, `TYPO3_DB_DBNAME`, `TYPO3_DB_USERNAME`, `TYPO3_DB_PASSWORD`

**Setup parameters:**
- `TYPO3_SETUP_ADMIN_EMAIL`, `TYPO3_SETUP_ADMIN_USERNAME`, `TYPO3_SETUP_ADMIN_PASSWORD`
- `TYPO3_SETUP_CREATE_SITE`: URL for automatic site creation

**System configuration:**
- `TYPO3_CONTEXT`: `Development` (default) or `Production`
- `TYPO3_ENCRYPTION_KEY`: Required in Production (default value rejected)
- `TYPO3_SITE_NAME`: Site name (default: "New TYPO3 Project")

**PHP-FPM tuning:**
- `TYPO3_FPM_MAX_CHILDREN`, `TYPO3_FPM_START_SERVERS`, `TYPO3_FPM_MIN_SPARE_SERVERS`, `TYPO3_FPM_MAX_SPARE_SERVERS`
- `TYPO3_PHP_MEMORY_LIMIT`, `TYPO3_PHP_MAX_EXECUTION_TIME`

**Generic configuration prefix:**

Any environment variable prefixed with `TYPO3_CONF_` is mapped to nested TYPO3 configuration:

```php
// additional.php
// TYPO3_CONF_SYS_displayErrors=1 becomes:
// $GLOBALS['TYPO3_CONF_VARS']['SYS']['displayErrors'] = '1'
```

This allows arbitrary TYPO3 configuration without hardcoding specific variables.

#### Supported database platforms

**Goal addressed:**  
- Support SQLite (default), MySQL/MariaDB, and PostgreSQL.
- Easy startup without any configuration (SQLite)

The database driver is selected via `TYPO3_DB_DRIVER`:

| Driver     | Doctrine Driver | Default Port | Use Case                                 |
|------------|-----------------|--------------|------------------------------------------|
| `sqlite`   | `pdo_sqlite`    | N/A          | Evaluation, single-container deployments |
| `mysqli`   | `mysqli`        | 3306         | Production with MySQL/MariaDB            |
| `postgres` | `pdo_pgsql`     | 5432         | Production with PostgreSQL               |

When no database host is configured, SQLite is used automatically, storing the database at `/var/sqlite/typo3.sqlite`. This enables zero-configuration startup for evaluation purposes (allowing a user to just start TYPO3 with a simple `docker run` command).

For MySQL and PostgreSQL, the entrypoint waits for the database to become available before proceeding with setup.

This makes the deployment resilient, in environments that do not support dependencies between containers and just start containers independently of each other.

#### Caching with Redis

**Goals addressed:**  
- Use Redis automatically when provided with `TYPO3_REDIS_HOST`.
- Use centralized caches for easy horizontal scaling whereever possible

Redis integration is optional and activates automatically when both `TYPO3_REDIS_HOST` and `TYPO3_REDIS_PORT` are set. The configuration assigns separate Redis databases to different cache types for isolation:

| Cache         | Redis DB | Purpose                       |
|---------------|----------|-------------------------------|
| `pages`       | 0        | Rendered page cache           |
| `pagesection` | 1        | Page section cache            |
| `hash`        | 2        | Hash cache                    |
| `rootline`    | 3        | Rootline cache                |
| Sessions      | 4        | Frontend and backend sessions |

When Redis is not configured, caches fall back to the database backend (`Typo3DatabaseBackend`).

#### Statelessness

**Goal addressed:** Warn users about transient storage; facilitate horizontal scaling with shared caches and storage.

The container is designed as stateless, with all persistent data stored externally. The `container_init` extension checks critical directories and warns users if they are not mounted as volumes:

**Mount point detection:**

```php
// MountPointUtility.php
public static function isMountedAsVolume(string $path): bool
{
    $mounts = file_get_contents('/proc/mounts');
    foreach (explode("\n", $mounts) as $line) {
        [$filesystem, $mountPath] = explode(' ', $line, 3);
        if ($mountPath === "/") continue;
        if (str_starts_with($path, $mountPath)) {
            return true;
        }
    }
    return false;
}
```

**Warnings are issued for:**

1. `/config/sites/` not mounted — site configuration will be lost on container restart
2. `/var/sqlite/` not mounted (when using SQLite) — database will be lost

Warnings appear in two places:
- Console output during container startup (visible in `docker logs`)
- TYPO3 backend system information toolbar

**Recommended volume mounts for production:**

| Path                 | Purpose                   | Shared across replicas?    |
|----------------------|---------------------------|----------------------------|
| `/config/sites/`     | Site configuration        | Yes (read-only possible)   |
| `/public/fileadmin/` | User uploads              | Yes (NFS, S3, etc.)        |
| `/var/sqlite/`       | SQLite database (if used) | N/A (single instance only) |

**Not yet implemented:** S3 integration for user uploads. This would require a third-party TYPO3 extension and configuration via `TYPO3_S3_*` environment variables.

#### Secure by default

**Goal addressed:** Implement security best practices; refuse to start with default/weak credentials in Production.

**Production mode enforcement:**

When `TYPO3_CONTEXT=Production`, the entrypoint validates that security-critical configuration is properly set:

```php
if (Environment::getContext()->isProduction()) {
    $encryptionKey = getenv('TYPO3_ENCRYPTION_KEY');
    if (empty($encryptionKey) || $encryptionKey === 'CHANGE_THIS_FOR_PRODUCTION') {
        $output->error('TYPO3_ENCRYPTION_KEY environment variable is required in production mode');
        return Command::FAILURE;
    }
}
```

The container refuses to start in Production without a proper encryption key.

**Password hashing:**

Argon2i is configured as the default password hashing algorithm for both frontend and backend users:

```php
'BE' => [
    'passwordHashing' => [
        'className' => Argon2iPasswordHash::class,
    ],
],
'FE' => [
    'passwordHashing' => [
        'className' => Argon2iPasswordHash::class,
    ],
],
```

**Nginx security hardening:**

The Nginx configuration blocks access to sensitive files and directories:

- `composer.json`, `composer.lock` — dependency information
- `*.sql`, `*.sqlite`, `*.log` — database dumps and logs
- `vendor/`, `typo3_src/` — PHP source code
- `Configuration/`, `Resources/Private/`, `Tests/` — extension internals
- `_recycler_/`, `_temp_/` — temporary directories

**Cache security:**

Cache hash validation is enforced, and the `no_cache` parameter is disabled to prevent cache bypass attacks:

```php
'FE' => [
    'cacheHash' => ['enforceValidation' => true],
    'disableNoCacheParameter' => true,
],
```

**Not yet implemented:** Admin credential validation in Production mode. The container should refuse to start if `TYPO3_SETUP_ADMIN_PASSWORD` is set to a weak or default value when `TYPO3_CONTEXT=Production`.

#### Health and readiness endpoints

**Goal addressed:** Provide health check endpoints for container orchestrators; distinguish between "running" and "fully initialized."

**Current state:** Infrastructure is prepared but endpoints are not yet active.

The PHP-FPM configuration template contains commented-out directives for health endpoints:

```ini
;pm.status_path = /status
;pm.status_listen = 127.0.0.1:9001
;ping.path = /ping
;ping.response = pong
```

**Proposed implementation:**

1. **Liveness endpoint** (`/health/live`): Returns 200 if PHP-FPM and Nginx are running. Can use the PHP-FPM ping mechanism.

2. **Readiness endpoint** (`/health/ready`): Returns 200 only after the `docker:entrypoint` boot job has completed successfully. This could be implemented by:
   - Writing a marker file (e.g., `/tmp/.typo3-ready`) at the end of the entrypoint
   - Having the readiness endpoint check for this file

3. **Kubernetes probes configuration:**

```yaml
livenessProbe:
  httpGet:
    path: /health/live
    port: 80
  initialDelaySeconds: 5
  periodSeconds: 10

readinessProbe:
  httpGet:
    path: /health/ready
    port: 80
  initialDelaySeconds: 10
  periodSeconds: 5
```

#### Logging

**Goal addressed:** Logs written to stdout/stderr in a format suitable for log aggregation.

All logs are directed to container stdout/stderr following 12-factor app principles:

**PHP-FPM:**
```ini
error_log = /dev/stderr
```

**Nginx:**
```nginx
error_log /dev/stderr;
access_log /dev/stdout;
```

**TYPO3 errors:**

TYPO3 writes error-level logs to `/var/log/typo3/error.log`. A Mittnite job tails this file to stdout:

```hcl
job "typo3-logs" {
    command = "tail"
    args = ["-f", "/var/log/typo3/error.log"]
    stdout = "/dev/stdout"
}
```

This ensures all log output is visible via `docker logs <container>` and compatible with log aggregation systems (ELK, Splunk, CloudWatch, etc.).

Deprecation notices are explicitly disabled to reduce noise:

```php
'deprecations' => [
    'writerConfiguration' => [
        'notice' => [
            FileWriter::class => ['disabled' => true],
        ],
    ],
],
```

#### Performance

**Goal addressed:** PHP and Nginx configured with sensible defaults for production workloads.

**PHP configuration:**

- OPcache enabled with production-ready settings
- `max_execution_time = 240` (sufficient for long-running TYPO3 tasks)
- `max_input_vars = 1500` (required for complex backend forms)
- `upload_max_filesize = 32M`, `post_max_size = 32M`
- PCRE JIT enabled (`pcre.jit = 1`)

**PHP-FPM tuning via environment variables:**

```ini
pm = dynamic
pm.max_children = {{ env "TYPO3_FPM_MAX_CHILDREN" | default "20" }}
pm.start_servers = {{ env "TYPO3_FPM_START_SERVERS" | default "2" }}
pm.min_spare_servers = {{ env "TYPO3_FPM_MIN_SPARE_SERVERS" | default "1" }}
pm.max_spare_servers = {{ env "TYPO3_FPM_MAX_SPARE_SERVERS" | default "3" }}
```

**Redis caching:**

When Redis is configured, page caches use compression to reduce memory usage:

```php
'options' => [
    'compression' => true,
    'defaultLifetime' => 604800, // 7 days
],
```

**Image processing:**

GraphicsMagick is used instead of ImageMagick for better performance with TYPO3's image processing operations.

#### Portability

**Goal addressed:** Work across different container runtimes and orchestrators without modification.

The image follows OCI container standards and has been designed for portability:

- **No runtime-specific features:** Uses standard Linux capabilities, no Docker-specific socket mounts or privileged operations
- **Signal handling:** Mittnite properly handles SIGTERM for graceful shutdown in any orchestrator
- **User namespaces:** Runs as `www-data` (non-root) inside the container
- **No host dependencies:** All required software is bundled in the image
- **Standard networking:** Exposes HTTP on port 80; TLS termination handled externally

The image is compatible with:
- Docker and Docker Compose
- Podman
- containerd (used by Kubernetes)
- Kubernetes / OpenShift
- AWS ECS / Fargate
- Google Cloud Run
- Azure Container Instances