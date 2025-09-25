<?php
/**
 * Многопоточный парсер резюме Avito API
 * Поддержка до 50 параллельных потоков с rate limiting
 * 
 * Использование:
 * php cli/multithreaded.php --threads 20 --query "программист" --location 637640
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Exception\RequestException;

class MultithreadedAvitoParser {
    private $clientId = 'o5U_f0aNEz09iP-1F-eC';
    private $clientSecret = 'RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy';
    private $httpClient;
    private $accessToken;
    private $maxThreads = 20;
    private $requestsPerSecond = 10; // Rate limiting
    private $results = [];
    private $locations;
    private $specializations;
    
    public function __construct($threads = 20) {
        $this->maxThreads = min($threads, 50); // Максимум 50 потоков
        
        $this->httpClient = new Client([
            'base_uri' => 'https://api.avito.ru',
            'timeout' => 30,
            'verify' => false
        ]);
        
        $this->locations = require __DIR__ . '/../data/locations.php';
        $this->specializations = require __DIR__ . '/../data/specializations.php';
        
        $this->authenticate();
        
        echo "🚀 Многопоточный парсер запущен с {$this->maxThreads} потоками\n";
        echo "⚡ Rate limiting: {$this->requestsPerSecond} запросов/сек\n\n";
    }
    
    /**
     * Авторизация
     */
    private function authenticate() {
        try {
            $response = $this->httpClient->post('/token', [
                'form_params' => [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret
                ]
            ]);
            
            $data = json_decode($response->getBody()->getContents(), true);
            $this->accessToken = $data['access_token'];
            
            echo "✅ Авторизация успешна!\n";
            
        } catch (Exception $e) {
            echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
            exit(1);
        }
    }
    
    /**
     * Многопоточный поиск резюме
     */
    public function searchMultithreaded($baseParams) {
        echo "🔄 Запуск многопоточного поиска...\n";
        
        // Сначала получаем общее количество результатов
        $totalCount = $this->getTotalCount($baseParams);
        
        if ($totalCount == 0) {
            echo "❌ Резюме не найдены\n";
            return [];
        }
        
        echo "📊 Найдено резюме: $totalCount\n";
        
        // Вычисляем количество страниц
        $perPage = 100; // Максимум на страницу
        $totalPages = ceil($totalCount / $perPage);
        $maxPages = min($totalPages, 50); // API лимит на 5000 результатов (50 страниц)
        
        echo "📄 Обрабатываем страниц: $maxPages из $totalPages\n";
        
        // Создаем запросы для каждой страницы
        $requests = [];
        for ($page = 1; $page <= $maxPages; $page++) {
            $params = array_merge($baseParams, [
                'page' => $page,
                'per_page' => $perPage
            ]);
            
            $url = '/job/v1/resumes?' . http_build_query($params);
            
            $requests[] = new Request('GET', $url, [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ]);
        }
        
        // Выполняем запросы пулом
        $this->executePool($requests);
        
        echo "\n✅ Многопоточная обработка завершена!\n";
        echo "📋 Получено резюме: " . count($this->results) . "\n";
        
        return $this->results;
    }
    
    /**
     * Получение общего количества результатов
     */
    private function getTotalCount($params) {
        try {
            $params['per_page'] = 1;
            $params['page'] = 1;
            
            $response = $this->httpClient->get('/job/v1/resumes', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->accessToken
                ],
                'query' => $params
            ]);
            
            $data = json_decode($response->getBody()->getContents(), true);
            return $data['total'] ?? 0;
            
        } catch (Exception $e) {
            echo "❌ Ошибка получения количества: " . $e->getMessage() . "\n";
            return 0;
        }
    }
    
    /**
     * Выполнение пула запросов
     */
    private function executePool($requests) {
        $this->results = [];
        $processed = 0;
        $total = count($requests);
        
        // Создаем пул с ограничением потоков
        $pool = new Pool($this->httpClient, $requests, [
            'concurrency' => $this->maxThreads,
            'fulfilled' => function ($response, $index) use (&$processed, $total) {
                $processed++;
                $this->processResponse($response, $index, $processed, $total);
            },
            'rejected' => function ($reason, $index) use (&$processed, $total) {
                $processed++;
                $this->processError($reason, $index, $processed, $total);
            },
        ]);
        
        // Запускаем пул с rate limiting
        $promise = $pool->promise();
        
        // Добавляем задержку между батчами запросов
        $batchSize = $this->requestsPerSecond;
        $delay = 1000000; // 1 секунда в микросекундах
        
        for ($i = 0; $i < count($requests); $i += $batchSize) {
            if ($i > 0) {
                usleep($delay);
            }
        }
        
        $promise->wait();
    }
    
    /**
     * Обработка успешного ответа
     */
    private function processResponse($response, $index, $processed, $total) {
        try {
            $data = json_decode($response->getBody()->getContents(), true);
            
            if (isset($data['resumes']) && is_array($data['resumes'])) {
                $this->results = array_merge($this->results, $data['resumes']);
                $count = count($data['resumes']);
                
                $progress = round(($processed / $total) * 100, 1);
                echo "\r🔄 Поток " . ($index + 1) . ": +$count резюме | Прогресс: $progress% ($processed/$total)";
            }
            
        } catch (Exception $e) {
            echo "\n❌ Ошибка обработки ответа поток " . ($index + 1) . ": " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Обработка ошибки запроса
     */
    private function processError($reason, $index, $processed, $total) {
        $progress = round(($processed / $total) * 100, 1);
        echo "\r❌ Поток " . ($index + 1) . ": ОШИБКА | Прогресс: $progress% ($processed/$total)";
        
        if ($reason instanceof RequestException) {
            $response = $reason->getResponse();
            if ($response && $response->getStatusCode() == 429) {
                echo " [Rate Limit]";
                // Можно добавить повторную попытку с задержкой
                sleep(1);
            }
        }
    }
    
    /**
     * Сохранение результатов
     */
    public function saveResults($format = 'json', $filename = null) {
        if (empty($this->results)) {
            echo "❌ Нет данных для сохранения\n";
            return;
        }
        
        if (!$filename) {
            $timestamp = date('Y-m-d_H-i-s');
            $filename = "avito_multithreaded_results_{$timestamp}";
        }
        
        $resultsDir = __DIR__ . '/../results';
        if (!is_dir($resultsDir)) {
            mkdir($resultsDir, 0755, true);
        }
        
        switch (strtolower($format)) {
            case 'json':
                $filepath = "$resultsDir/{$filename}.json";
                file_put_contents($filepath, json_encode($this->results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                break;
                
            case 'csv':
                $filepath = "$resultsDir/{$filename}.csv";
                $this->saveAsCsv($filepath);
                break;
                
            case 'xlsx':
                $filepath = "$resultsDir/{$filename}.xlsx";
                $this->saveAsExcel($filepath);
                break;
        }
        
        echo "\n💾 Результаты сохранены: $filepath\n";
        echo "📊 Всего резюме: " . count($this->results) . "\n";
    }
    
    /**
     * Сохранение в CSV
     */
    private function saveAsCsv($filepath) {
        $file = fopen($filepath, 'w');
        
        // BOM для корректного отображения UTF-8 в Excel
        fwrite($file, "\xEF\xBB\xBF");
        
        // Заголовки
        $headers = [
            'id', 'title', 'age', 'gender', 'salary', 'total_experience',
            'education_level', 'location_title', 'region_title', 'created_at',
            'updated_at', 'is_purchased'
        ];
        
        fputcsv($file, $headers, ';');
        
        // Данные
        foreach ($this->results as $resume) {
            $row = [
                $resume['id'] ?? '',
                $resume['title'] ?? '',
                $resume['age'] ?? '',
                $resume['gender'] ?? '',
                $resume['salary'] ?? '',
                $resume['total_experience'] ?? '',
                $resume['education_level'] ?? '',
                $resume['location']['title'] ?? '',
                $resume['location']['region']['title'] ?? '',
                $resume['created_at'] ?? '',
                $resume['updated_at'] ?? '',
                $resume['is_purchased'] ? 'Да' : 'Нет'
            ];
            
            fputcsv($file, $row, ';');
        }
        
        fclose($file);
    }
    
    /**
     * Отображение статистики
     */
    public function showStats() {
        if (empty($this->results)) {
            return;
        }
        
        echo "\n📈 СТАТИСТИКА РЕЗУЛЬТАТОВ:\n";
        echo str_repeat("=", 50) . "\n";
        
        // Общие показатели
        $total = count($this->results);
        echo "Всего резюме: $total\n";
        
        // По полу
        $genderStats = array_count_values(array_column($this->results, 'gender'));
        echo "\nПо полу:\n";
        foreach ($genderStats as $gender => $count) {
            $percent = round(($count / $total) * 100, 1);
            $genderName = $gender == 'male' ? 'Мужчины' : ($gender == 'female' ? 'Женщины' : 'Не указано');
            echo "  $genderName: $count ($percent%)\n";
        }
        
        // По возрасту
        $ages = array_filter(array_column($this->results, 'age'));
        if (!empty($ages)) {
            $avgAge = round(array_sum($ages) / count($ages), 1);
            $minAge = min($ages);
            $maxAge = max($ages);
            echo "\nВозраст:\n";
            echo "  Средний: $avgAge лет\n";
            echo "  От $minAge до $maxAge лет\n";
        }
        
        // По зарплате
        $salaries = array_filter(array_column($this->results, 'salary'));
        if (!empty($salaries)) {
            $avgSalary = round(array_sum($salaries) / count($salaries));
            $minSalary = min($salaries);
            $maxSalary = max($salaries);
            echo "\nЗарплата:\n";
            echo "  Средняя: " . number_format($avgSalary, 0, '.', ' ') . " ₽\n";
            echo "  От " . number_format($minSalary, 0, '.', ' ') . " до " . number_format($maxSalary, 0, '.', ' ') . " ₽\n";
        }
        
        // Топ-5 городов
        $cities = array_count_values(array_map(function($r) {
            return $r['location']['title'] ?? 'Не указано';
        }, $this->results));
        
        arsort($cities);
        $topCities = array_slice($cities, 0, 5, true);
        
        echo "\nТоп-5 городов:\n";
        foreach ($topCities as $city => $count) {
            $percent = round(($count / $total) * 100, 1);
            echo "  $city: $count ($percent%)\n";
        }
    }
    
    /**
     * Парсинг аргументов командной строки
     */
    public static function parseArgs($argv) {
        $args = [
            'threads' => 20,
            'query' => '',
            'location' => null,
            'specialization' => null,
            'age_min' => null,
            'age_max' => null,
            'salary_min' => null,
            'experience_min' => null,
            'format' => 'json',
            'filename' => null
        ];
        
        for ($i = 1; $i < count($argv); $i++) {
            switch ($argv[$i]) {
                case '--threads':
                    $args['threads'] = (int)($argv[$i + 1] ?? 20);
                    $i++;
                    break;
                case '--query':
                    $args['query'] = $argv[$i + 1] ?? '';
                    $i++;
                    break;
                case '--location':
                    $args['location'] = $argv[$i + 1] ?? null;
                    $i++;
                    break;
                case '--specialization':
                    $args['specialization'] = $argv[$i + 1] ?? null;
                    $i++;
                    break;
                case '--age-min':
                    $args['age_min'] = (int)($argv[$i + 1] ?? 0);
                    $i++;
                    break;
                case '--age-max':
                    $args['age_max'] = (int)($argv[$i + 1] ?? 0);
                    $i++;
                    break;
                case '--salary-min':
                    $args['salary_min'] = (int)($argv[$i + 1] ?? 0);
                    $i++;
                    break;
                case '--experience-min':
                    $args['experience_min'] = (int)($argv[$i + 1] ?? 0);
                    $i++;
                    break;
                case '--format':
                    $args['format'] = $argv[$i + 1] ?? 'json';
                    $i++;
                    break;
                case '--filename':
                    $args['filename'] = $argv[$i + 1] ?? null;
                    $i++;
                    break;
                case '--help':
                    self::showHelp();
                    exit(0);
            }
        }
        
        return $args;
    }
    
    /**
     * Справка по использованию
     */
    public static function showHelp() {
        echo "🚀 Многопоточный парсер резюме Avito API\n\n";
        echo "Использование:\n";
        echo "  php cli/multithreaded.php [OPTIONS]\n\n";
        echo "Опции:\n";
        echo "  --threads N           Количество потоков (1-50, по умолчанию: 20)\n";
        echo "  --query \"текст\"       Поисковая фраза\n";
        echo "  --location ID         ID локации (637640 для Москвы)\n";
        echo "  --specialization ID   ID специализации (10166 для IT)\n";
        echo "  --age-min N           Минимальный возраст\n";
        echo "  --age-max N           Максимальный возраст\n";
        echo "  --salary-min N        Минимальная зарплата в рублях\n";
        echo "  --experience-min N    Минимальный опыт в годах\n";
        echo "  --format FORMAT       Формат вывода (json, csv, xlsx)\n";
        echo "  --filename NAME       Имя файла результатов\n";
        echo "  --help                Показать эту справку\n\n";
        echo "Примеры:\n";
        echo "  # 20 потоков, поиск программистов в Москве\n";
        echo "  php cli/multithreaded.php --threads 20 --query \"программист\" --location 637640\n\n";
        echo "  # 30 потоков, врачи в СПб с зарплатой от 80К, сохранить в CSV\n";
        echo "  php cli/multithreaded.php --threads 30 --specialization 10167 --location 653240 --salary-min 80000 --format csv\n\n";
        echo "  # Максимум потоков, поиск по всей России\n";
        echo "  php cli/multithreaded.php --threads 50 --query \"менеджер\" --format xlsx\n\n";
    }
}

// Запуск приложения
if (basename(__FILE__) == basename($_SERVER['SCRIPT_NAME'])) {
    $args = MultithreadedAvitoParser::parseArgs($argv);
    
    echo "🚀 МНОГОПОТОЧНЫЙ ПАРСЕР AVITO API\n";
    echo str_repeat("=", 50) . "\n\n";
    
    // Создаем парсер
    $parser = new MultithreadedAvitoParser($args['threads']);
    
    // Подготавливаем параметры поиска
    $searchParams = [];
    
    if (!empty($args['query'])) {
        $searchParams['query'] = $args['query'];
        echo "🔍 Поиск: \"{$args['query']}\"\n";
    }
    
    if ($args['location']) {
        $searchParams['location'] = $args['location'];
        echo "🌍 Локация: {$args['location']}\n";
    }
    
    if ($args['specialization']) {
        $searchParams['specialization'] = $args['specialization'];
        echo "💼 Специализация: {$args['specialization']}\n";
    }
    
    if ($args['age_min']) {
        $searchParams['age_min'] = $args['age_min'];
        echo "👤 Возраст от: {$args['age_min']} лет\n";
    }
    
    if ($args['age_max']) {
        $searchParams['age_max'] = $args['age_max'];
        echo "👤 Возраст до: {$args['age_max']} лет\n";
    }
    
    if ($args['salary_min']) {
        $searchParams['salary_min'] = $args['salary_min'];
        echo "💰 Зарплата от: " . number_format($args['salary_min'], 0, '.', ' ') . " ₽\n";
    }
    
    if ($args['experience_min']) {
        $searchParams['experience_min'] = $args['experience_min'];
        echo "💼 Опыт от: {$args['experience_min']} лет\n";
    }
    
    echo "\n";
    
    // Выполняем многопоточный поиск
    $results = $parser->searchMultithreaded($searchParams);
    
    if (!empty($results)) {
        // Показываем статистику
        $parser->showStats();
        
        // Сохраняем результаты
        $parser->saveResults($args['format'], $args['filename']);
    }
    
    echo "\n✅ Работа завершена!\n";
}
?>