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

WORKDIR /var/www

COPY composer.json /var/www/composer.json
RUN mkdir packages && \
    composer install --no-dev && \
    mkdir -p var config/system && \
    chown www-data:www-data var public

COPY bin/typo3-docker-setup /usr/local/bin/typo3-docker-setup
COPY templates /usr/share/typo3/templates
COPY etc/mittnite.d/typo3-setup.hcl /etc/mittnite.d/typo3-setup.hcl
