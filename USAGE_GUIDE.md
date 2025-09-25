# 🚀 AVITO API - МНОГОПОТОЧНЫЙ ПАРСЕР РЕЗЮМЕ

## Быстрый старт на 20 потоков

### 1️⃣ Главный лаунчер (рекомендуется)
```bash
php launcher.php
```
**Выберите пункт 2 для многопоточного поиска**

### 2️⃣ Прямой запуск многопоточного парсера
```bash
# IT специалисты в Москве (20 потоков)
php cli/multithreaded.php --threads 20 --query "программист разработчик" --location 637640 --format xlsx

# Врачи в СПб (25 потоков)  
php cli/multithreaded.php --threads 25 --specialization 10167 --location 653240 --salary-min 50000 --format csv

# Продажи по всей России (30 потоков)
php cli/multithreaded.php --threads 30 --specialization 10168 --age-min 20 --age-max 45 --format json
```

### 3️⃣ Массовый поиск (автоматически 20+ потоков)
```bash
php cli/batch_search.php
```

### 4️⃣ Интерактивный режим (для новичков)
```bash
php cli/interactive.php
```

---

## ⚡ Примеры команд на 20 потоков

### Поиск по профессиям
```bash
# PHP разработчики
php cli/multithreaded.php --threads 20 --query "php разработчик backend" --salary-min 100000 --format xlsx

# Frontend разработчики  
php cli/multithreaded.php --threads 20 --query "javascript react vue" --location 637640 --format csv

# Python разработчики
php cli/multithreaded.php --threads 20 --query "python django flask" --age-min 22 --age-max 40 --format json

# Системные администраторы
php cli/multithreaded.php --threads 20 --query "системный администратор devops" --experience-min 2 --format xlsx
```

### Поиск по городам
```bash
# Москва - все IT специалисты
php cli/multithreaded.php --threads 20 --specialization 10166 --location 637640 --salary-min 80000 --format xlsx

# СПб - медицинские работники  
php cli/multithreaded.php --threads 20 --specialization 10167 --location 653240 --age-min 25 --format csv

# Новосибирск - инженеры
php cli/multithreaded.php --threads 20 --query "инженер конструктор" --location 644252 --format json

# Екатеринбург - продажи
php cli/multithreaded.php --threads 20 --specialization 10168 --location 641780 --salary-min 40000 --format xlsx
```

### Поиск по возрасту и опыту
```bash
# Молодые специалисты (до 30 лет)
php cli/multithreaded.php --threads 20 --age-max 30 --experience-min 1 --salary-min 50000 --format csv

# Опытные специалисты (30-50 лет)
php cli/multithreaded.php --threads 20 --age-min 30 --age-max 50 --experience-min 5 --format xlsx

# Стажеры и джуны
php cli/multithreaded.php --threads 20 --age-min 18 --age-max 28 --experience-max 2 --format json
```

---

## 🎯 Полный список параметров

### Основные параметры
- `--threads N` - количество потоков (1-50, рекомендуется 20-30)
- `--query "текст"` - поисковый запрос по резюме
- `--location ID` - ID города (637640=Москва, 653240=СПб)
- `--specialization ID` - ID специализации

### Фильтры
- `--age-min N` - минимальный возраст
- `--age-max N` - максимальный возраст  
- `--salary-min N` - минимальная зарплата
- `--experience-min N` - минимальный опыт (лет)

### Экспорт
- `--format FORMAT` - формат файла (json/csv/xlsx)
- `--filename NAME` - имя файла (без расширения)

### Примеры комбинаций
```bash
# Максимальная фильтрация
php cli/multithreaded.php \
  --threads 25 \
  --query "senior php разработчик" \
  --location 637640 \
  --specialization 10166 \
  --age-min 25 \
  --age-max 45 \
  --salary-min 150000 \
  --experience-min 3 \
  --format xlsx \
  --filename senior_php_moscow

# Широкий поиск
php cli/multithreaded.php \
  --threads 30 \
  --query "менеджер" \
  --age-min 22 \
  --salary-min 35000 \
  --format csv
```

---

## 📊 Производительность и лимиты

### Рекомендуемые настройки потоков
- **10-15 потоков** - для тестирования
- **20-25 потоков** - оптимально для большинства задач  
- **30-40 потоков** - для больших объемов данных
- **45-50 потоков** - максимум (осторожно с rate limit)

### Автоматические ограничения
- ✅ Лимит 10 запросов в секунду на поток
- ✅ Автоматические повторы при ошибках
- ✅ Экспоненциальная задержка при rate limit
- ✅ Мониторинг прогресса в реальном времени

### Типичная производительность (20 потоков)
- 📈 **200-400 резюме в минуту**
- 📈 **12,000-24,000 резюме в час**  
- 📈 **100+ резюме на одном потоке**

---

## 🎮 Готовые сценарии использования

### Сценарий 1: Поиск IT команды
```bash
# Backend разработчики
php cli/multithreaded.php --threads 20 --query "php python java backend" --salary-min 120000 --format xlsx --filename backend_developers

# Frontend разработчики  
php cli/multithreaded.php --threads 20 --query "react vue angular frontend" --salary-min 100000 --format xlsx --filename frontend_developers

# DevOps инженеры
php cli/multithreaded.php --threads 20 --query "devops kubernetes docker" --salary-min 140000 --format xlsx --filename devops_engineers
```

### Сценарий 2: Региональный набор
```bash
# Москва - топ специалисты
php cli/multithreaded.php --threads 25 --location 637640 --salary-min 100000 --experience-min 3 --format xlsx --filename moscow_experts

# СПб - средний уровень
php cli/multithreaded.php --threads 25 --location 653240 --salary-min 60000 --experience-min 1 --format xlsx --filename spb_middle

# Регионы - джуны  
php cli/multithreaded.php --threads 30 --age-max 30 --experience-max 2 --salary-min 40000 --format csv --filename regions_junior
```

### Сценарий 3: Отраслевой поиск
```bash
# Медицина
php cli/multithreaded.php --threads 20 --specialization 10167 --age-min 25 --experience-min 2 --format xlsx --filename medical_staff

# Образование
php cli/multithreaded.php --threads 20 --specialization 10169 --age-min 23 --salary-min 30000 --format csv --filename education_staff

# Финансы  
php cli/multithreaded.php --threads 20 --query "финансы банк аналитик" --salary-min 70000 --format xlsx --filename finance_experts
```

---

## 🔧 Устранение проблем

### Если парсер работает медленно
```bash
# Уменьшите количество потоков
php cli/multithreaded.php --threads 10 --query "ваш запрос"

# Проверьте интернет соединение
ping avito.ru
```

### Если получаете ошибки rate limit
```bash
# Используйте меньше потоков
php cli/multithreaded.php --threads 15 --query "ваш запрос"

# Или добавьте паузу между запросами в коде
```

### Если нет результатов
```bash
# Проверьте авторизацию
php examples/auth_test.php

# Упростите поисковый запрос
php cli/multithreaded.php --threads 20 --query "программист" --format json
```

---

## 🎯 Заключение

**Оптимальная команда для старта:**
```bash
php cli/multithreaded.php --threads 20 --query "ваша_профессия" --location 637640 --format xlsx
```

**Для массовой обработки:**
```bash
php cli/batch_search.php
```

**Для новичков:**
```bash
php launcher.php
```

---

## 📞 Техническая поддержка

При возникновении проблем:
1. Проверьте `php examples/auth_test.php`
2. Уменьшите количество потоков до 10-15
3. Проверьте интернет соединение
4. Убедитесь что у вас PHP 7.4+

**Удачного парсинга! 🚀**