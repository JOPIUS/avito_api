<?php
/**
 * ИНТЕРАКТИВНЫЙ ПОИСК РЕЗЮМЕ AVITO API (20 ПОТОКОВ)
 * Поиск по нескольким фразам с объединением и уникализацией результатов
 * 
 * Использование: php launcher.php
 */

require_once __DIR__ . '/vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Request;

class InteractiveAvitoParser {
    private $client;
    private $accessToken;
    private $results = [];
    private $uniqueResumes = [];
    private $stats = ['total_requests' => 0, 'successful_requests' => 0, 'errors' => 0];
    
    public function __construct() {
        $this->showHeader();
        $this->authenticate();
    }
    
    private function showHeader() {
        system('cls');
        echo "🎯 AVITO API - ИНТЕРАКТИВНЫЙ ПОИСК РЕЗЮМЕ\n";
        echo str_repeat("=", 60) . "\n";
        echo "⚡ Многопоточный поиск (20 потоков)\n";
        echo "🔍 Поиск по нескольким фразам через запятую\n";
        echo "🎯 Автоматическое объединение и уникализация\n";
        echo str_repeat("=", 60) . "\n\n";
    }
    
    private function authenticate() {
        echo "🔐 Авторизация...\n";
        
        require_once __DIR__ . '/lib/Configuration.php';
        $config = new Configuration();
        $this->client = new Client([
            'timeout' => 30,
            'verify' => false
        ]);
        
        try {
            $response = $this->client->post($config->getHost() . '/token/', [
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $config->getClientId(),
                    'client_secret' => $config->getClientSecret()
                ]
            ]);
            
            $data = json_decode($response->getBody(), true);
            $this->accessToken = $data['access_token'];
            echo "✅ Авторизация успешна!\n\n";
            
        } catch (Exception $e) {
            echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    public function run() {
        // Интерактивный сбор параметров
        $searchParams = $this->collectSearchParams();
        
        // Разбиваем поисковую фразу на отдельные фразы
        $searchQueries = $this->parseSearchQueries($searchParams['query']);
        
        echo "\n🚀 ЗАПУСК МНОГОПОТОЧНОГО ПОИСКА (20 потоков)\n";
        echo str_repeat("=", 50) . "\n";
        echo "📋 Фраз для поиска: " . count($searchQueries) . "\n";
        echo "⚡ Потоков на фразу: 20\n";
        echo "🎯 Общее количество потоков: " . (count($searchQueries) * 20) . "\n\n";
        
        // Выполняем поиск по каждой фразе
        foreach ($searchQueries as $index => $query) {
            $queryNum = $index + 1;
            echo "🔍 Поиск $queryNum/" . count($searchQueries) . ": \"$query\"\n";
            echo str_repeat("-", 40) . "\n";
            
            $currentParams = $searchParams;
            $currentParams['query'] = $query;
            
            $queryResults = $this->searchMultithreaded($currentParams, 20);
            $this->mergeResults($queryResults);
            
            echo "📊 Найдено резюме для \"$query\": " . count($queryResults) . "\n";
            echo "📊 Уникальных резюме всего: " . count($this->uniqueResumes) . "\n\n";
            
            // Пауза между фразами
            if ($queryNum < count($searchQueries)) {
                echo "⏳ Пауза 5 секунд перед следующей фразой...\n\n";
                sleep(5);
            }
        }
        
        $this->showFinalResults();
        $this->exportResults();
    }
    
    private function collectSearchParams() {
        require_once __DIR__ . '/data/locations.php';
        require_once __DIR__ . '/data/specializations.php';
        
        $params = [];
        
        // 1. Поисковые фразы (через запятую)
        echo "🔍 Введите поисковые фразы через запятую:\n";
        echo "   Пример: php разработчик, программист php, backend developer\n";
        echo "🎯 Поисковые фразы: ";
        $params['query'] = trim(fgets(STDIN));
        
        // 2. Локация
        echo "\n🌍 Поиск города (введите часть названия или Enter для всех городов): ";
        $locationInput = trim(fgets(STDIN));
        
        if (!empty($locationInput)) {
            $foundLocations = $this->searchLocations($locationInput);
            
            if (count($foundLocations) == 1) {
                $params['location'] = array_keys($foundLocations)[0];
                echo "✅ Выбран город: " . array_values($foundLocations)[0] . "\n";
            } elseif (count($foundLocations) > 1) {
                echo "Найденные города:\n";
                $locationList = [];
                $counter = 1;
                
                foreach ($foundLocations as $id => $name) {
                    echo "$counter. $name (ID: $id)\n";
                    $locationList[$counter] = $id;
                    $counter++;
                    
                    if ($counter > 10) {
                        echo "... и еще " . (count($foundLocations) - 10) . " городов\n";
                        break;
                    }
                }
                
                echo "Выберите номер города (или Enter для всех городов): ";
                $choice = trim(fgets(STDIN));
                
                if (!empty($choice) && isset($locationList[(int)$choice])) {
                    $params['location'] = $locationList[(int)$choice];
                    echo "✅ Выбран город: " . $foundLocations[$params['location']] . "\n";
                }
            } else {
                echo "❌ Города не найдены. Поиск по всем городам.\n";
            }
        }
        
        // 3. Специализация
        echo "\n🏷️ Поиск специализации (введите часть названия или Enter для пропуска): ";
        $specializationInput = trim(fgets(STDIN));
        
        if (!empty($specializationInput)) {
            $foundSpecs = $this->searchSpecializations($specializationInput);
            
            if (count($foundSpecs) == 1) {
                $params['specialization'] = array_keys($foundSpecs)[0];
                echo "✅ Выбрана специализация: " . array_values($foundSpecs)[0] . "\n";
            } elseif (count($foundSpecs) > 1) {
                echo "Найденные специализации:\n";
                $specList = [];
                $counter = 1;
                
                foreach ($foundSpecs as $id => $name) {
                    echo "$counter. $name (ID: $id)\n";
                    $specList[$counter] = $id;
                    $counter++;
                }
                
                echo "Выберите номер специализации: ";
                $choice = trim(fgets(STDIN));
                
                if (!empty($choice) && isset($specList[(int)$choice])) {
                    $params['specialization'] = $specList[(int)$choice];
                    echo "✅ Выбрана специализация: " . $foundSpecs[$params['specialization']] . "\n";
                }
            }
        }
        
        // 4. Дополнительные фильтры
        echo "\n⚙️ ДОПОЛНИТЕЛЬНЫЕ ФИЛЬТРЫ (Enter для пропуска):\n";
        
        echo "Минимальный возраст: ";
        $ageMin = trim(fgets(STDIN));
        if (!empty($ageMin)) $params['age_min'] = (int)$ageMin;
        
        echo "Максимальный возраст: ";
        $ageMax = trim(fgets(STDIN));
        if (!empty($ageMax)) $params['age_max'] = (int)$ageMax;
        
        echo "Минимальная зарплата: ";
        $salaryMin = trim(fgets(STDIN));
        if (!empty($salaryMin)) $params['salary_min'] = (int)$salaryMin;
        
        echo "Минимальный опыт (лет): ";
        $expMin = trim(fgets(STDIN));
        if (!empty($expMin)) $params['experience_min'] = (int)$expMin;
        
        return $params;
    }
    
    private function parseSearchQueries($queryString) {
        // Разбиваем строку по запятым и очищаем от пробелов
        $queries = array_map('trim', explode(',', $queryString));
        
        // Удаляем пустые элементы
        $queries = array_filter($queries, function($query) {
            return !empty($query);
        });
        
        return $queries;
    }
    
    private function searchLocations($search) {
        require_once __DIR__ . '/data/locations.php';
        
        $found = [];
        $search = mb_strtolower($search);
        
        foreach ($locations as $id => $name) {
            if (mb_strpos(mb_strtolower($name), $search) !== false) {
                $found[$id] = $name;
            }
        }
        
        return $found;
    }
    
    private function searchSpecializations($search) {
        require_once __DIR__ . '/data/specializations.php';
        
        $found = [];
        $search = mb_strtolower($search);
        
        foreach ($specializations as $id => $name) {
            if (mb_strpos(mb_strtolower($name), $search) !== false) {
                $found[$id] = $name;
            }
        }
        
        return $found;
    }
    
    private function searchMultithreaded($params, $threads = 20) {
        $requests = [];
        $results = [];
        
        // Создаем 20 запросов для параллельной обработки
        for ($i = 0; $i < $threads; $i++) {
            $requestParams = array_merge($params, ['page' => $i + 1]);
            $url = $this->buildUrl($requestParams);
            
            $requests[] = new Request('GET', $url, [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ]);
        }
        
        // Выполняем параллельные запросы
        $pool = new Pool($this->client, $requests, [
            'concurrency' => $threads,
            'fulfilled' => function ($response, $index) use (&$results) {
                $this->stats['successful_requests']++;
                
                try {
                    $data = json_decode($response->getBody(), true);
                    
                    if (isset($data['result']['items'])) {
                        foreach ($data['result']['items'] as $resume) {
                            $results[] = $resume;
                        }
                    }
                } catch (Exception $e) {
                    $this->stats['errors']++;
                    echo "⚠️ Ошибка обработки ответа: " . $e->getMessage() . "\n";
                }
            },
            'rejected' => function ($reason, $index) {
                $this->stats['errors']++;
                echo "⚠️ Ошибка запроса $index: " . $reason->getMessage() . "\n";
            }
        ]);
        
        $promise = $pool->promise();
        $promise->wait();
        
        $this->stats['total_requests'] += $threads;
        
        return $results;
    }
    
    private function buildUrl($params) {
        require_once __DIR__ . '/lib/Configuration.php';
        $config = new Configuration();
        $baseUrl = $config->getHost() . '/job/v1/resumes/';
        
        $queryParams = [];
        
        if (!empty($params['query'])) {
            $queryParams['q'] = $params['query'];
        }
        
        if (!empty($params['location'])) {
            $queryParams['location'] = $params['location'];
        }
        
        if (!empty($params['specialization'])) {
            $queryParams['specialization'] = $params['specialization'];
        }
        
        if (!empty($params['age_min'])) {
            $queryParams['age_min'] = $params['age_min'];
        }
        
        if (!empty($params['age_max'])) {
            $queryParams['age_max'] = $params['age_max'];
        }
        
        if (!empty($params['salary_min'])) {
            $queryParams['salary_min'] = $params['salary_min'];
        }
        
        if (!empty($params['experience_min'])) {
            $queryParams['experience_min'] = $params['experience_min'];
        }
        
        if (!empty($params['page'])) {
            $queryParams['page'] = $params['page'];
        }
        
        return $baseUrl . '?' . http_build_query($queryParams);
    }
    
    private function mergeResults($newResults) {
        foreach ($newResults as $resume) {
            $resumeId = $resume['id'] ?? uniqid();
            
            // Уникализация по ID резюме
            if (!isset($this->uniqueResumes[$resumeId])) {
                $this->uniqueResumes[$resumeId] = $resume;
                $this->results[] = $resume;
            }
        }
    }
    
    private function showFinalResults() {
        echo "\n🎉 ПОИСК ЗАВЕРШЕН!\n";
        echo str_repeat("=", 50) . "\n";
        echo "📊 Общая статистика:\n";
        echo "   • Всего запросов: " . $this->stats['total_requests'] . "\n";
        echo "   • Успешных запросов: " . $this->stats['successful_requests'] . "\n";
        echo "   • Ошибок: " . $this->stats['errors'] . "\n";
        echo "   • Найдено резюме: " . count($this->results) . "\n";
        echo "   • Уникальных резюме: " . count($this->uniqueResumes) . "\n\n";
        
        // Показываем первые 5 резюме
        if (!empty($this->results)) {
            echo "📋 ПРИМЕРЫ НАЙДЕННЫХ РЕЗЮМЕ:\n";
            echo str_repeat("-", 40) . "\n";
            
            $showCount = min(5, count($this->results));
            for ($i = 0; $i < $showCount; $i++) {
                $resume = $this->results[$i];
                echo ($i + 1) . ". " . ($resume['title'] ?? 'Без названия') . "\n";
                echo "   ID: " . ($resume['id'] ?? 'N/A') . "\n";
                echo "   Зарплата: " . ($resume['salary'] ?? 'Не указана') . "\n";
                echo "   Опыт: " . ($resume['experience'] ?? 'Не указан') . "\n";
                echo "\n";
            }
            
            if (count($this->results) > 5) {
                echo "... и еще " . (count($this->results) - 5) . " резюме\n\n";
            }
        }
    }
    
    private function exportResults() {
        if (empty($this->results)) {
            echo "❌ Нет данных для экспорта\n";
            return;
        }
        
        echo "💾 ЭКСПОРТ РЕЗУЛЬТАТОВ:\n";
        echo "1. JSON\n";
        echo "2. CSV\n";
        echo "3. Пропустить\n";
        echo "Выберите формат (1-3): ";
        
        $choice = trim(fgets(STDIN));
        
        if (!is_dir('results')) {
            mkdir('results', 0777, true);
        }
        
        $filename = 'search_results_' . date('Y-m-d_H-i-s');
        
        switch ($choice) {
            case '1':
                $this->saveAsJson($filename);
                break;
            case '2':
                $this->saveAsCsv($filename);
                break;
            default:
                echo "Экспорт пропущен.\n";
                return;
        }
    }
    
    private function saveAsJson($filename) {
        $filepath = "results/{$filename}.json";
        file_put_contents($filepath, json_encode($this->results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "✅ Результаты сохранены в $filepath\n";
    }
    
    private function saveAsCsv($filename) {
        $filepath = "results/{$filename}.csv";
        $fp = fopen($filepath, 'w');
        
        // BOM для корректного отображения кириллицы в Excel
        fprintf($fp, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Заголовки
        fputcsv($fp, ['ID', 'Название', 'Зарплата', 'Опыт', 'Возраст', 'Город'], ';');
        
        // Данные
        foreach ($this->results as $resume) {
            fputcsv($fp, [
                $resume['id'] ?? '',
                $resume['title'] ?? '',
                $resume['salary'] ?? '',
                $resume['experience'] ?? '',
                $resume['age'] ?? '',
                $resume['location'] ?? ''
            ], ';');
        }
        
        fclose($fp);
        echo "✅ Результаты сохранены в $filepath\n";
    }
}

// Запуск парсера
echo "Нажмите Enter для начала поиска...";
fgets(STDIN);

$parser = new InteractiveAvitoParser();
$parser->run();
?>