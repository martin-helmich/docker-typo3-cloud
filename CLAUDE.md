# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Overview

This repository contains Docker images for TYPO3 CMS in a cloud-native architecture. The project uses a multi-layered approach with base images (PHP and Nginx) and version-specific TYPO3 distributions.

## Architecture

### Image Hierarchy

The Docker image build follows a three-layer hierarchy:

1. **Base PHP image** (`base-images/php-8.4/Dockerfile`): PHP-FPM with TYPO3 dependencies
   - Based on `php:8.4-fpm-bookworm`
   - Includes PHP extensions: mysqli, soap, gd, zip, opcache, intl, pgsql, pdo_pgsql, exif
   - Includes GraphicsMagick for image processing
   - Composer pre-installed

2. **Base Nginx image** (`base-images/nginx-8.4/Dockerfile`): Combines PHP-FPM with Nginx
   - Based on the PHP base image (`martinhelmich/typo3-base-php:8.4`)
   - Includes Mittnite process manager (from GitHub `mittwald/mittnite`)
   - Nginx configured as reverse proxy to PHP-FPM
   - Mittnite configuration in `etc/mittnite.d/`
   - PHP-FPM configuration templates in `etc/php-fpm.conf.tmpl` and `etc/php-fpm.d/`

3. **TYPO3 distribution image** (`13.4/Dockerfile`): Version-specific TYPO3 installation
   - Based on the Nginx base image (`martinhelmich/typo3-base-nginx:8.4`)
   - Installs TYPO3 13.4 via Composer (dependencies defined in `composer.json`)
   - Includes setup automation script (`bin/typo3-docker-setup`)
   - Configuration templates in `templates/config/system/`
   - Mittnite boot job configuration in `etc/mittnite.d/typo3-setup.hcl`

### Process Management

The container uses **Mittnite** as the init system and process manager:
- Entry point: `/usr/sbin/mittnite up --config-dir /etc/mittnite.d`
- Runs both PHP-FPM and Nginx as supervised processes
- Executes boot jobs defined in `.hcl` files (e.g., `typo3-setup.hcl`)

### TYPO3 Auto-Installation

TYPO3 setup is automated via:
- **Boot script**: `bin/typo3-docker-setup` runs during container startup
- **Mittnite probe**: Waits for MySQL to be available before setup
- **Environment control**: `TYPO3_AUTOINSTALL=1` enables auto-installation
- **Configuration templates**: Go templates in `templates/config/system/` are rendered by Mittnite with environment variables

## Development Commands

### Building Images

Build base images first, then distribution images:

```bash
# Build base PHP image
cd base-images/php-8.4
docker build -t martinhelmich/typo3-base-php:8.4 .

# Build base Nginx image
cd base-images/nginx-8.4
docker build -t martinhelmich/typo3-base-nginx:8.4 .

# Build TYPO3 13.4 distribution
cd 13.4
docker build -t typo3:13.4 .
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
- `TYPO3_DB_DRIVER`: Database driver (default: mysqli)
- `TYPO3_DB_HOST`: Database hostname
- `TYPO3_DB_USERNAME`: Database user
- `TYPO3_DB_PASSWORD`: Database password
- `TYPO3_DB_DBNAME`: Database name
- `TYPO3_DB_PORT`: Database port (default: 3306)
- `TYPO3_AUTOINSTALL`: Enable auto-installation (0 or 1)
- `TYPO3_SETUP_ADMIN_EMAIL`: Admin email for setup
- `TYPO3_SETUP_ADMIN_USERNAME`: Admin username
- `TYPO3_SETUP_ADMIN_PASSWORD`: Admin password
- `TYPO3_SETUP_CREATE_SITE`: Site URL for initial site creation
- `TYPO3_ENCRYPTION_KEY`: Encryption key (auto-generated if not set)
- `TYPO3_INSTALL_TOOL_PASSWORD`: Install tool password (auto-generated if not set)

### Configuration Templates

Templates use Go template syntax and are rendered by Mittnite:
- `templates/config/system/settings.template.php`: Main TYPO3 settings
- `templates/config/system/additional.template.php`: Additional configuration
- Access environment variables via `.Env.VARIABLE_NAME`
- Template functions: `bcrypt`, `randBytes`
