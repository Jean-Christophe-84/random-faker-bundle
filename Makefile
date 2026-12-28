# Executables
PHP ?= 8.4
UID := $(shell id -u)
GID := $(shell id -g)

DOCKER_RUN = docker run --rm -t -u $(UID):$(GID) -v $(CURDIR):/app -w /app -e COMPOSER_HOME=/tmp/composer
EXEC_PHP   = $(DOCKER_RUN) php:$(PHP)-cli php
COMPOSER   = $(DOCKER_RUN) composer:2

# Executables: vendors
PHPUNIT      = vendor/bin/phpunit
RECTOR       = vendor/bin/rector
PHPSTAN      = vendor/bin/phpstan
PHP_CS_FIXER = vendor/bin/php-cs-fixer

# Misc
.DEFAULT_GOAL = help
.PHONY        : help composer-install composer-update composer-update-patch composer-validate composer-normalize composer-audit \
                composer-outdated composer-outdated-minor composer-outdated-patch composer-outdated-major composer-outdated-strict \
                lint rector-list rector cs-list cs phpstan test qa

## —— Harder, Better, Faster, Stronger  ———————————————————————————————————
help: ## Outputs this help screen
	@grep -E '(^[a-zA-Z0-9_-]+:.*?##.*$$)|(^##)' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}{printf "\033[32m%-30s\033[0m %s\n", $$1, $$2}' | sed -e 's/\[32m##/[33m/'

## —— Composer ——————————————————————————————————————————————————————————————
composer-install: ## Install vendors (PHP=8.1 to use another PHP version)
	$(COMPOSER) install --ignore-platform-req=ext-* --no-interaction

composer-update: ## Update vendors (composer.json constraints are left as they are)
	$(COMPOSER) update --ignore-platform-req=ext-* --no-interaction

composer-update-patch: ## Update vendors with patch versions only
	$(COMPOSER) update --patch-only --ignore-platform-req=ext-* --no-interaction

composer-validate: ## Validate composer.json strictly
	$(COMPOSER) validate --strict

composer-normalize: ## Check that composer.json is normalized
	$(COMPOSER) normalize --dry-run

composer-audit: ## Check vendors for security advisories and abandoned packages
	$(COMPOSER) audit

composer-outdated: ## List outdated direct dependencies (! minor or patch, ~ major)
	$(COMPOSER) outdated --direct

composer-outdated-minor: ## List direct dependencies with a minor or patch update
	$(COMPOSER) outdated --direct --minor-only

composer-outdated-patch: ## List direct dependencies with a patch update only
	$(COMPOSER) outdated --direct --patch-only

composer-outdated-major: ## List direct dependencies with a new major version (constraint to change by hand)
	$(COMPOSER) outdated --direct --major-only

composer-outdated-strict: ## Fail if a direct dependency is outdated
	$(COMPOSER) outdated --direct --strict

## —— Lint ——————————————————————————————————————————————————————————————————
lint: ## Check the PHP syntax of src/
	$(DOCKER_RUN) php:$(PHP)-cli sh -c 'find src -name "*.php" -print0 | xargs -0 -n1 php -l > /dev/null && echo "Syntaxe OK"'

## —— Rector ————————————————————————————————————————————————————————————————
rector-list: ## Show the Rector changes without applying them
	$(EXEC_PHP) $(RECTOR) process --dry-run

rector: ## Apply the Rector changes
	$(EXEC_PHP) $(RECTOR) process

## —— PHP CS Fixer ——————————————————————————————————————————————————————————
cs-list: ## Show the coding standard fixes without applying them
	$(EXEC_PHP) $(PHP_CS_FIXER) fix --dry-run --diff

cs: ## Fix the coding standard
	$(EXEC_PHP) $(PHP_CS_FIXER) fix

## —— PHPStan ———————————————————————————————————————————————————————————————
phpstan: ## Run PHPStan static analysis (level max)
	$(EXEC_PHP) $(PHPSTAN) analyse --memory-limit=1G

## —— Tests —————————————————————————————————————————————————————————————————
test: ## Run PHPUnit (DATABASE_URL is not passed: in-memory SQLite)
	$(EXEC_PHP) $(PHPUNIT)

## —— QA ————————————————————————————————————————————————————————————————————
qa: composer-validate composer-normalize composer-audit lint cs-list rector-list phpstan test ## Run every check, as the CI does
