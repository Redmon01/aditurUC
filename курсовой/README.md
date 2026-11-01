# ИС «Абитуриент»

Структура приведена к виду заданий КИМ 09.02.07-5-2027 (ГИА ДЭ БУ).

```
db/abiturient_db.sql          текущая БД (дамп phpMyAdmin, 14 таблиц)
db/notes.sql                  задание 5: таблица notes + тестовые записи
db/secretary.sql              раздел секретаря: orders.template_id + таблица order_items (состав приказа)
config/config.php             параметры БД, ключ шифрования, безопасность, API_TEST_MODE
src/                          ядро: db.php, Auth.php, Logger.php, Crypto.php
public/                       задание 4: ИС (document root)
  index.php  register.php  forgot.php  profile.php  dashboard.php  logout.php
  captcha/                    капча
  admin/                      панель администратора
  operator/                   оператор: заявления (проверка), списки
  secretary/                  секретарь: распределение, списки, приказы, документы абитуриентов
  assets/                     css, js, img (оформление без изменений)
  api/notes.php               задание 5: GET /notes
tests/notes.postman_collection.json   задание 5: коллекция с тестами (200, 500, JSON, 400)
docs/api.md                   задание 6: документация API по шаблону Прил. 3
docs/baglist.md               список известных багов
```

## Запуск
1. Импортировать `db/abiturient_db.sql`, затем `db/notes.sql` и `db/secretary.sql` (phpMyAdmin или `mysql -u root -p < файл`)
2. В `config/config.php` указать БД и `CRYPTO_KEY` (`bin2hex(random_bytes(32))`).
3. `php -S localhost:8000 -t public`
4. Postman: импортировать `tests/notes.postman_collection.json`, переменная `base_url`.
