<?php
/**
 * Основной CLI скрипт для управления Avito API парсером
 * 
 * Использование:
 * php cli/main.php --help
 * php cli/main.php search --query "программист" --location "Москва" --format json
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;

class AvitoParser {
    private $clientId;
    private $clientSecret;
    private $httpClient;
    private $accessToken;
    private $isAuthenticated = false;
    
    public function __construct($clientId = 'o5U_f0aNEz09iP-1F-eC', $clientSecret = 'RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy') {
        $this->clientId = $clientId;
        $this->clientSecret = $clientSecret;
        $this->httpClient = new Client([
            'base_uri' => 'https://api.avito.ru',
            'timeout' => 30
        ]);
    }
    
    /**
     * Авторизация в API
     */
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
            $this->isAuthenticated = true;
            
            echo "✅ Авторизация успешна!\n";
            return true;
        } catch (Exception $e) {
            echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Поиск резюме
     */
    public function searchResumes($params) {
        if (!$this->isAuthenticated) {
            echo "❌ Необходима авторизация!\n";
            return false;
        }
        
        try {
            echo "🔍 Поиск резюме...\n";
            
            // Конвертируем параметры в правильный формат
            $searchParams = [
                'query' => $params['query'] ?? null,
                'location' => $params['location'] ?? null,
                'per_page' => $params['limit'] ?? 100,
                'page' => $params['page'] ?? 1,
                'salary_min' => $params['salary_min'] ?? null,
                'salary_max' => $params['salary_max'] ?? null,
                'age_min' => $params['age_min'] ?? null,
                'age_max' => $params['age_max'] ?? null,
                'specialization' => $params['specialization'] ?? null,
                'education_level' => $params['education_level'] ?? null,
                'gender' => $params['gender'] ?? null,
                'updated_than' => $params['updated_than'] ?? date('c', strtotime('-7 days'))
            ];
            
            // Убираем null значения
            $searchParams = array_filter($searchParams, function($value) {
                return $value !== null;
            });
            
            $queryString = http_build_query($searchParams);
            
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
            return false;
        }
    }
    
    /**
     * Экспорт результатов в различные форматы
     */
    public function exportResults($resumes, $format = 'json', $filename = null) {
        if (!$filename) {
            $filename = 'avito_resumes_' . date('Y-m-d_H-i-s');
        }
        
        switch (strtolower($format)) {
            case 'json':
                return $this->exportToJson($resumes, $filename . '.json');
            case 'csv':
                return $this->exportToCsv($resumes, $filename . '.csv');
            case 'excel':
                echo "⚠️ Excel экспорт будет добавлен в следующих версиях\n";
                return $this->exportToCsv($resumes, $filename . '.csv');
            default:
                echo "❌ Неподдерживаемый формат: $format\n";
                return false;
        }
    }
    
    private function exportToJson($resumes, $filename) {
        $data = [];
        foreach ($resumes as $resume) {
            $data[] = [
                'id' => $resume['id'] ?? null,
                'title' => $resume['title'] ?? null,
                'age' => $resume['age'] ?? null,
                'salary' => $resume['salary'] ?? null,
                'experience' => $resume['total_experience'] ?? null,
                'specialization' => $resume['specialization']['title'] ?? null,
                'education_level' => $resume['education_level'] ?? null,
                'location' => $resume['location']['title'] ?? null,
                'updated_at' => $resume['updated_at'] ?? null,
                'is_purchased' => $resume['is_purchased'] ?? false
            ];
        }
        
        file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "✅ Экспорт в JSON: $filename\n";
        return true;
    }
    
    private function exportToCsv($resumes, $filename) {
        $handle = fopen($filename, 'w');
        
        // Заголовки
        fputcsv($handle, ['ID', 'Название', 'Возраст', 'Зарплата', 'Опыт', 'Специализация', 'Образование', 'Локация', 'Обновлено', 'Куплено']);
        
        // Данные
        foreach ($resumes as $resume) {
            fputcsv($handle, [
                $resume['id'] ?? '',
                $resume['title'] ?? '',
                $resume['age'] ?? '',
                $resume['salary'] ?? '',
                $resume['total_experience'] ?? '',
                $resume['specialization']['title'] ?? '',
                $resume['education_level'] ?? '',
                $resume['location']['title'] ?? '',
                $resume['updated_at'] ?? '',
                $resume['is_purchased'] ? 'Да' : 'Нет'
            ]);
        }
        
        fclose($handle);
        echo "✅ Экспорт в CSV: $filename\n";
        return true;
    }
}

// Парсинг аргументов командной строки
function parseArgs($argv) {
    $args = [];
    $currentKey = null;
    
    for ($i = 1; $i < count($argv); $i++) {
        if (strpos($argv[$i], '--') === 0) {
            $currentKey = substr($argv[$i], 2);
            $args[$currentKey] = true;
        } elseif ($currentKey) {
            $args[$currentKey] = $argv[$i];
            $currentKey = null;
        }
    }
    
    return $args;
}

