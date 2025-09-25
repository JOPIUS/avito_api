<?php
/**
 * Правильная авторизация в Avito API
 * 
 * Использует корректный POST запрос к /token с данными в теле
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;

class AvitoAuth {
    private $clientId;
    private $clientSecret;
    private $httpClient;
    
    public function __construct($clientId = 'o5U_f0aNEz09iP-1F-eC', $clientSecret = 'RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy') {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->httpClient = new Client([
            'base_uri' => 'https://api.avito.ru',
            'timeout' => 30
        ]);
    }
    
    public function getAccessToken() {
        try {
            echo "🔑 Отправляем POST запрос к /token...\n";
            
            $response = $this->httpClient->post('/token', [
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret
                ],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded'
                ]
            ]);
            
            $data = json_decode($response->getBody()->getContents(), true);
            return $data;
            
        } catch (Exception $e) {
            echo "❌ Ошибка: " . $e->getMessage() . "\n";
            return false;
        }
    }
}

try {
    echo "🚀 Начинаем правильную авторизацию в Avito API...\n";
    
    $auth = new AvitoAuth();
    $result = $auth->getAccessToken();
    
    if ($result) {
        echo "✅ Авторизация успешна!\n";
        echo "🎉 Access Token: " . substr($result['access_token'], 0, 20) . "...\n";
        echo "⏰ Expires in: " . $result['expires_in'] . " секунд\n";
        echo "🔑 Token type: " . $result['token_type'] . "\n";
    } else {
        echo "❌ Авторизация не удалась\n";
    }
    
} catch (Exception $e) {
    echo "❌ Общая ошибка: " . $e->getMessage() . "\n";
}