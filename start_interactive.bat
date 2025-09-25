@echo off
chcp 65001 >nul
title Avito Resume Parser - Interactive Mode

echo 🚀 Запуск интерактивного парсера резюме Avito...
echo.

php cli/resume_parser_interactive.php

echo.
echo Нажмите любую клавишу для выхода...
pause >nul