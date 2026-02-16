# TYPO3 Official Docker Image -- Architectural Draft

## Goals

### Target use cases

Main goals:

1. Provide integrators the possibility to build a custom Docker image for their own project
2. Provide interested potential users the possibility to quickly try out TYPO3 (ideally with the TYPO3 v14 Camino theme preinstalled) 

### Functional goals

#### Supported database platforms

- SQLite (default when the container is started without configuring a Database host)
- MySQL/MariaDB
- PostgreSQL

#### Desired target environments

- Local containers (for evaluation purposes)
- Small-scale container deployments (self-hosted Docker server)
- Container-as-a-Service providers (AWS ECS, mittwald, ...)
- Large-scale Kubernetes/OpenShift deployments

#### Configuration

- Configuration via environment variables
- Ideally: Fully customizable configuration without having to mount configuration files (like `additional.php` files) into your container
- Easily connect common external services for Caching (see section "Caching"), SMTP, S3, ...

#### Caching

- Use Redis automatically when provided with a `TYPO3_REDIS_HOST` environment variable

#### Statelessness

- To discuss: Start with a preconfigured S3 integration (when provided with a `TYPO3_S3_BASE_URL` variable?)
  - To note: Not a core feature, will require 3rd party extensions
- Test if data directories (like `public/fileadmin`, `var/sqlite`, ...) are being stored in a transient container file system that might be lost after a container is re-created, and warn the user accordingly

### Quality goals

- **Usability.** Users should be able to start a container from this image without having to provide many (ideally any) environment variables.
- **Secury by default.** This image should implement common best practices (especially regarding security considerations) out of the box. 

### Non-Goals

- **Development Image.** This image is _not_ intended as a development environment. DDEV does this job already and does it well.
- 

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