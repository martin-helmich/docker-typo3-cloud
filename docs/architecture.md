# TYPO3 Official Docker Image -- Architectural Draft

## Goals

### Target use cases

Main goals:

1. Provide integrators with a stable base image to build project-specific Docker images (adding custom extensions, themes, and configuration)
2. Provide interested potential users the possibility to quickly try out TYPO3 (ideally with the TYPO3 v14 Camino theme preinstalled) 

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

- Configuration via environment variables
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
- **Built-in database server.** The container does not include a database server (except SQLite for evaluation). External database services should be used for production.
- **Horizontal scaling coordination.** The image does not include mechanisms for coordinating state across multiple replicas (e.g., distributed cache invalidation). However, the image should make horizontal scaling as easy as possible by facilitating shared caches (Redis) and network file systems.
- **Backward compatibility with legacy images.** This is a new architecture and does not aim to be a drop-in replacement for existing `martinhelmich/docker-typo3` images.


## Solution strategy

### High-level view

### Specific solution concepts

#### Secure by default

Measures:

- When run with `TYPO3_CONTEXT=Production`, the image should enforce secure defaults and refuse to start with default credentials.

#### Statelessness

Measures:

- Have the `container_init` extension check if common data directories are mount points and warn the user via

    1. a visible warning to STDOUT during container startup
    2. a warning message in the "system information" dropdown in the TYPO3 backend