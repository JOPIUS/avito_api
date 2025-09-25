# Makefile для Avito API парсера
.PHONY: help install test lint fix analyze run-parser clean

help: ## Показать справку
	@echo "Доступные команды:"
	@echo "  install     - Установить зависимости"
	@echo "  test        - Запустить тесты"  
	@echo "  lint        - Проверить код (PHP CS Fixer dry-run)"
	@echo "  fix         - Исправить стиль кода"
	@echo "  analyze     - Статический анализ (PHPStan)"
	@echo "  run-parser  - Запустить интерактивный парсер"
	@echo "  auth-test   - Тест авторизации API"
	@echo "  clean       - Очистить временные файлы"

install: ## Установить зависимости
	composer install --optimize-autoloader

test: ## Запустить тесты
	vendor/bin/phpunit

lint: ## Проверить стиль кода (без изменений)
	vendor/bin/php-cs-fixer fix --dry-run --diff

fix: ## Исправить стиль кода
	vendor/bin/php-cs-fixer fix

analyze: ## Статический анализ
	vendor/bin/phpstan analyse

run-parser: ## Запустить интерактивный парсер резюме
	php cli/resume_parser_interactive.php

auth-test: ## Тест авторизации в API
	php examples/correct_auth_example.php

search-test: ## Тест поиска резюме
	php examples/working_resume_search.php

clean: ## Очистить временные файлы
	rm -f *.json *.csv
	rm -rf vendor/
	rm -f composer.lock