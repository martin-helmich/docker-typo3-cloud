# Docker TYPO3 (Cloud-Native)

[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)

> [!WARNING]
> **WORK IN PROGRESS**: This project is currently under active development and is **not recommended for production use** or any other usage at this time. APIs, configuration, and architecture may change without notice.

A cloud-native Docker image for TYPO3 CMS, designed for modern containerized deployments with focus on automation, scalability, and 12-factor app principles.

## Differences from `martin-helmich/docker-typo3`

This project is a complete reimagining of the [martin-helmich/docker-typo3](https://github.com/martin-helmich/docker-typo3) project with a cloud-native architecture:

| Feature | docker-typo3 | docker-typo3-cloud |
|---------|--------------|--------------------------|
| **Architecture** | Single image | Multiple base images layered on top of each other (PHP → Nginx → TYPO3) |
| **Process Management** | Supervisor | Mittnite (cloud-native init system) |
| **Configuration** | Manual/volume-based | Environment variables + Go templates |
| **Auto-Installation** | Manual web installer | Fully automated via environment variables |
| **Setup Philosophy** | Development quickstart | Production-ready cloud deployments |
| **Database Probing** | No health checking | Built-in MySQL probe (waits for DB availability) |
| **TYPO3 Installation** | Pre-installed in image | Composer-based during build |
| **Target Use Case** | Local development | Kubernetes, Docker Swarm, cloud platforms |

### Key Advantages

- **Truly stateless**: All configuration via environment variables
- **Cloud-ready**: Designed for orchestration platforms (Kubernetes, Docker Swarm)
- **Zero-touch deployment**: No manual installation steps required
- **Graceful startup**: Automated health checks and dependency waiting
- **Layered builds**: Optimized for caching and reusability across versions

## Quick Start

> [!NOTE]
> Remember, this is a work-in-progress. Use for testing/evaluation only.

### Using Docker Compose

```bash
cd 13.4
docker-compose up
```

Access TYPO3 at http://localhost

Default credentials (from `docker-compose.yml`):
- **Username**: admin
- **Password**: Admin_1234
- **Email**: admin@typo3.example

## Architecture

### Multi-Layer Image Design

This project uses a three-tier architecture:

```
php:8.4-fpm-bookworm
    ↓
martinhelmich/typo3-base-php:8.4 (PHP-FPM + extensions)
    ↓
martinhelmich/typo3-base-nginx:8.4 (Nginx + Mittnite)
    ↓
martinhelmich/typo3-cloud:13.4 (TYPO3 CMS + configuration)
```

**Benefits**:
- Base images shared across TYPO3 versions
- Faster builds through layer caching
- Easy PHP/Nginx version upgrades
- Smaller final image sizes

### Mittnite Process Manager

Instead of Supervisor, this project uses [Mittnite](https://github.com/mittwald/mittnite), a cloud-native init system with:

- **Multi-process supervision**: Runs PHP-FPM and Nginx together
- **Health probes**: Waits for MySQL before starting TYPO3 setup
- **Boot jobs**: One-time setup tasks (database initialization, configuration)
- **Template rendering**: Go templates for dynamic configuration

## Building Custom Images

You can build your own TYPO3 images on top of the base images provided by this repository, adding custom extensions, site packages, and configurations.

### Example Project Structure

```
my-typo3-project/
├── Dockerfile
├── composer.json
├── config/
│   └── sites/
└── packages/
    ├── my_sitepackage/
    │   ├── composer.json
    │   └── ...
    └── my_extension/
        ├── composer.json
        └── ...
```

### Custom `Dockerfile`

```dockerfile
FROM martinhelmich/typo3-base-nginx:8.4
LABEL maintainer="your.email@example.com"

ENV TYPO3_SERVER_TYPE=other
ENV TYPO3_AUTOINSTALL=1

WORKDIR /var/www

# Copy composer.json first for better layer caching
COPY composer.json /var/www/composer.json

# Copy local packages (site packages, custom extensions, etc.)
COPY packages/ /var/www/packages/

# Install TYPO3 and dependencies
RUN composer install --no-dev

# (Optional) Copy pre-configured site configuration
# COPY config/sites /var/www/config/sites
```

### Custom `composer.json`

Reference your local packages in the `repositories` section and include them in `require`:

```json
{
  "name": "your-company/typo3-project",
  "description": "Custom TYPO3 CMS Distribution",
  "license": "GPL-2.0-or-later",
  "type": "project",
  "config": {
    "allow-plugins": {
      "typo3/class-alias-loader": true,
      "typo3/cms-composer-installers": true
    },
    "platform": {
      "php": "8.4.0"
    },
    "sort-packages": true
  },
  "repositories": [
    {
      "type": "path",
      "url": "./packages/*"
    }
  ],
  "require": {
    "typo3/cms-backend": "^13.4",
    "typo3/cms-core": "^13.4",
    "typo3/cms-frontend": "^13.4",
    "typo3/cms-extbase": "^13.4",
    "typo3/cms-fluid": "^13.4",
    "typo3/cms-install": "^13.4",

    "your-vendor/my-sitepackage": "@dev",
    "your-vendor/my-extension": "@dev",

    "georgringer/news": "^11.0"
  }
}
```

## Configuration

### Environment Variables

#### Database Configuration

- `TYPO3_DB_DRIVER` - Database driver (default: `mysqli`)
- `TYPO3_DB_HOST` - Database hostname (required)
- `TYPO3_DB_PORT` - Database port (default: `3306`)
- `TYPO3_DB_USERNAME` - Database user (required)
- `TYPO3_DB_PASSWORD` - Database password (required)
- `TYPO3_DB_DBNAME` - Database name (required)

#### TYPO3 Setup

- `TYPO3_AUTOINSTALL` - Enable auto-installation (default: `1`)
- `TYPO3_SETUP_ADMIN_EMAIL` - Admin user email
- `TYPO3_SETUP_ADMIN_USERNAME` - Admin username
- `TYPO3_SETUP_ADMIN_PASSWORD` - Admin password
- `TYPO3_SETUP_CREATE_SITE` - Initial site base URL

#### Security

- `TYPO3_ENCRYPTION_KEY` - Encryption key (auto-generated if not set)
- `TYPO3_INSTALL_TOOL_PASSWORD` - Install tool password (auto-generated if not set)

#### System

- `TYPO3_SERVER_TYPE` - Server type identifier (default: `other`)

#### Generic `TYPO3_CONF_VARS`

Any environment variable prefixed `TYPO3_CONF_` will automatically be mapped into a `TYPO3_CONF_VARS` setting. For example, `TYPO3_CONF_SYS_trustedHostsPattern` will be mapped to `$GLOBALS["TYPO3_CONF_VARS"]["SYS"]["trustedHostsPattern"]`.

### Configuration Templates

Configuration files are generated from Go templates in `templates/config/system/`:

- `settings.template.php` → `config/system/settings.php`
- `additional.template.php` → `config/system/additional.php`

Templates support environment variable substitution and template functions like `bcrypt` and `randBytes`.

## Building Images

Build base images before building TYPO3 distributions:

```bash
# Build PHP base image
cd base-images/php-8.4
docker build -t martinhelmich/typo3-base-php:8.4 .

# Build Nginx base image
cd base-images/nginx-8.4
docker build -t martinhelmich/typo3-base-nginx:8.4 .

# Build TYPO3 13.4
cd 13.4
docker build -t typo3:13.4 .
```

## Supported TYPO3 Versions

Currently supported versions:

- **13.4** (PHP 8.4)

More versions will be added as the project matures.

## Roadmap

- [ ] Additional TYPO3 version support
- [ ] Multi-architecture builds (amd64, arm64)
- [ ] Redis/Memcached cache backend support
- [ ] S3-compatible storage backend
- [ ] Kubernetes Helm charts
- [ ] Production hardening and security audit
- [ ] Comprehensive testing suite
- [ ] CI/CD pipeline
- [ ] Documentation and examples

## Contributing

This project is in early stages. Contributions are welcome, but please be aware of the work-in-progress status. See `CONTRIBUTING` document for guidelines (if available).

## License

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

Copyright (C) 2016-2025 Martin Helmich <martin.helmich@typo3.org> and [contributors](https://github.com/martin-helmich/docker-typo3-cloudnative/graphs/contributors)

## Related Projects

- [martin-helmich/docker-typo3](https://github.com/martin-helmich/docker-typo3) - The original Docker TYPO3 project for development/quickstart
- [mittwald/mittnite](https://github.com/mittwald/mittnite) - Cloud-native init system used in this project
- [TYPO3 CMS](https://typo3.org/) - The TYPO3 Content Management System
