@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo 🚀 Avito API Парсер - Быстрый старт
echo ================================
echo.
echo Доступные команды:
echo 1. php examples/correct_auth_example.php          - Тест авторизации
echo 2. php examples/working_resume_search.php         - Тест поиска резюме
echo 3. php cli/main.php --help                        - Справка по CLI
echo 4. php cli/main.php search --query "программист"  - Поиск программистов
echo.
echo Для выхода нажмите любую клавишу...
pause >nul