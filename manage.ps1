# Avito API Парсер - PowerShell управление (обновленная версия)
# Установка кодировки UTF-8
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

param(
    [Parameter(Position=0)]
    [string]$Command = "help"
)

Write-Host "🚀 Avito API Парсер - PowerShell интерфейс" -ForegroundColor Green
Write-Host "============================================" -ForegroundColor Green
Write-Host ""

# Функция для проверки зависимостей
function Test-Dependencies {
    Write-Host "🔍 Проверяем зависимости..." -ForegroundColor Yellow
    
    # Проверяем PHP
    try {
        $phpVersion = php -v 2>$null
        if ($phpVersion) {
            Write-Host "✅ PHP установлен" -ForegroundColor Green
        } else {
            Write-Host "❌ PHP не найден" -ForegroundColor Red
            return $false
        }
    } catch {
        Write-Host "❌ PHP не найден" -ForegroundColor Red
        return $false
    }
    
    # Проверяем Composer
    try {
        $composerVersion = composer --version 2>$null
        if ($composerVersion) {
            Write-Host "✅ Composer установлен" -ForegroundColor Green
        } else {
            Write-Host "❌ Composer не найден" -ForegroundColor Red
            return $false
        }
    } catch {
        Write-Host "❌ Composer не найден" -ForegroundColor Red
        return $false
    }
    
    # Проверяем vendor
    if (Test-Path "vendor") {
        Write-Host "✅ Зависимости Composer установлены" -ForegroundColor Green
    } else {
        Write-Host "⚠️ Зависимости не установлены, запускаем composer install..." -ForegroundColor Yellow
        composer install
    }
    
    return $true
}

# Функция для тестирования API
function Test-API {
    Write-Host "🧪 Тестируем авторизацию в API..." -ForegroundColor Yellow
    php examples/correct_auth_example.php
    Write-Host ""
}

# Функция для демонстрации поиска
function Show-SearchDemo {
    Write-Host "🔍 Демонстрация поиска резюме..." -ForegroundColor Yellow
    
    $queries = @(
        @{query="программист"; location=637640; desc="IT специалисты в Москве"},
        @{query="врач"; location=637680; desc="Медики в СПб"},
        @{query="менеджер"; location=653240; desc="Менеджеры в Екатеринбурге"}
    )
    
    foreach ($searchQuery in $queries) {
        Write-Host "📋 $($searchQuery.desc):" -ForegroundColor Cyan
        $cmd = "php cli/main.php search --query `"$($searchQuery.query)`" --location $($searchQuery.location) --limit 3 --format json"
        Write-Host "   Команда: $cmd" -ForegroundColor Gray
        Invoke-Expression $cmd
        Write-Host ""
    }
}

# Главное меню
function Show-Menu {
    Write-Host "Выберите действие:" -ForegroundColor Cyan
    Write-Host "1. Проверить зависимости" -ForegroundColor White
    Write-Host "2. Тестировать авторизацию API" -ForegroundColor White
    Write-Host "3. Демонстрация поиска" -ForegroundColor White
    Write-Host "4. Интерактивный поиск" -ForegroundColor White
    Write-Host "5. Показать справку CLI" -ForegroundColor White
    Write-Host "0. Выход" -ForegroundColor White
    Write-Host ""
}

# Интерактивный поиск
function Start-InteractiveSearch {
    Write-Host "🔍 Интерактивный поиск резюме" -ForegroundColor Green
    Write-Host "=============================" -ForegroundColor Green
    
    $query = Read-Host "Поисковая фраза (например: программист, врач, менеджер)"
    if ([string]::IsNullOrEmpty($query)) {
        Write-Host "❌ Поисковая фраза обязательна" -ForegroundColor Red
        return
    }
    
    Write-Host ""
    Write-Host "Популярные локации:" -ForegroundColor Yellow
    Write-Host "637640 - Москва, 637680 - СПб, 653240 - Екатеринбург" -ForegroundColor Gray
    $location = Read-Host "ID локации (оставьте пустым для поиска по всей России)"
    
    $limit = Read-Host "Количество результатов (по умолчанию: 10, макс: 100)"
    if ([string]::IsNullOrEmpty($limit)) { $limit = "10" }
    
    $format = Read-Host "Формат экспорта (json/csv, по умолчанию: json)"
    if ([string]::IsNullOrEmpty($format)) { $format = "json" }
    
    # Строим команду
    $cmd = "php cli/main.php search --query `"$query`" --limit $limit --format $format"
    
    if (![string]::IsNullOrEmpty($location)) {
        $cmd += " --location $location"
    }
    
    Write-Host ""
    Write-Host "🚀 Выполняем поиск..." -ForegroundColor Green
    Write-Host "   Команда: $cmd" -ForegroundColor Gray
    Write-Host ""
    
    Invoke-Expression $cmd
}

# Основной цикл
do {
    Show-Menu
    $choice = Read-Host "Ваш выбор"
    
    switch ($choice) {
        "1" { Test-Dependencies }
        "2" { Test-API }
        "3" { Show-SearchDemo }
        "4" { Start-InteractiveSearch }
        "5" { php cli/main.php --help }
        "0" { 
            Write-Host "👋 До свидания!" -ForegroundColor Green
            break 
        }
        default { Write-Host "❌ Неверный выбор" -ForegroundColor Red }
    }
    
    if ($choice -ne "0") {
        Write-Host ""
        Write-Host "Нажмите Enter для продолжения..." -ForegroundColor Gray
        Read-Host
        Clear-Host
        Write-Host "🚀 Avito API Парсер - PowerShell интерфейс" -ForegroundColor Green
        Write-Host "============================================" -ForegroundColor Green
        Write-Host ""
    }
} while ($choice -ne "0")