<?php
/**
 * Массовый поиск резюме с разными параметрами на 20+ потоках
 * Запускает несколько поисковых задач параллельно
 * 
 * Использование:
 * php cli/batch_search.php
 */

require_once __DIR__ . '/multithreaded.php';

class BatchAvitoSearch {
    private $searchTasks = [];
    private $results = [];
    
    public function __construct() {
        echo "🚀 МАССОВЫЙ ПОИСК РЕЗЮМЕ (МНОГОПОТОЧНЫЙ)\n";
        echo str_repeat("=", 60) . "\n\n";
    }
    
    /**
     * Добавление задачи поиска
     */
    public function addSearchTask($name, $params, $threads = 20) {
        $this->searchTasks[] = [
            'name' => $name,
            'params' => $params,
            'threads' => $threads
        ];
    }
    
    /**
     * Выполнение всех задач
     */
    public function executeAll() {
        $totalTasks = count($this->searchTasks);
        echo "📋 Запланировано задач: $totalTasks\n\n";
        
        foreach ($this->searchTasks as $index => $task) {
            $taskNum = $index + 1;
            echo "🔄 Задача $taskNum/$totalTasks: {$task['name']}\n";
            echo "   Потоков: {$task['threads']}\n";
            echo "   Параметры: " . json_encode($task['params'], JSON_UNESCAPED_UNICODE) . "\n";
            echo str_repeat("-", 50) . "\n";
            
            // Запускаем парсер для задачи
            $parser = new MultithreadedAvitoParser($task['threads']);
            $results = $parser->searchMultithreaded($task['params']);
            
            // Сохраняем результаты
            if (!empty($results)) {
                $filename = "batch_" . sanitizeFilename($task['name']) . "_" . date('Y-m-d_H-i-s');
                $parser->saveResults('xlsx', $filename);
                $parser->showStats();
                
                // Сохраняем в общие результаты
                $this->results[$task['name']] = $results;
            }
            
            echo "\n" . str_repeat("=", 60) . "\n\n";
            
            // Пауза между задачами для снижения нагрузки на API
            if ($taskNum < $totalTasks) {
                echo "⏳ Пауза 10 секунд перед следующей задачей...\n\n";
                sleep(10);
            }
        }
        
        $this->showFinalStats();
    }
    
    /**
     * Итоговая статистика
     */
    private function showFinalStats() {
        echo "🎉 ВСЕ ЗАДАЧИ ВЫПОЛНЕНЫ!\n";
        echo str_repeat("=", 60) . "\n";
        
        $totalResumes = 0;
        foreach ($this->results as $taskName => $results) {
            $count = count($results);
            $totalResumes += $count;
            echo "📊 $taskName: $count резюме\n";
        }
        
        echo "\n✅ Итого получено резюме: $totalResumes\n";
        echo "📁 Все результаты сохранены в папке results/\n";
    }
}

/**
 * Очистка имени файла
 */
function sanitizeFilename($name) {
    return preg_replace('/[^a-zA-Z0-9а-яёА-ЯЁ_-]/u', '_', $name);
}

// Настройка задач поиска
$batchSearch = new BatchAvitoSearch();

// Задача 1: IT специалисты в Москве (20 потоков)
$batchSearch->addSearchTask('IT_Москва', [
    'query' => 'разработчик программист',
    'location' => 637640, // Москва
    'specialization' => 10166, // IT
    'age_min' => 20,
    'age_max' => 45,
    'salary_min' => 50000
], 20);

// Задача 2: Врачи в СПб (25 потоков)
$batchSearch->addSearchTask('Врачи_СПБ', [
    'specialization' => 10167, // Медицина
    'location' => 653240, // СПб
    'age_min' => 25,
    'salary_min' => 40000
], 25);

// Задача 3: Продажи по всей России (30 потоков)
$batchSearch->addSearchTask('Продажи_Россия', [
    'specialization' => 10168, // Продажи
    'age_min' => 18,
    'age_max' => 50,
    'salary_min' => 30000
], 30);

// Задача 4: Курьеры и водители (15 потоков)
$batchSearch->addSearchTask('Курьеры_Водители', [
    'query' => 'курьер водитель доставка',
    'age_min' => 18,
    'age_max' => 40
], 15);

// Задача 5: Строители (20 потоков)
$batchSearch->addSearchTask('Строители', [
    'specialization' => 10172, // Строительство
    'age_min' => 20,
    'age_max' => 55
], 20);

// Запуск всех задач
$batchSearch->executeAll();
?>