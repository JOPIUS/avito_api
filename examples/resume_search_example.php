<?php
/**
 * Пример поиска резюме через Avito API
 * 
 * Демонстрирует как искать резюме по различным критериям
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Swagger\Client\Configuration;
use Swagger\Client\Api\AccessApi;
use Swagger\Client\Api\JobApi;
use GuzzleHttp\Client;

try {
    echo "🔍 Начинаем поиск резюме в Avito API...\n";
    
    // 1. Авторизация
    $config = Configuration::getDefaultConfiguration();
    $httpClient = new Client();
    $accessApi = new AccessApi($httpClient, $config);
    
    $result = $accessApi->getAccessToken(
        "client_credentials", 
        $config->getClientId(),
        $config->getClientSecret()
    );
    
    $config->setAccessToken($result->getResult()->getAccessToken());
    echo "✅ Авторизация успешна!\n";
    
    // 2. Создаем API для работы с вакансиями/резюме
    $jobApi = new JobApi($httpClient, $config);
    
    // 3. Параметры поиска
    $searchParams = [
        'query' => 'программист',           // Поисковая фраза
        'location_id' => 637640,            // Москва
        'updated_from' => date('c', strtotime('-7 days')), // За последнюю неделю
        'limit' => 10,                      // Количество результатов
        'offset' => 0,                      // Смещение для пагинации
        'sort' => 'updated_at'              // Сортировка по дате обновления
    ];
    
    echo "🔎 Ищем резюме с параметрами:\n";
    echo "   - Запрос: " . $searchParams['query'] . "\n";
    echo "   - Локация: " . $searchParams['location_id'] . " (Москва)\n";
    echo "   - Обновлено с: " . $searchParams['updated_from'] . "\n";
    echo "   - Лимит: " . $searchParams['limit'] . "\n";
    
    // 4. Выполняем поиск
    $searchResult = $jobApi->getResumes(
        $searchParams['query'],
        $searchParams['location_id'],
        null, // location_name
        null, // category_id
        null, // salary_min
        null, // salary_max
        null, // experience_id
        null, // education_id
        null, // age_min
        null, // age_max
        null, // gender_id
        null, // citizenship_id
        null, // ready_for_business_trip
        null, // has_automobile
        null, // medical_book
        null, // schedule_id
        $searchParams['updated_from'],
        null, // created_from
        $searchParams['sort'],
        $searchParams['limit'],
        $searchParams['offset']
    );
    
    // 5. Обрабатываем результаты
    $resumes = $searchResult->getResult()->getResumes();
    $total = $searchResult->getResult()->getCount();
    
    echo "📊 Найдено резюме: " . $total . "\n";
    echo "📄 Показываем первые " . count($resumes) . " результатов:\n\n";
    
    foreach ($resumes as $index => $resume) {
        echo "👤 Резюме #" . ($index + 1) . ":\n";
        echo "   - ID: " . $resume->getId() . "\n";
        echo "   - Название: " . $resume->getTitle() . "\n";
        echo "   - Возраст: " . ($resume->getAge() ?? 'не указан') . "\n";
        echo "   - Опыт: " . ($resume->getExperience() ? $resume->getExperience()->getName() : 'не указан') . "\n";
        echo "   - Зарплата: " . ($resume->getSalary() ? $resume->getSalary() . ' руб.' : 'не указана') . "\n";
        echo "   - Обновлено: " . $resume->getUpdatedAt() . "\n";
        echo "   - URL: " . $resume->getUrl() . "\n";
        echo "\n";
    }
    
    echo "🎉 Поиск завершен успешно!\n";
    
} catch (Exception $e) {
    echo "❌ Ошибка поиска: " . $e->getMessage() . "\n";
    echo "🔍 Детали: " . $e->getTraceAsString() . "\n";
}