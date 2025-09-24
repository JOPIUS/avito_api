# Copilot Instructions для Avito API

## Обзор проекта

Это PHP SDK для работы с Avito API для бизнеса, сгенерированный через Swagger Codegen. Библиотека предоставляет готовые классы для взаимодействия с различными сервисами Avito.

## Предустановленная конфигурация

**ВАЖНО**: Библиотека содержит предустановленные API ключи в `lib/Configuration.php`:
- **Client ID**: `o5U_f0aNEz09iP-1F-eC` 
- **Client Secret**: `RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy`

Используйте методы `$config->getClientId()` и `$config->getClientSecret()` для получения этих значений.

## Архитектура кодовой базы

### Основные компоненты
- `lib/Api/` - API классы для различных сервисов (AccessApi, ItemApi, AutotekaApi, JobApi, RealtyApi)
- `lib/Model/` - Data Transfer Objects для запросов и ответов
- `lib/Configuration.php` - Центральная конфигурация с предустановленными ключами
- `docs/` - Автогенерированная документация по API

### Типичный workflow
1. Создать `Configuration` с предустановленными ключами
2. Получить access token через `AccessApi->getAccessToken()`
3. Установить токен в конфигурацию через `$config->setAccessToken()`
4. Использовать остальные API с авторизованной конфигурацией

## Паттерны использования

### Инициализация с предустановленными ключами
```php
$config = Swagger\Client\Configuration::getDefaultConfiguration();
$accessApi = new Swagger\Client\Api\AccessApi(new GuzzleHttp\Client(), $config);
$result = $accessApi->getAccessToken("client_credentials", $config->getClientId(), $config->getClientSecret());
```

### Работа с ответами API
Ответы имеют вложенную структуру: `InlineResponse200->getResult()->getAccessToken()`

### Обработка ошибок
Все API методы выбрасывают `Swagger\Client\ApiException` при ошибках HTTP.

## Конвенции проекта

- Все классы используют namespace `Swagger\Client\`
- API классы находятся в `Swagger\Client\Api\`
- Модели данных в `Swagger\Client\Model\`
- Автогенерированный код НЕ редактируется вручную
- Конфигурация централизована в одном классе

## Команды разработки

### Установка зависимостей
```bash
composer install
```

### Запуск тестов
```bash
./vendor/bin/phpunit
```

### Быстрый старт
Используйте `example.php` для демонстрации базового использования с предустановленными ключами.

## Интеграции

- **HTTP клиент**: GuzzleHttp (v6.2+)
- **Авторизация**: OAuth2 client_credentials flow
- **Формат данных**: JSON API
- **Документация**: Swagger/OpenAPI 3.0

## Особенности API Avito

- Требуется получение временного access token для каждой сессии
- API endpoints покрывают: объявления, автотека отчеты, резюме, недвижимость
- Base URL: `https://api.avito.ru/`
- Поддержка пагинации в некоторых методах