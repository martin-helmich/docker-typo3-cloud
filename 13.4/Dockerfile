# syntax=docker/dockerfile:1
# check=skip=SecretsUsedInArgOrEnv

# Docker image for TYPO3 CMS
# Copyright (C) 2016-2025  Martin Helmich <martin.helmich@typo3.org>
#                          and contributors <https://github.com/martin-helmich/docker-typo3-cloudnative/graphs/contributors>
#
# This program is free software: you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with this program.  If not, see <https://www.gnu.org/licenses/>.

FROM martinhelmich/typo3-base-nginx:8.4
LABEL maintainer="Martin Helmich <martin.helmich@typo3.org>"

ENV TYPO3_SERVER_TYPE=other
ENV TYPO3_AUTOINSTALL=1

# Having a default encryption key is a compromise to make the image work out of the box.
# When run in production mode, the entrypoint script will enforce that this value is overridden by the user.
ENV TYPO3_ENCRYPTION_KEY=CHANGE_THIS_FOR_PRODUCTION

ENV TYPO3_CONTEXT=Development

WORKDIR /var/www

COPY composer.json /var/www/composer.json
COPY packages /var/www/packages

RUN composer install --no-dev && \
    mkdir -p var config/system && \
    chown www-data:www-data var public

RUN mkdir -p /var/log/typo3 && \
    touch /var/log/typo3/error.log && \
    chown -R www-data:www-data /var/log/typo3

COPY etc/mittnite.d/typo3-setup.hcl /etc/mittnite.d/typo3-setup.hcl
