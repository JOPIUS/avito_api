import re

# Читаем XML файл
with open('locations.txt.txt', 'r', encoding='utf-8') as f:
    content = f.read()

print('Размер файла:', len(content), 'символов')

# Простой парсинг XML для извлечения всех локаций
locations = {}

# Извлекаем регионы
region_pattern = r'<Region[^>]*Id="(\d+)"[^>]*Name="([^"]+)"'
regions = re.findall(region_pattern, content)
print(f'Найдено регионов: {len(regions)}')

for id_val, name in regions:
    locations[int(id_val)] = name

# Извлекаем города
city_pattern = r'<City[^>]*Id="(\d+)"[^>]*Name="([^"]+)"'
cities = re.findall(city_pattern, content)
print(f'Найдено городов: {len(cities)}')

for id_val, name in cities:
    locations[int(id_val)] = name

print(f'Всего локаций: {len(locations)}')

# Создаем PHP файл с ПОЛНЫМ списком
php_content = '''<?php
/**
 * ПОЛНЫЙ справочник локаций Avito API 
 * Создан автоматически из XML файла локаций Avito
 * Содержит ВСЕ регионы и города России ({} локаций)
 * 
 * Использование:
 * - Поиск по частичному совпадению названия
 * - Возврат ID для отправки в API
 */

return [
'''.format(len(locations))

# Сортируем по ID для удобства
for loc_id in sorted(locations.keys()):
    name = locations[loc_id].replace('"', '\\"')
    php_content += f'    {loc_id} => "{name}",\n'

php_content += '];'

# Записываем в файл
with open('data/locations_full.php', 'w', encoding='utf-8') as f:
    f.write(php_content)

print('Создан файл data/locations_full.php с полным списком локаций')
print('Первые 10 локаций:')
for i, (loc_id, name) in enumerate(sorted(locations.items())[:10]):
    print(f'  {loc_id}: {name}')