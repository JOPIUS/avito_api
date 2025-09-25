<?php
/**
 * Многопоточный парсер резюме Avito API с интерактивным консольным меню
 * Поддерживает до 30 потоков для максимальной производительности
 * 
 * Использование: php cli/resume_parser_interactive.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Promise;

class InteractiveAvitoResumeParser {
    private $clientId = 'o5U_f0aNEz09iP-1F-eC';
    private $clientSecret = 'RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy';
    private $httpClient;
    private $accessToken;
    private $locations;
    private $specializations;
    
    public function __construct() {
        $this->httpClient = new Client([
            'base_uri' => 'https://api.avito.ru',
            'timeout' => 30
        ]);
        
        // Загружаем справочники
        $this->locations = require __DIR__ . '/../data/locations_full.php';
        $this->specializations = require __DIR__ . '/../data/specializations.php';
        
        echo "🚀 Многопоточный парсер резюме Avito API\n";
        echo "========================================\n\n";
    }
    
    /**
     * Авторизация в API
     */
    public function authenticate() {
        try {
            echo "🔐 Авторизация в API...\n";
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
            
            echo "✅ Авторизация успешна! Токен получен.\n\n";
            return true;
        } catch (Exception $e) {
            echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Интерактивный сбор параметров поиска
     */
    public function collectSearchParams() {
        $params = [];
        
        // Возраст
        echo "Возраст (18-99): ";
        $ageInput = trim(fgets(STDIN));
        if (!empty($ageInput) && strpos($ageInput, '-') !== false) {
            list($ageMin, $ageMax) = explode('-', $ageInput);
            $params['age_min'] = intval(trim($ageMin));
            $params['age_max'] = intval(trim($ageMax));
        }
        
        // Ключевые слова
        echo "Ключевые слова (через ,): ";
        $keywords = trim(fgets(STDIN));
        if (!empty($keywords)) {
            $params['query'] = str_replace(',', ' ', $keywords);
        }
        
        // Исключить слова
        echo "Исключить слова (через ,): ";
        $excludeWords = trim(fgets(STDIN));
        if (!empty($excludeWords)) {
            $excludeList = explode(',', $excludeWords);
            $excludeQuery = '-' . implode(' -', array_map('trim', $excludeList));
            $params['query'] = ($params['query'] ?? '') . ' ' . $excludeQuery;
        }
        
        // Период обновления
        echo "Период:\n";
        echo "  1) сутки\n";
        echo "  2) 3 дня\n";
        echo "  3) неделя\n";
        echo "  4) 2 недели\n";
        echo "  5) месяц\n";
        echo "→ ";
        $periodChoice = intval(trim(fgets(STDIN)));
        
        $periods = [
            1 => 1,  // 1 день
            2 => 3,  // 3 дня
            3 => 7,  // неделя
            4 => 14, // 2 недели
            5 => 30  // месяц
        ];
        
        if (isset($periods[$periodChoice])) {
            $params['updated_than'] = date('c', strtotime("-{$periods[$periodChoice]} days"));
        }
        
        // Пол
        echo "Пол:\n";
        echo "  1) м\n";
        echo "  2) ж\n";
        echo "  3) любой\n";
        echo "→ ";
        $genderChoice = intval(trim(fgets(STDIN)));
        
        switch ($genderChoice) {
            case 1:
                $params['gender'] = 'male';
                break;
            case 2:
                $params['gender'] = 'female';
                break;
            // 3 или другое - любой (не устанавливаем параметр)
        }
        
        // Страна
        echo "Страна (\"россия\" или Enter): ";
        $country = trim(fgets(STDIN));
        // Пока игнорируем, так как API работает только с Россией
        
        // Гражданство  
        echo "Гражданство:\n";
        echo "  1) только РФ\n";
        echo "  2) любое\n";
        echo "→ ";
        $citizenshipChoice = intval(trim(fgets(STDIN)));
        // Пока игнорируем, API не поддерживает фильтр по гражданству
        
        // Опыт работы
        echo "\nНужен опыт работы?\n";
        echo "  1) Без опыта\n";
        echo "  2) С опытом\n";
        echo "  3) Любой\n";
        echo "Ваш выбор (1/2/3): ";
        $experienceChoice = intval(trim(fgets(STDIN)));
        
        switch ($experienceChoice) {
            case 1:
                $params['experience_max'] = 0;
                break;
            case 2:
                $params['experience_min'] = 1;
                break;
            // 3 - любой (не устанавливаем параметр)
        }
        
        // График работы
        echo "\nГрафик работы (через запятую; Enter — любой):\n";
        echo "  1) Вахта\n";
        echo "  2) Полный день\n";
        echo "  3) Неполный день\n";
        echo "  4) Сменный\n";
        echo "  5) Гибкий\n";
        echo "  6) Удалённо\n";
        echo "№№: ";
        $scheduleInput = trim(fgets(STDIN));
        
        if (!empty($scheduleInput)) {
            $scheduleMapping = [
                1 => 'fly-in-fly-out',
                2 => 'full-day',
                3 => 'partial-day',
                4 => 'shift',
                5 => 'flexible',
                6 => 'remote'
            ];
            
            $scheduleNumbers = array_map('trim', explode(',', $scheduleInput));
            $scheduleValues = [];
            foreach ($scheduleNumbers as $num) {
                if (isset($scheduleMapping[intval($num)])) {
                    $scheduleValues[] = $scheduleMapping[intval($num)];
                }
            }
            
            if (!empty($scheduleValues)) {
                $params['schedule'] = implode(',', $scheduleValues);
            }
        }
        
        // Может выйти завтра
        echo "\nМожет выйти завтра?\n";
        echo "  1) Да\n";
        echo "  2) Не важно (Enter)\n";
        echo "→ ";
        $canStartTomorrow = trim(fgets(STDIN));
        // Пока игнорируем, API напрямую не поддерживает этот фильтр
        
        // Желаемая зарплата
        echo "\nЖелаемая зарплата от, ₽ (Enter — нет): ";
        $salaryMin = trim(fgets(STDIN));
        if (!empty($salaryMin) && is_numeric($salaryMin)) {
            $params['salary_min'] = intval($salaryMin);
        }
        
        echo "Желаемая зарплата до, ₽ (Enter — нет): ";
        $salaryMax = trim(fgets(STDIN));
        if (!empty($salaryMax) && is_numeric($salaryMax)) {
            $params['salary_max'] = intval($salaryMax);
        }
        
        // Исключить регионы
        echo "\nИсключить регионы (ID или названия через запятую, Enter – нет): ";
        $excludeRegions = trim(fgets(STDIN));
        $excludedLocationIds = [];
        
        if (!empty($excludeRegions)) {
            $regions = array_map('trim', explode(',', $excludeRegions));
            foreach ($regions as $region) {
                $foundLocations = $this->searchLocations($region);
                if (count($foundLocations) > 1) {
                    echo "\nНайдено несколько регионов для «{$region}»:\n";
                    $i = 1;
                    foreach ($foundLocations as $id => $name) {
                        echo "  {$i}) {$name} [ID {$id}]\n";
                        $i++;
                        if ($i > 10) break; // Ограничиваем вывод
                    }
                    echo "Введите номер нужного (Enter – пропустить): ";
                    $choice = trim(fgets(STDIN));
                    if (!empty($choice) && is_numeric($choice)) {
                        $locationIds = array_keys($foundLocations);
                        $selectedIndex = intval($choice) - 1;
                        if (isset($locationIds[$selectedIndex])) {
                            $excludedLocationIds[] = $locationIds[$selectedIndex];
                        }
                    }
                } elseif (count($foundLocations) === 1) {
                    $excludedLocationIds = array_merge($excludedLocationIds, array_keys($foundLocations));
                } else {
                    echo "⚠️  Регион «{$region}» не найден – пропускаю\n";
                }
            }
        }
        
        // Готовность к командировкам
        echo "\nГотовность к командировкам:\n";
        echo "  1) Готов\n";
        echo "  2) Не готов\n";
        echo "  3) Иногда\n";
        echo "  4) Не важно\n";
        echo "Ваш выбор (1-4): ";
        $businessTripChoice = intval(trim(fgets(STDIN)));
        
        switch ($businessTripChoice) {
            case 1:
                $params['business_trip_readiness'] = 'ready';
                break;
            case 2:
                $params['business_trip_readiness'] = 'never';
                break;
            case 3:
                $params['business_trip_readiness'] = 'sometimes';
                break;
            // 4 - не важно (не устанавливаем параметр)
        }
        
        // Локации для поиска (где находятся кандидаты)
        echo "\nЛокация поиска кандидатов (название города/региона, Enter – вся Россия): ";
        $searchLocation = trim(fgets(STDIN));
        
        if (!empty($searchLocation)) {
            $foundLocations = $this->searchLocations($searchLocation);
            if (count($foundLocations) > 1) {
                echo "\nНайдено несколько локаций для «{$searchLocation}»:\n";
                $i = 1;
                foreach ($foundLocations as $id => $name) {
                    echo "  {$i}) {$name} [ID {$id}]\n";
                    $i++;
                    if ($i > 10) break;
                }
                echo "Введите номер нужной (Enter – первая): ";
                $choice = trim(fgets(STDIN));
                if (empty($choice)) {
                    $choice = 1;
                }
                if (is_numeric($choice)) {
                    $locationIds = array_keys($foundLocations);
                    $selectedIndex = intval($choice) - 1;
                    if (isset($locationIds[$selectedIndex])) {
                        $params['location'] = $locationIds[$selectedIndex];
                    }
                }
            } elseif (count($foundLocations) === 1) {
                $locationId = array_keys($foundLocations)[0];
                $locationName = array_values($foundLocations)[0];
                $params['location'] = $locationId;
                echo "✅ Выбрана локация: {$locationName} [ID {$locationId}]\n";
            } else {
                echo "⚠️  Локация «{$searchLocation}» не найдена\n";
            }
        }
        
        // Применяем исключения по регионам
        if (!empty($excludedLocationIds) && isset($params['location'])) {
            if (in_array($params['location'], $excludedLocationIds)) {
                echo "⚠️  Выбранная локация исключена из поиска!\n";
                unset($params['location']);
            }
        }
        
        return $params;
    }
    
    /**
     * Поиск локаций по названию
     */
    private function searchLocations($query) {
        $query = mb_strtolower($query);
        $found = [];
        
        foreach ($this->locations as $id => $name) {
            $nameLower = mb_strtolower($name);
            if (strpos($nameLower, $query) !== false) {
                $found[$id] = $name;
                if (count($found) >= 10) break; // Ограничиваем количество результатов
            }
        }
        
        return $found;
    }
    
    /**
     * Многопоточный поиск резюме
     */
    public function searchResumesMultithreaded($params, $threads = 30) {
        echo "\n🔍 Запуск поиска резюме в {$threads} потоков...\n";
        echo "Параметры поиска:\n";
        
        foreach ($params as $key => $value) {
            if ($key === 'location' && isset($this->locations[$value])) {
                echo "  {$key}: {$this->locations[$value]} (ID: {$value})\n";
            } else {
                echo "  {$key}: {$value}\n";
            }
        }
        echo "\n";
        
        $allResumes = [];
        $promises = [];
        $totalPages = $threads; // Будем парсить первые N страниц
        
        // Создаем промисы для каждой страницы
        for ($page = 1; $page <= $totalPages; $page++) {
            $searchParams = array_merge($params, [
                'page' => $page,
                'per_page' => 50 // Максимум на страницу
            ]);
            
            $promises[] = $this->createSearchPromise($searchParams, $page);
        }
        
        echo "📊 Обработка {$totalPages} страниц в параллельном режиме...\n";
        
        try {
            // Выполняем все запросы параллельно
            $responses = Promise\settle($promises)->wait();
            
            $successCount = 0;
            $errorCount = 0;
            
            foreach ($responses as $index => $response) {
                if ($response['state'] === 'fulfilled') {
                    $data = $response['value'];
                    if (isset($data['results']) && is_array($data['results'])) {
                        $allResumes = array_merge($allResumes, $data['results']);
                        $successCount++;
                        echo "✅ Страница " . ($index + 1) . ": " . count($data['results']) . " резюме\n";
                    }
                } else {
                    $errorCount++;
                    echo "❌ Ошибка на странице " . ($index + 1) . ": " . $response['reason']->getMessage() . "\n";
                }
            }
            
            echo "\n📈 Статистика:\n";
            echo "  Успешных запросов: {$successCount}\n";
            echo "  Ошибок: {$errorCount}\n";
            echo "  Всего найдено резюме: " . count($allResumes) . "\n\n";
            
            if (!empty($allResumes)) {
                $this->saveResults($allResumes, $params);
            } else {
                echo "❌ Резюме не найдены\n";
            }
            
        } catch (Exception $e) {
            echo "❌ Ошибка при выполнении многопоточного поиска: " . $e->getMessage() . "\n";
        }
    }
    
    /**
     * Создание промиса для поиска на одной странице
     */
    private function createSearchPromise($params, $page) {
        $queryString = http_build_query(array_filter($params, function($value) {
            return $value !== null && $value !== '';
        }));
        
        return $this->httpClient->getAsync('/job/v1/resumes/?' . $queryString, [
            'headers' => [
                'Authorization' => 'Bearer ' . $this->accessToken,
                'Content-Type' => 'application/json'
            ]
        ])->then(function($response) use ($page) {
            $data = json_decode($response->getBody()->getContents(), true);
            return $data;
        });
    }
    
    /**
     * Сохранение результатов
     */
    private function saveResults($resumes, $params) {
        $timestamp = date('Y-m-d_H-i-s');
        
        // Определяем формат вывода
        echo "Выберите формат сохранения:\n";
        echo "  1) JSON\n";
        echo "  2) CSV\n";
        echo "  3) Оба формата\n";
        echo "→ ";
        $formatChoice = intval(trim(fgets(STDIN)));
        
        $saved = false;
        
        // JSON
        if ($formatChoice === 1 || $formatChoice === 3) {
            $jsonFile = "avito_resumes_{$timestamp}.json";
            $result = [
                'search_params' => $params,
                'total_found' => count($resumes),
                'resumes' => $resumes,
                'export_time' => date('Y-m-d H:i:s')
            ];
            
            if (file_put_contents($jsonFile, json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                echo "✅ Сохранено в JSON: {$jsonFile}\n";
                $saved = true;
            }
        }
        
        // CSV
        if ($formatChoice === 2 || $formatChoice === 3) {
            $csvFile = "avito_resumes_{$timestamp}.csv";
            $fp = fopen($csvFile, 'w');
            
            if ($fp) {
                // BOM для корректного отображения в Excel
                fwrite($fp, "\xEF\xBB\xBF");
                
                // Заголовки
                $headers = [
                    'ID', 'Заголовок', 'Возраст', 'Пол', 'Город', 'Зарплата от', 'Зарплата до',
                    'Опыт работы', 'Образование', 'Обновлено', 'URL'
                ];
                fputcsv($fp, $headers, ';');
                
                // Данные
                foreach ($resumes as $resume) {
                    $row = [
                        $resume['id'] ?? '',
                        $resume['title'] ?? '',
                        $resume['age'] ?? '',
                        isset($resume['gender']) ? ($resume['gender'] === 'male' ? 'М' : 'Ж') : '',
                        isset($resume['location']['name']) ? $resume['location']['name'] : '',
                        isset($resume['salary']['from']) ? $resume['salary']['from'] : '',
                        isset($resume['salary']['to']) ? $resume['salary']['to'] : '',
                        isset($resume['experience']['months']) ? $resume['experience']['months'] : '',
                        isset($resume['education']['level']) ? $resume['education']['level'] : '',
                        isset($resume['updated_at']) ? date('Y-m-d H:i', strtotime($resume['updated_at'])) : '',
                        isset($resume['url']) ? $resume['url'] : ''
                    ];
                    fputcsv($fp, $row, ';');
                }
                
                fclose($fp);
                echo "✅ Сохранено в CSV: {$csvFile}\n";
                $saved = true;
            }
        }
        
        if (!$saved) {
            echo "⚠️  Файлы не были сохранены\n";
        }
        
        // Статистика
        $this->showStatistics($resumes);
    }
    
    /**
     * Показ статистики
     */
    private function showStatistics($resumes) {
        echo "\n📊 Статистика найденных резюме:\n";
        echo str_repeat('=', 40) . "\n";
        
        $stats = [
            'total' => count($resumes),
            'with_salary' => 0,
            'males' => 0,
            'females' => 0,
            'cities' => [],
            'avg_age' => 0,
            'salary_ranges' => []
        ];
        
        $totalAge = 0;
        $ageCount = 0;
        
        foreach ($resumes as $resume) {
            // Пол
            if (isset($resume['gender'])) {
                if ($resume['gender'] === 'male') $stats['males']++;
                if ($resume['gender'] === 'female') $stats['females']++;
            }
            
            // Зарплата
            if (isset($resume['salary']) && 
                (isset($resume['salary']['from']) || isset($resume['salary']['to']))) {
                $stats['with_salary']++;
                
                $from = $resume['salary']['from'] ?? 0;
                $to = $resume['salary']['to'] ?? 0;
                
                if ($from > 0 || $to > 0) {
                    $range = ($from > 0 ? $from : $to) . '-' . ($to > 0 ? $to : '∞');
                    $stats['salary_ranges'][] = $range;
                }
            }
            
            // Возраст
            if (isset($resume['age']) && $resume['age'] > 0) {
                $totalAge += $resume['age'];
                $ageCount++;
            }
            
            // Города
            if (isset($resume['location']['name'])) {
                $city = $resume['location']['name'];
                if (!isset($stats['cities'][$city])) {
                    $stats['cities'][$city] = 0;
                }
                $stats['cities'][$city]++;
            }
        }
        
        if ($ageCount > 0) {
            $stats['avg_age'] = round($totalAge / $ageCount, 1);
        }
        
        echo "Общее количество: {$stats['total']}\n";
        echo "С указанной зарплатой: {$stats['with_salary']}\n";
        echo "Мужчин: {$stats['males']}\n";
        echo "Женщин: {$stats['females']}\n";
        echo "Средний возраст: {$stats['avg_age']} лет\n";
        
        if (!empty($stats['cities'])) {
            arsort($stats['cities']);
            echo "\nТоп-5 городов:\n";
            $i = 0;
            foreach ($stats['cities'] as $city => $count) {
                echo "  {$city}: {$count}\n";
                if (++$i >= 5) break;
            }
        }
        
        echo "\n";
    }
    
    /**
     * Главный метод запуска
     */
    public function run() {
        if (!$this->authenticate()) {
            return false;
        }
        
        $params = $this->collectSearchParams();
        
        echo "\n🎯 Количество потоков (1-30, Enter = 30): ";
        $threadsInput = trim(fgets(STDIN));
        $threads = empty($threadsInput) ? 30 : min(30, max(1, intval($threadsInput)));
        
        $this->searchResumesMultithreaded($params, $threads);
        
        echo "\n🏁 Парсинг завершен!\n";
        return true;
    }
}

// Запуск парсера
if (php_sapi_name() === 'cli') {
    $parser = new InteractiveAvitoResumeParser();
    $parser->run();
}
?>