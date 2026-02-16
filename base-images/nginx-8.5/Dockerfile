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

FROM golang:1.24 AS mittnite-builder

ENV MITTNITE_VERSION="v1.10.8-0.20250502092525-0c83515dbe87"

RUN go install github.com/mittwald/mittnite@${MITTNITE_VERSION}

FROM martinhelmich/typo3-base-php:8.5
LABEL maintainer="Martin Helmich <martin.helmich@typo3.org>"

ENV MITTNITE_VERSION="1.10.7"

RUN apt-get update && \
    apt-get upgrade -y && \
    apt-get install -y --no-install-recommends \
        nginx && \
    # Clean up
    apt-get clean && \
    apt-get -y purge \
        libxml2-dev libfreetype6-dev \
        libjpeg62-turbo-dev \
        libmcrypt-dev \
        libpng-dev \
        libzip-dev \
        zlib1g-dev && \
    rm -rf /var/lib/apt/lists/*

RUN mkdir -p /run/php

COPY --from=mittnite-builder /go/bin/mittnite /usr/sbin/mittnite
COPY etc/mittnite.d /etc/mittnite.d
COPY etc/php-fpm.conf.tmpl /etc/php-fpm.conf.tmpl
COPY etc/php-fpm.d /etc/php-fpm.d
COPY etc/nginx/sites-enabled /etc/nginx/sites-enabled
COPY etc/nginx/nginx.conf /etc/nginx/nginx.conf

ENTRYPOINT ["/usr/sbin/mittnite"]
CMD ["up","--config-dir", "/etc/mittnite.d"]