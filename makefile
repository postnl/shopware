#
# Makefile
#

.PHONY: help
.DEFAULT_GOAL := help

PLUGIN_NAME=PostNLShopware
PLUGIN_VERSION=`php -r 'echo json_decode(file_get_contents("$(PLUGIN_NAME)/composer.json"))->version;'`
RELEASE_DIR=/var/www/html/.plugins/

help:
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-30s\033[0m %s\n", $$1, $$2}'

# ------------------------------------------------------------------------------------------------------------

install: ## Installs all production dependencies
	@composer install --no-dev
	@{ [ -d src/Resources/app/administration ] && cd src/Resources/app/administration || exit 0; } && { [ -f package.json ] && npm install --production || exit 0; }
	@{ [ -d src/Resources/app/storefront ] && cd src/Resources/app/storefront || exit 0; } && { [ -f package.json ] && npm install --production || exit 0; }

dev: ## Installs all dev dependencies
	@composer install
	@{ [ -d src/Resources/app/administration ] && cd src/Resources/app/administration || exit 0; } && { [ -f package.json ] && npm install || exit 0; }
	@{ [ -d src/Resources/app/storefront ] && cd src/Resources/app/storefront || exit 0; } && { [ -f package.json ] && npm install || exit 0; }

clean: ## Cleans all dependencies
	rm -rf vendor
	rm -rf .exports | true
	rm -rf .reports | true
	@make clean-node

clean-node: ## Removes node_modules
	rm -rf src/Resources/app/administration/node_modules
	rm -rf src/Resources/app/storefront/node_modules

# ------------------------------------------------------------------------------------------------------------

php-syntax-check: ## Starts the PHP syntax checks
	@find . -name '*.php' -not -path "./vendor/*" -not -path "./tests/*" | xargs -n 1 -P4 php -l

php-cs: ## Starts the PHP CodeSniffer compatibility checks
	@php vendor/bin/phpcs -s -p --standard=PHPCompatibility --extensions=php --runtime-set testVersion 8.2-8.5 ./src --exclude=PHPCompatibility.FunctionUse.ArgumentFunctionsReportCurrentValue

php-cs-fix: ## Starts the PHP Coding Standards Fixer
	@php vendor/bin/php-cs-fixer fix --config=./.php-cs-fixer.php

phpinsights: ## Starts the PHPInsights Analyser
	@php vendor/bin/phpinsights analyse --no-interaction

phpstan: ## Starts the PHPStan Analyser
	@php vendor/bin/phpstan analyse -c ./.phpstan.neon

phpunit: ## Starts all Unit Tests
	@XDEBUG_MODE=coverage php vendor/bin/phpunit --configuration=phpunit.xml

infection: ## Starts all Infection/Mutation tests
	@XDEBUG_MODE=coverage php vendor/bin/infection --configuration=./infection.json5 --with-uncovered

infection-covered: ## Starts covered Infection/Mutation tests
	@XDEBUG_MODE=coverage php vendor/bin/infection --configuration=./infection.json5

snippet-validate: ## Tests and verifies all plugin snippets
	@php vendor/bin/phpunuhi validate --report-format=junit --report-output=./.reports/phpunuhi/junit.xml

snippet-export: ## Exports all snippets
	@php vendor/bin/phpunuhi export --dir=./.exports/phpunuhi

snippet-import: ## Imports translation sets
	@php vendor/bin/phpunuhi fix:structure
	@for f in ./.exports/phpunuhi/*; do \
		if [ -f "$$f" ]; then \
			base=$$(basename "$$f"); \
			php vendor/bin/phpunuhi import --set="$${base%.*}" --file="$$f"; \
		fi; \
	done
	@make snippet-validate

# ------------------------------------------------------------------------------------------------------------

pr: ## Prepares everything for a Pull Request
	@make dev
	@make php-syntax-check -B
	@make php-cs -B
	@make phpstan -B
	@make snippet-validate -B

build: ## Builds the package
	@rm -rf src/Resources/app/storefront/dist/storefront
	@mkdir -p src/Resources/app/storefront/dist/storefront
	@cd ../../.. && php bin/console plugin:refresh
	@cd ../../.. && php bin/console plugin:install $(PLUGIN_NAME) --activate --clearCache | true
	@cd ../../.. && php bin/console plugin:refresh
	@cd ../../.. && php bin/console theme:dump
	@cd ../../.. && php bin/console theme:refresh
	@cd ../../.. && PUPPETEER_SKIP_DOWNLOAD=1 ./bin/build-js.sh
	@cd ../../.. && php bin/console theme:refresh

release: ## Create a new release
	@make clean
	@make install
	@make build
	@make zip
	@make copy-release

zip: ## Creates a new ZIP package
	@php update-composer-require.php --shopware="~6.7.0" --env=prod --admin --storefront
	@cd .. && echo "Creating Zip file $(PLUGIN_NAME)-$(PLUGIN_VERSION).zip\n"
	@cd .. && rm -rf $(PLUGIN_NAME)-$(PLUGIN_VERSION).zip
	@cd .. && zip -qq -r -0 $(PLUGIN_NAME)-$(PLUGIN_VERSION).zip $(PLUGIN_NAME)/ -x@$(PLUGIN_NAME)/zip.exclude.lst
	@php update-composer-require.php --shopware="~6.7.0" --env=dev --admin --storefront

copy-release: ## Copies it to the releases directory
	@mkdir -p $(RELEASE_DIR)$(PLUGIN_NAME)
	@cd .. && cp -f $(PLUGIN_NAME)-$(PLUGIN_VERSION).zip $(RELEASE_DIR)$(PLUGIN_NAME)/$(PLUGIN_NAME)-$(PLUGIN_VERSION).zip
