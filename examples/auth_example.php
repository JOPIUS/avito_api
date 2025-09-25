<?php
/**
 * Пример авторизации в Avito API
 * 
 * Демонстрирует как получить access token используя предустановленные ключи
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Swagger\Client\Configuration;
use Swagger\Client\Api\AccessApi;
use GuzzleHttp\Client;

try {
    echo "🚀 Начинаем авторизацию в Avito API...\n";
    
    // 1. Получаем конфигурацию с предустановленными ключами
    $config = Configuration::getDefaultConfiguration();
    
    echo "✅ Client ID: " . $config->getClientId() . "\n";
    echo "✅ Client Secret: " . substr($config->getClientSecret(), 0, 10) . "...\n";
    
    // 2. Создаем HTTP клиент и API для авторизации
    $httpClient = new Client();
    $accessApi = new AccessApi($httpClient, $config);
    
    // 3. Получаем токен доступа через OAuth2
    echo "🔑 Получаем access token...\n";
    $result = $accessApi->getAccessToken(
        "client_credentials", 
        $config->getClientId(),
        $config->getClientSecret()
    );
    
    // 4. Устанавливаем полученный токен в конфигурацию
    $accessToken = $result->getResult()->getAccessToken();
    $config->setAccessToken($accessToken);
    
    echo "✅ Авторизация успешна!\n";
    echo "🎉 Access Token: " . substr($accessToken, 0, 20) . "...\n";
    echo "⏰ Expires in: " . $result->getResult()->getExpiresIn() . " секунд\n";
    
} catch (Exception $e) {
    echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
    echo "🔍 Детали: " . $e->getTraceAsString() . "\n";
}