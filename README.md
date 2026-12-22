# Умная мусорная корзина на ESP32 / Smart trash bin on ESP32

Учебный проект: бесконтактная мусорная корзина на ESP32 (MicroPython) с серверной частью на PHP и MySQL и веб-панелью.
Student project: a touchless trash bin on ESP32 (MicroPython) with a PHP/MySQL server and a web panel.

Лицензия / License: MIT (см. файл `LICENSE`).

## Состав проекта

| Папка | Содержимое |
| --- | --- |
| `esp32/main.py` | Прошивка устройства на MicroPython: датчик, сервопривод, конечный автомат режимов AUTO / MANUAL / DEMO / SAFE, обмен с сервером по HTTP |
| `esp32/standalone_no_wifi.py` | Упрощённая версия без Wi-Fi: только датчик и сервопривод |
| `server/api/` | PHP-скрипты: `get_state.php`, `update_state.php`, `get_history.php`, `db.php` |
| `server/index.html`, `style.css`, `app.js` | Веб-панель (опрос сервера каждые 2 с) |
| `server/setup.php`, `server/database/schema.sql` | Создание базы данных `iot_system` |

## Оборудование

| Компонент | Контакт ESP32 |
| --- | --- |
| HC-SR04 TRIG | D5 |
| HC-SR04 ECHO | D18 (через делитель напряжения до 3,3 В) |
| Сервопривод SG90, сигнал | D13 |
| Питание HC-SR04 и SG90 | VIN (5 В) и GND |

Выход ECHO у HC-SR04 имеет уровень около 5 В, поэтому на входе D18 нужен делитель напряжения (например, один резистор вверху и два последовательных внизу, либо 1 кОм и 2 кОм).

## Запуск

1. Установите Apache, PHP и MySQL (например, XAMPP). Скопируйте содержимое папки `server` в `htdocs/trash-bin-lab6/`.
2. Откройте в браузере `http://localhost:8888/trash-bin-lab6/setup.php` (порт зависит от настроек Apache). Должно появиться «OK».
3. Откройте `http://localhost:8888/trash-bin-lab6/` — веб-панель.
4. В `esp32/main.py` заполните `WIFI_SSID`, `WIFI_PASS` и `HOST` (IP-адрес компьютера с сервером), загрузите файл на плату как `main.py`.

## Ограничения (учебный прототип)

- Нет аутентификации и шифрования; изменяющие запросы передаются методом GET.
- Параметры доступа к MySQL в `server/api/db.php` — стандартные для локальной учебной среды (`root`). Не используйте их в реальной эксплуатации.
- Для практического применения нужны токен устройства, HTTPS и метод POST.