// Справка
function showHelp() {
    echo "🚀 Avito API Парсер\n\n";
    echo "Использование:\n";
    echo "  php cli/main.php search [options]\n\n";
    echo "Опции:\n";
    echo "  --query <текст>         Поисковая фраза\n";
    echo "  --location <id>         ID локации (например, 637640 для Москвы)\n";
    echo "  --specialization <id>   ID специализации (например, 10166 для IT)\n";
    echo "  --education <уровень>   Уровень образования (higher, secondary)\n";
    echo "  --gender <пол>          Пол (male, female)\n";
    echo "  --salary-min <сумма>    Минимальная зарплата\n";
    echo "  --salary-max <сумма>    Максимальная зарплата\n";
    echo "  --age-min <возраст>     Минимальный возраст\n";
    echo "  --age-max <возраст>     Максимальный возраст\n";
    echo "  --limit <число>         Количество результатов (по умолчанию: 20, макс: 100)\n";
    echo "  --format <формат>       Формат экспорта: json, csv (по умолчанию: json)\n";
    echo "  --output <файл>         Имя выходного файла\n";
    echo "  --help                  Показать эту справку\n\n";
    echo "Популярные локации:\n";
    echo "  637640 - Москва         637680 - Санкт-Петербург\n";
    echo "  653240 - Екатеринбург   653300 - Новосибирск\n";
    echo "  658510 - Казань         658560 - Нижний Новгород\n\n";
    echo "Популярные специализации:\n";
    echo "  10166 - IT, интернет    10167 - Медицина\n";
    echo "  10168 - Продажи         10172 - Строительство\n";
    echo "  10171 - Образование     10181 - Бухгалтерия\n\n";
    echo "Примеры:\n";
    echo "  php cli/main.php search --query \"программист\" --location 637640 --specialization 10166\n";
    echo "  php cli/main.php search --query \"врач\" --salary-min 50000 --education higher\n";
    echo "  php cli/main.php search --query \"менеджер\" --location 637680 --gender female --format csv\n\n";
}

// Основная логика
function main($argv) {
    $args = parseArgs($argv);
    
    if (isset($args['help']) || count($args) == 0) {
        showHelp();
        return;
    }
    
    $command = $argv[1] ?? null;
    
    if ($command !== 'search') {
        echo "❌ Неизвестная команда: $command\n";
        echo "Используйте --help для справки\n";
        return;
    }
    
    // Создаем парсер и авторизуемся
    $parser = new AvitoParser();
    if (!$parser->authenticate()) {
        return;
    }
    
    // Параметры поиска
    $searchParams = [
        'query' => $args['query'] ?? null,
        'location' => isset($args['location']) ? (int)$args['location'] : null,
        'salary_min' => isset($args['salary-min']) ? (int)$args['salary-min'] : null,
        'salary_max' => isset($args['salary-max']) ? (int)$args['salary-max'] : null,
        'age_min' => isset($args['age-min']) ? (int)$args['age-min'] : null,
        'age_max' => isset($args['age-max']) ? (int)$args['age-max'] : null,
        'limit' => isset($args['limit']) ? min((int)$args['limit'], 100) : 20,
        'page' => 1,
        'specialization' => isset($args['specialization']) ? (int)$args['specialization'] : null,
        'education_level' => $args['education'] ?? null,
        'gender' => $args['gender'] ?? null
    ];
    
    echo "🔎 Параметры поиска:\n";
    foreach ($searchParams as $key => $value) {
        if ($value !== null) {
            echo "   - $key: $value\n";
        }
    }
    echo "\n";
    
    // Поиск
    $result = $parser->searchResumes($searchParams);
    if (!$result) {
        return;
    }
    
    $resumes = $result['resumes'] ?? [];
    $meta = $result['meta'] ?? [];
    $total = isset($meta['pages']) ? $meta['pages'] * $meta['per_page'] : count($resumes);
    
    echo "📊 Найдено резюме: $total\n";
    echo "📄 Получено: " . count($resumes) . " результатов\n\n";
    
    // Краткий вывод результатов
    foreach (array_slice($resumes, 0, 5) as $index => $resume) {
        echo "👤 #" . ($index + 1) . ": " . ($resume['title'] ?? 'Без названия') . 
             " (ID: " . ($resume['id'] ?? 'N/A') . ")\n";
    }
    
    if (count($resumes) > 5) {
        echo "   ... и еще " . (count($resumes) - 5) . " резюме\n";
    }
    echo "\n";
    
    // Экспорт
    $format = $args['format'] ?? 'json';
    $filename = $args['output'] ?? null;
    
    $parser->exportResults($resumes, $format, $filename);
    
    echo "🎉 Готово!\n";
}

// Запуск
if (php_sapi_name() === 'cli') {
    main($argv);
} else {
    echo "Этот скрипт должен запускаться из командной строки\n";
}