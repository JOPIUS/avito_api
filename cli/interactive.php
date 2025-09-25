<?php
/**
 * Интерактивный CLI для Avito API парсера
 * 
 * Использование:
 * php cli/interactive.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;

class InteractiveAvitoParser {
    private $clientId;
    private $clientSecret;
    private $httpClient;
    private $accessToken;
    private $locations;
    private $specializations;
    
    public function __construct() {
        $this->clientId = 'o5U_f0aNEz09iP-1F-eC';
        $this->clientSecret = 'RiE4B7mmODS3msEyVgwxcq2WaIcnaZaHIzIqNhyy';
        $this->httpClient = new Client([
            'base_uri' => 'https://api.avito.ru',
            'timeout' => 30
        ]);
        
        // Загружаем справочники
        $this->locations = require __DIR__ . '/../data/locations.php';
        $this->specializations = require __DIR__ . '/../data/specializations.php';
    }
    
    /**
     * Авторизация в API
     */
    public function authenticate() {
        try {
            echo "🔑 Авторизация в Avito API...\n";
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
            
            echo "✅ Авторизация успешна! Token: " . substr($this->accessToken, 0, 20) . "...\n\n";
            return true;
        } catch (Exception $e) {
            echo "❌ Ошибка авторизации: " . $e->getMessage() . "\n";
            return false;
        }
    }
    
    /**
     * Поиск локации по частичному совпадению
     */
    public function searchLocation($query) {
        $query = mb_strtolower(trim($query));
        $matches = [];
        
        foreach ($this->locations as $id => $locationName) {
            // Теперь locationName - это просто строка
            $name = mb_strtolower($locationName);
            
            if (strpos($name, $query) !== false) {
                $matches[$id] = $locationName;
            }
        }
        
        return $matches;
    }
    
    /**
     * Поиск специализации по частичному совпадению
     */
    public function searchSpecialization($query) {
        $query = mb_strtolower(trim($query));
        $matches = [];
        
        foreach ($this->specializations as $id => $name) {
            $name_lower = mb_strtolower($name);
            
            if (strpos($name_lower, $query) !== false) {
                $matches[$id] = $name;
            }
        }
        
        return $matches;
    }
    
    /**
     * Интерактивный выбор локации
     */
    public function selectLocation() {
        echo "🌍 ВЫБОР ЛОКАЦИИ\n";
        echo "Введите часть названия города или региона: ";
        $query = trim(fgets(STDIN));
        
        if (empty($query)) {
            echo "⚠️  Локация не указана, поиск по всей России\n";
            return null;
        }
        
        $matches = $this->searchLocation($query);
        
        if (empty($matches)) {
            echo "❌ Локации не найдены по запросу: $query\n";
            return $this->selectLocation();
        }
        
        echo "\n📍 Найденные локации:\n";
        $options = [];
        $i = 1;
        
        foreach ($matches as $id => $locationName) {
            echo "  $i) $locationName - ID: $id\n";
            $options[$i] = $id;
            $i++;
        }
        
        echo "  0) Искать заново\n";
        echo "Выберите номер (Enter - пропустить): ";
        
        $choice = trim(fgets(STDIN));
        
        if ($choice === '') {
            return null;
        }
        
        if ($choice === '0') {
            return $this->selectLocation();
        }
        
        if (isset($options[(int)$choice])) {
            $selectedId = $options[(int)$choice];
            $selectedLocationName = $matches[$selectedId];
            echo "✅ Выбрана локация: $selectedLocationName (ID: $selectedId)\n\n";
            return $selectedId;
        }
        
        echo "❌ Неверный выбор\n";
        return $this->selectLocation();
    }
    
    /**
     * Интерактивный выбор специализации
     */
    public function selectSpecialization() {
        echo "💼 ВЫБОР СПЕЦИАЛИЗАЦИИ\n";
        echo "Введите часть названия специализации: ";
        $query = trim(fgets(STDIN));
        
        if (empty($query)) {
            echo "⚠️  Специализация не указана, поиск по всем сферам\n";
            return null;
        }
        
        $matches = $this->searchSpecialization($query);
        
        if (empty($matches)) {
            echo "❌ Специализации не найдены по запросу: $query\n";
            return $this->selectSpecialization();
        }
        
        echo "\n📋 Найденные специализации:\n";
        $options = [];
        $i = 1;
        
        foreach ($matches as $id => $name) {
            echo "  $i) $name - ID: $id\n";
            $options[$i] = $id;
            $i++;
        }
        
        echo "  0) Искать заново\n";
        echo "Выберите номер (Enter - пропустить): ";
        
        $choice = trim(fgets(STDIN));
        
        if ($choice === '') {
            return null;
        }
        
        if ($choice === '0') {
            return $this->selectSpecialization();
        }
        
        if (isset($options[(int)$choice])) {
            $selectedId = $options[(int)$choice];
            $selectedName = $matches[$selectedId];
            echo "✅ Выбрана специализация: $selectedName (ID: $selectedId)\n\n";
            return $selectedId;
        }
        
        echo "❌ Неверный выбор\n";
        return $this->selectSpecialization();
    }
    
    /**
     * Сбор всех параметров поиска
     */
    public function collectSearchParams() {
        echo "🔧 НАСТРОЙКА ПАРАМЕТРОВ ПОИСКА\n";
        echo "=" . str_repeat("=", 50) . "\n\n";
        
        $params = [
            'per_page' => 100,
            'fields' => 'title,location,specialization,education_level,total_experience,gender,age,salary,is_purchased,created_at,updated_at,nationality,driver_licence,medical_book'
        ];
        
        // Поисковая фраза
        echo "🔍 ПОИСКОВАЯ ФРАЗА\n";
        echo "Введите ключевые слова для поиска (Enter - пропустить): ";
        $query = trim(fgets(STDIN));
        if (!empty($query)) {
            $params['query'] = $query;
            echo "✅ Поисковая фраза: \"$query\"\n\n";
        }
        
        // Локация
        $locationId = $this->selectLocation();
        if ($locationId) {
            $params['location'] = $locationId;
        }
        
        // Специализация
        $specializationId = $this->selectSpecialization();
        if ($specializationId) {
            $params['specialization'] = $specializationId;
        }
        
        // Возраст
        echo "👤 ВОЗРАСТ\n";
        echo "Минимальный возраст (14-99, Enter - пропустить): ";
        $ageMin = trim(fgets(STDIN));
        if (is_numeric($ageMin) && $ageMin >= 14 && $ageMin <= 99) {
            $params['age_min'] = (int)$ageMin;
            echo "✅ Минимальный возраст: $ageMin лет\n";
        }
        
        echo "Максимальный возраст (18-99, Enter - пропустить): ";
        $ageMax = trim(fgets(STDIN));
        if (is_numeric($ageMax) && $ageMax >= 18 && $ageMax <= 99) {
            $params['age_max'] = (int)$ageMax;
            echo "✅ Максимальный возраст: $ageMax лет\n";
        }
        echo "\n";
        
        // Пол
        echo "⚧ ПОЛ\n";
        echo "1) Мужской  2) Женский  3) Любой\n";
        echo "Выберите (Enter - любой): ";
        $gender = trim(fgets(STDIN));
        $genderMap = ['1' => 'male', '2' => 'female'];
        if (isset($genderMap[$gender])) {
            $params['gender'] = $genderMap[$gender];
            echo "✅ Пол: " . ($gender == '1' ? 'мужской' : 'женский') . "\n";
        }
        echo "\n";
        
        // Опыт работы
        echo "💼 ОПЫТ РАБОТЫ (в годах)\n";
        echo "Минимальный опыт (0-50, Enter - пропустить): ";
        $expMin = trim(fgets(STDIN));
        if (is_numeric($expMin) && $expMin >= 0 && $expMin <= 50) {
            $params['experience_min'] = (int)$expMin;
            echo "✅ Минимальный опыт: $expMin лет\n";
        }
        
        echo "Максимальный опыт (0-50, Enter - пропустить): ";
        $expMax = trim(fgets(STDIN));
        if (is_numeric($expMax) && $expMax >= 0 && $expMax <= 50) {
            $params['experience_max'] = (int)$expMax;
            echo "✅ Максимальный опыт: $expMax лет\n";
        }
        echo "\n";
        
        // Зарплата
        echo "💰 ЗАРПЛАТА\n";
        echo "Минимальная зарплата в рублях (Enter - пропустить): ";
        $salaryMin = trim(fgets(STDIN));
        if (is_numeric($salaryMin) && $salaryMin > 0) {
            $params['salary_min'] = (int)$salaryMin;
            echo "✅ Минимальная зарплата: " . number_format($salaryMin, 0, ',', ' ') . " ₽\n";
        }
        
        echo "Максимальная зарплата в рублях (Enter - пропустить): ";
        $salaryMax = trim(fgets(STDIN));
        if (is_numeric($salaryMax) && $salaryMax > 0) {
            $params['salary_max'] = (int)$salaryMax;
            echo "✅ Максимальная зарплата: " . number_format($salaryMax, 0, ',', ' ') . " ₽\n";
        }
        echo "\n";
        
        // График работы
        echo "📅 ГРАФИК РАБОТЫ\n";
        echo "1) Полный день  2) Неполный день  3) Гибкий  4) Удаленно  5) Любой\n";
        echo "Выберите (Enter - любой): ";
        $schedule = trim(fgets(STDIN));
        $scheduleMap = [
            '1' => 'full-day',
            '2' => 'partial-day', 
            '3' => 'flexible',
            '4' => 'remote'
        ];
        if (isset($scheduleMap[$schedule])) {
            $params['schedule'] = $scheduleMap[$schedule];
            $scheduleNames = [
                '1' => 'полный день',
                '2' => 'неполный день',
                '3' => 'гибкий',
                '4' => 'удаленно'
            ];
            echo "✅ График работы: " . $scheduleNames[$schedule] . "\n";
        }
        echo "\n";
        
        return $params;
    }
    
    /**
     * Выполнение поиска резюме
     */
    public function searchResumes($params) {
        $allResumes = [];
        $page = 1;
        $maxPages = 50; // Лимит Avito API
        
        echo "🔍 Начинаем поиск резюме...\n";
        
        while ($page <= $maxPages) {
            $params['page'] = $page;
            
            try {
                $response = $this->httpClient->get('/job/v1/resumes', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->accessToken,
                        'Content-Type' => 'application/json'
                    ],
                    'query' => $params
                ]);
                
                $data = json_decode($response->getBody()->getContents(), true);
                $resumes = $data['resumes'] ?? [];
                
                if (empty($resumes)) {
                    echo "📄 Страница $page: резюме закончились\n";
                    break;
                }
                
                $allResumes = array_merge($allResumes, $resumes);
                echo "📄 Страница $page: получено " . count($resumes) . " резюме, всего: " . count($allResumes) . "\n";
                
                $page++;
                usleep(350000); // 350ms задержка между запросами
                
            } catch (Exception $e) {
                echo "❌ Ошибка на странице $page: " . $e->getMessage() . "\n";
                break;
            }
        }
        
        echo "\n✅ Поиск завершен! Найдено резюме: " . count($allResumes) . "\n";
        return $allResumes;
    }
    
    /**
     * Сохранение результатов
     */
    public function saveResults($resumes, $format = 'json') {
        if (empty($resumes)) {
            echo "⚠️  Нет данных для сохранения\n";
            return;
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $filename = "avito_resumes_$timestamp.$format";
        $filepath = __DIR__ . "/../output/$filename";
        
        // Создаем папку output если её нет
        if (!is_dir(__DIR__ . '/../output')) {
            mkdir(__DIR__ . '/../output', 0755, true);
        }
        
        if ($format === 'json') {
            file_put_contents($filepath, json_encode($resumes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } elseif ($format === 'csv') {
            $this->saveAsCSV($resumes, $filepath);
        }
        
        echo "💾 Результаты сохранены: $filename\n";
        echo "📁 Полный путь: $filepath\n";
    }
    
    /**
     * Сохранение в CSV
     */
    private function saveAsCSV($resumes, $filepath) {
        $fp = fopen($filepath, 'w');
        fputcsv($fp, [
            'ID', 'Название', 'Возраст', 'Пол', 'Локация', 'Зарплата', 
            'Опыт', 'Образование', 'Дата создания', 'Дата обновления', 'Ссылка'
        ]);
        
        foreach ($resumes as $resume) {
            $location = $resume['location'] ?? [];
            $salary = $resume['salary'] ?? [];
            
            fputcsv($fp, [
                $resume['id'] ?? '',
                $resume['title'] ?? '',
                $resume['age'] ?? '',
                $resume['gender'] ?? '',
                ($location['title'] ?? ''),
                isset($salary['amount']) ? $salary['amount'] . ' ' . ($salary['currency'] ?? '') : '',
                $resume['total_experience'] ?? '',
                $resume['education_level'] ?? '',
                $resume['created_at'] ?? '',
                $resume['updated_at'] ?? '',
                $resume['url'] ?? ''
            ]);
        }
        
        fclose($fp);
    }
    
    /**
     * Главный метод запуска
     */
    public function run() {
        echo "🚀 AVITO API РЕЗЮМЕ ПАРСЕР\n";
        echo "=" . str_repeat("=", 50) . "\n\n";
        
        // Авторизация
        if (!$this->authenticate()) {
            return;
        }
        
        // Сбор параметров
        $params = $this->collectSearchParams();
        
        // Показываем итоговые параметры
        echo "📋 ИТОГОВЫЕ ПАРАМЕТРЫ ПОИСКА:\n";
        foreach ($params as $key => $value) {
            if (!in_array($key, ['per_page', 'fields'])) {
                echo "  $key: $value\n";
            }
        }
        
        echo "\nНачать поиск? (y/N): ";
        $confirm = trim(fgets(STDIN));
        
        if (strtolower($confirm) !== 'y') {
            echo "❌ Поиск отменен\n";
            return;
        }
        
        // Поиск резюме
        $resumes = $this->searchResumes($params);
        
        if (empty($resumes)) {
            echo "⚠️  Резюме не найдены\n";
            return;
        }
        
        // Выбор формата сохранения
        echo "\n💾 Выберите формат сохранения:\n";
        echo "1) JSON  2) CSV\n";
        echo "Выбор (1-2): ";
        $formatChoice = trim(fgets(STDIN));
        
        $format = ($formatChoice === '2') ? 'csv' : 'json';
        
        // Сохранение результатов
        $this->saveResults($resumes, $format);
        
        echo "\n🎉 Готово!\n";
    }
}

// Запуск скрипта
$parser = new InteractiveAvitoParser();
$parser->run();