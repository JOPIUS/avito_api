<?php
/**
 * Рабочий пример поиска резюме через Avito API
 * 
 * Использует правильную авторизацию и поиск резюме
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;

class AvitoResumeSearch {
    private $clientId;
    private $clientSecret;
    private $httpClient;
    private $accessToken;
    
    public function __construct($clientId = 'o5U_f0aNEz09iP-1F-eC', $clientSecret = 'RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy') {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->httpClient = new Client([
            'base_uri' => 'https://api.avito.ru',
            'timeout' => 30
        ]);
    }
    
    public function authenticate() {
        try {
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
            $this->accessToken = $data['access_token'];
            return true;
            
        } catch (Exception $e) {
            echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    public function searchResumes($params) {
        if (!$this->accessToken) {
            echo "❌ Необходима авторизация!\n";
            return false;
        }
        
        try {
            // Строим URL с параметрами
            $queryParams = array_filter($params); // убираем null значения
            $queryString = http_build_query($queryParams);
            
            echo "🔍 Отправляем запрос: GET /job/v1/resumes/?" . $queryString . "\n";
            
            $response = $this->httpClient->get('/job/v1/resumes/?' . $queryString, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken,
                    'Content-Type' => 'application/json'
                ]
            ]);
            
            $data = json_decode($response->getBody()->getContents(), true);
            return $data;
            
        } catch (Exception $e) {
            echo "❌ Ошибка поиска: " . $e->getMessage() . "\n";
            
            // Выводим детали ошибки если есть response
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                $errorBody = $e->getResponse()->getBody()->getContents();
                echo "🔍 Ответ сервера: " . $errorBody . "\n";
            }
            
            return false;
        }
    }
}

try {
    echo "🔍 Начинаем поиск резюме в Avito API...\n\n";
    
    // 1. Создаем поисковик и авторизуемся
    $searcher = new AvitoResumeSearch();
    if (!$searcher->authenticate()) {
        exit(1);
    }
    echo "✅ Авторизация успешна!\n\n";
    
    // 2. Параметры поиска (согласно документации)
    $searchParams = [
        'query' => 'программист',           // Поисковая фраза
        'location' => 637640,               // Москва
        'updated_than' => date('c', strtotime('-7 days')), // За последнюю неделю
        'per_page' => 10,                   // Количество результатов на странице
        'page' => 1,                        // Номер страницы
        'specialization' => 10166           // IT, интернет, телеком
    ];
    
    echo "🔎 Параметры поиска:\n";
    foreach ($searchParams as $key => $value) {
        echo "   - $key: $value\n";
    }
    echo "\n";
    
    // 3. Выполняем поиск
    $result = $searcher->searchResumes($searchParams);
    
    if (!$result) {
        echo "❌ Поиск не удался\n";
        exit(1);
    }
    
    // 4. Обрабатываем результаты
    if (isset($result['resumes'])) {
        $resumes = $result['resumes'];
        $meta = $result['meta'] ?? [];
        $total = isset($meta['pages']) ? $meta['pages'] * $meta['per_page'] : count($resumes);
        
        echo "📊 Найдено резюме: $total\n";
        echo "📄 Показываем первые " . count($resumes) . " результатов:\n\n";
        
        foreach ($resumes as $index => $resume) {
            echo "👤 Резюме #" . ($index + 1) . ":\n";
            echo "   - ID: " . ($resume['id'] ?? 'не указан') . "\n";
            echo "   - Название: " . ($resume['title'] ?? 'не указано') . "\n";
            echo "   - Возраст: " . ($resume['age'] ?? 'не указан') . "\n";
            echo "   - Опыт: " . ($resume['total_experience'] ?? 'не указан') . " лет\n";
            echo "   - Специализация: " . ($resume['specialization']['title'] ?? 'не указана') . "\n";
            echo "   - Образование: " . ($resume['education_level'] ?? 'не указано') . "\n";
            echo "   - Зарплата: " . (isset($resume['salary']) && $resume['salary'] ? number_format($resume['salary']) . ' руб.' : 'не указана') . "\n";
            echo "   - Локация: " . ($resume['location']['title'] ?? 'не указана') . "\n";
            echo "   - Обновлено: " . ($resume['updated_at'] ?? 'не указано') . "\n";
            echo "   - Куплено: " . ($resume['is_purchased'] ? 'Да' : 'Нет') . "\n";
            echo "\n";
        }
        
        echo "🎉 Поиск завершен успешно!\n";
        
    } else {
        echo "⚠️ Неожиданный формат ответа:\n";
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Общая ошибка: " . $e->getMessage() . "\n";
}