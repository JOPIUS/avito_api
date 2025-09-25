# 🛠️ Инструменты разработчика Avito API Parser

## 📦 Установленные зависимости

### Основные зависимости (Production)
- **PHP 8.4.12** - основная версия PHP
- **GuzzleHTTP 6.5.8** - HTTP клиент для API запросов
- **Swagger Client** - автогенерированный SDK для Avito API

### Инструменты разработки (Development)
- **PHPUnit 9.5.0** - фреймворк для тестирования
- **PHP CS Fixer 3.88.0** - инструмент для форматирования кода
- **PHPStan 2.1.29** - статический анализатор кода

## 🚀 Быстрые команды

### Windows PowerShell
```powershell
# Показать справку
.\manage.ps1 help

# Установить зависимости
.\manage.ps1 install

# Запустить парсер
.\manage.ps1 run-parser

# Тест авторизации
.\manage.ps1 auth-test

# Проверить код
.\manage.ps1 lint

# Исправить стиль кода  
.\manage.ps1 fix

# Статический анализ
.\manage.ps1 analyze
```

### Make (если установлен)
```bash
make help           # Справка
make install        # Установка зависимостей
make run-parser     # Запуск парсера
make test          # Тесты
make lint          # Проверка кода
make fix           # Исправление стиля
make analyze       # Статический анализ
```

### Прямые команды PHP
```bash
# Запуск парсера
php cli/resume_parser_interactive.php

# Тест авторизации
php examples/correct_auth_example.php

# Тест поиска
php examples/working_resume_search.php

# Проверка синтаксиса
php -l cli/resume_parser_interactive.php

# Запуск тестов
vendor/bin/phpunit

# Проверка стиля кода
vendor/bin/php-cs-fixer fix --dry-run --diff

# Исправление стиля кода
vendor/bin/php-cs-fixer fix

# Статический анализ
vendor/bin/phpstan analyse
```

## 📋 Структура проекта

```
avito_api/
├── cli/                          # CLI скрипты
│   ├── resume_parser_interactive.php  # Интерактивный парсер (ОСНОВНОЙ)
│   ├── main.php                       # Базовый CLI
│   ├── multithreaded.php              # Многопоточный парсер
│   ├── batch_search.php               # Массовый поиск
│   └── interactive.php                # Простой интерактивный режим
├── examples/                     # Примеры использования
│   ├── correct_auth_example.php       # Тест авторизации
│   └── working_resume_search.php      # Тест поиска
├── data/                         # Справочные данные
│   ├── locations_full.php             # 3730 локаций
│   └── specializations.php            # 25 специализаций
├── lib/                          # Swagger SDK (автогенерированный)
├── docs/                         # API документация
├── vendor/                       # Зависимости Composer
├── .php-cs-fixer.php            # Конфиг PHP CS Fixer
├── phpstan.neon                 # Конфиг PHPStan
├── phpunit.xml                  # Конфиг PHPUnit
├── manage.ps1                   # PowerShell управление
├── Makefile                     # Make команды
└── start_interactive.bat        # Быстрый запуск (Windows)
```

## 🔧 Конфигурация инструментов

### PHP CS Fixer (.php-cs-fixer.php)
- PSR-12 стандарт кодирования
- Короткий синтаксис массивов
- Сортировка imports
- Удаление неиспользуемых imports

### PHPStan (phpstan.neon)
- Уровень анализа: 5 (из 8)
- Анализирует папки: cli, examples, lib
- Игнорирует vendor и test

### PHPUnit (phpunit.xml)
- Автозагрузка через vendor/autoload.php
- Тестирует папки: test/Api, test/Model
- Покрытие кода: lib/Api, lib/Model

## 🎯 Workflow разработки

### 1. Установка окружения
```bash
# Клонирование (если нужно)
git clone <repository>

# Установка зависимостей
composer install

# Или через PowerShell
.\manage.ps1 install
```

### 2. Разработка
```bash
# Запуск парсера для тестирования
php cli/resume_parser_interactive.php

# Проверка синтаксиса
php -l <file.php>

# Форматирование кода
vendor/bin/php-cs-fixer fix
```

### 3. Тестирование
```bash
# Тест авторизации
php examples/correct_auth_example.php

# Тест поиска резюме  
php examples/working_resume_search.php

# Статический анализ
vendor/bin/phpstan analyse
```

### 4. Коммит изменений
```bash
# Проверка перед коммитом
vendor/bin/php-cs-fixer fix --dry-run
vendor/bin/phpstan analyse

# Если все ОК - коммит
git add .
git commit -m "Описание изменений"
```

## 📊 Полезные команды для дебага

### Проверка PHP окружения
```bash
php -v                    # Версия PHP
php -m                    # Установленные модули
php -i | grep curl        # Проверка curl
php -i | grep json        # Проверка json
php -i | grep mbstring    # Проверка mbstring
```

### Composer диагностика
```bash
composer diagnose         # Проверка окружения
composer validate         # Валидация composer.json
composer show            # Список пакетов
composer outdated        # Устаревшие пакеты
```

### Анализ кода
```bash
# Детальный анализ файла
vendor/bin/phpstan analyse cli/resume_parser_interactive.php -v

# Проверка одного файла на стиль
vendor/bin/php-cs-fixer fix cli/resume_parser_interactive.php --dry-run --diff
```

Все инструменты настроены и готовы к использованию! 🎉