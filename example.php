<?php
/**
 * Пример использования Avito API с предустановленными ключами
 * 
 * Этот пример показывает, как быстро начать работу с API, используя 
 * предварительно настроенные Client ID и Client Secret.
 */

require_once(__DIR__ . '/vendor/autoload.php');

try {
    // Создаем конфигурацию с предустановленными ключами
    $config = Swagger\Client\Configuration::getDefaultConfiguration();
    
    // Выводим информацию о используемых ключах
    echo "Используемые ключи API:\n";
    echo "Client ID: " . $config->getClientId() . "\n";
    echo "Client Secret: " . substr($config->getClientSecret(), 0, 10) . "...\n\n";
    
    // Создаем экземпляр API для получения токена доступа
    $accessApi = new Swagger\Client\Api\AccessApi(
        new GuzzleHttp\Client(),
        $config
    );
    
    // Получаем access token
    echo "Получение access token...\n";
    $result = $accessApi->getAccessToken(
        "client_credentials",
        $config->getClientId(),
        $config->getClientSecret()
    );
    
    echo "Access token получен успешно!\n";
    $tokenResult = $result->getResult();
    echo "Token: " . substr($tokenResult->getAccessToken(), 0, 20) . "...\n";
    echo "Expires in: " . $tokenResult->getExpiresIn() . " секунд\n\n";
    
    // Устанавливаем полученный токен в конфигурацию для дальнейшего использования
    $config->setAccessToken($tokenResult->getAccessToken());
    
    // Теперь можно использовать другие API с авторизацией
    echo "Конфигурация готова для использования других API методов!\n";
    
    // Пример создания других API экземпляров
    $itemApi = new Swagger\Client\Api\ItemApi(new GuzzleHttp\Client(), $config);
    $autotekaApi = new Swagger\Client\Api\AutotekaApi(new GuzzleHttp\Client(), $config);
    $jobApi = new Swagger\Client\Api\JobApi(new GuzzleHttp\Client(), $config);
    $realtyApi = new Swagger\Client\Api\RealtyApi(new GuzzleHttp\Client(), $config);
    
    echo "Все API экземпляры созданы и готовы к использованию.\n";
    
} catch (Exception $e) {
    echo 'Ошибка: ' . $e->getMessage() . "\n";
    echo 'Файл: ' . $e->getFile() . ':' . $e->getLine() . "\n";
}