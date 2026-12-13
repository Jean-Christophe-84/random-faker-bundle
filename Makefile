PHP ?= 8.4
UID := $(shell id -u)
GID := $(shell id -g)

DOCKER_RUN = docker run --rm -t -u $(UID):$(GID) -v $(CURDIR):/app -w /app -e COMPOSER_HOME=/tmp/composer
PHP_RUN = $(DOCKER_RUN) php:$(PHP)-cli php
COMPOSER_RUN = $(DOCKER_RUN) composer:2

.PHONY: install update validate lint cs cs-fix rector rector-fix stan audit normalize qa test

install:
	$(COMPOSER_RUN) install --ignore-platform-req=ext-* --no-interaction

update:
	$(COMPOSER_RUN) update --ignore-platform-req=ext-* --no-interaction

validate:
	$(COMPOSER_RUN) validate --strict

lint:
	$(DOCKER_RUN) php:$(PHP)-cli sh -c 'find src -name "*.php" -print0 | xargs -0 -n1 php -l > /dev/null && echo "Syntaxe OK"'

cs:
	$(PHP_RUN) vendor/bin/php-cs-fixer fix --dry-run --diff

cs-fix:
	$(PHP_RUN) vendor/bin/php-cs-fixer fix

rector:
	$(PHP_RUN) vendor/bin/rector process --dry-run

rector-fix:
	$(PHP_RUN) vendor/bin/rector process

stan:
	$(PHP_RUN) vendor/bin/phpstan analyse --memory-limit=1G

audit:
	$(COMPOSER_RUN) audit

normalize:
	$(COMPOSER_RUN) normalize --dry-run

qa: validate normalize audit lint cs rector stan test

test:
	$(PHP_RUN) vendor/bin/phpunit
