<?php
/**
 * Основной лаунчер для Avito API парсера резюме
 */

// Проверяем, что скрипт запущен из командной строки
if (php_sapi_name() !== 'cli') {
    echo "Этот скрипт должен запускаться из командной строки\n";
    exit(1);
}

function showHelp() {
    echo "🚀 Avito API Парсер Резюме\n\n";
    echo "ОСНОВНОЙ ИНСТРУМЕНТ:\n";
    echo "  php cli/main.php                        - Запуск интерактивного парсера\n";
    echo "  php cli/resume_parser_interactive.php   - Прямой запуск интерактивного парсера\n\n";
}

// Обработка аргументов
$args = array_slice($argv, 1);

if (in_array('--help', $args) || in_array('-h', $args)) {
    showHelp();
    exit(0);
}

// Запускаем интерактивный парсер
echo "🚀 Запуск интерактивного парсера резюме Avito...\n\n";
require_once __DIR__ . '/resume_parser_interactive.php';
