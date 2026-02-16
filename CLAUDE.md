# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

This repository contains Docker images for TYPO3 CMS in a cloud-native architecture. The project uses a multi-layered approach with base images (PHP and Nginx) and version-specific TYPO3 distributions.

## Architecture

### Image Hierarchy

The Docker image build follows a three-layer hierarchy:

1. **Base PHP images** (`base-images/php-8.4/Dockerfile`, `base-images/php-8.5/Dockerfile`): PHP-FPM with TYPO3 dependencies
   - Based on `php:8.x-fpm-bookworm`
   - Includes PHP extensions: mysqli, soap, gd, zip, opcache, intl, pgsql, pdo_pgsql, exif, redis
   - Includes GraphicsMagick for image processing
   - Composer pre-installed

2. **Base Nginx images** (`base-images/nginx-8.4/Dockerfile`, `base-images/nginx-8.5/Dockerfile`): Combines PHP-FPM with Nginx
   - Based on the PHP base image (`martinhelmich/typo3-base-php:8.x`)
   - Includes Mittnite process manager (from GitHub `mittwald/mittnite`)
   - Nginx configured as reverse proxy to PHP-FPM
   - Mittnite configuration in `etc/mittnite.d/`
   - PHP-FPM configuration templates in `etc/php-fpm.conf.tmpl` and `etc/php-fpm.d/`

3. **TYPO3 distribution images**: Version-specific TYPO3 installations
   - **TYPO3 13.4** (`13.4/Dockerfile`): Based on `martinhelmich/typo3-base-nginx:8.4`
     - Installs TYPO3 13.4 via Composer (dependencies defined in `composer.json`)
     - Includes `typo3-container-init` extension in `packages/` for bootstrapping
     - Setup automation via TYPO3 CLI command `docker:entrypoint`
     - Mittnite boot job configuration in `etc/mittnite.d/typo3-setup.hcl`
   - **TYPO3 14.0** (`14.0/Dockerfile`): Based on `martinhelmich/typo3-base-nginx:8.4` (work in progress)

### Process Management

The container uses **Mittnite** as the init system and process manager:
- Entry point: `/usr/sbin/mittnite` with command `up --config-dir /etc/mittnite.d`
- Runs both PHP-FPM and Nginx as supervised processes
- Executes boot jobs defined in `.hcl` files (e.g., `typo3-setup.hcl`)

### TYPO3 Auto-Installation (13.4)

TYPO3 setup is automated via the `typo3-container-init` extension:
- **Boot command**: `/var/www/vendor/bin/typo3 docker:entrypoint` runs during container startup
- **TYPO3 extension**: `packages/typo3-container-init/` provides the `EntrypointCommand`
- **Environment control**: `TYPO3_AUTOINSTALL=1` enables auto-installation
- **Configuration templates**: PHP files in `packages/typo3-container-init/Resources/Private/ConfigurationTemplates/` use `getenv()` for environment variables

## Development Commands

### Building Images

Use the helper script to build all images:

```bash
./build-all.sh
```

Or build images individually (base images first, then distribution images):

```bash
# Build base PHP image
docker build -t martinhelmich/typo3-base-php:8.4 ./base-images/php-8.4

# Build base Nginx image
docker build -t martinhelmich/typo3-base-nginx:8.4 ./base-images/nginx-8.4

# Build TYPO3 13.4 distribution
docker build -t martinhelmich/typo3-cloud:13.4 ./13.4
```

### Running TYPO3

Use Docker Compose for local development:

```bash
cd 13.4
docker-compose up
```

Access TYPO3 at http://localhost (default credentials in `docker-compose.yml`)

## Configuration

### Environment Variables

Key environment variables for TYPO3 container:

**Database:**
- `TYPO3_DB_DRIVER`: Database driver (default: mysqli)
- `TYPO3_DB_HOST`: Database hostname
- `TYPO3_DB_USERNAME`: Database user
- `TYPO3_DB_PASSWORD`: Database password
- `TYPO3_DB_DBNAME`: Database name
- `TYPO3_DB_PORT`: Database port (default: 3306)

**Setup:**
- `TYPO3_AUTOINSTALL`: Enable auto-installation (0 or 1, default: 1)
- `TYPO3_SETUP_ADMIN_EMAIL`: Admin email for setup
- `TYPO3_SETUP_ADMIN_USERNAME`: Admin username
- `TYPO3_SETUP_ADMIN_PASSWORD`: Admin password
- `TYPO3_SETUP_CREATE_SITE`: Site URL for initial site creation

**System:**
- `TYPO3_CONTEXT`: Application context (Development or Production)
- `TYPO3_SERVER_TYPE`: Server type identifier
- `TYPO3_ENCRYPTION_KEY`: Encryption key (has default for development, must be changed for production)
- `TYPO3_INSTALL_TOOL_PASSWORDHASH`: Install tool password hash
- `TYPO3_SITE_NAME`: Site name (default: "New TYPO3 Project")
- `TYPO3_CONF_SYS_reverseProxyIP`: Reverse proxy IP configuration

**Redis (optional):**
- `TYPO3_REDIS_HOST`: Redis hostname
- `TYPO3_REDIS_PORT`: Redis port

### Configuration Templates (13.4)

Configuration templates are PHP files in the `typo3-container-init` extension:
- `packages/typo3-container-init/Resources/Private/ConfigurationTemplates/settings.php`: Main TYPO3 settings
- `packages/typo3-container-init/Resources/Private/ConfigurationTemplates/additional.php`: Additional configuration
- `packages/typo3-container-init/Resources/Private/ConfigurationTemplates/base.d/`: Modular configuration (database, logging, redis, trustedhosts)
- Access environment variables via `getenv('VARIABLE_NAME')`
