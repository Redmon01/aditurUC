# ИС «Абитуриент»

Структура приведена к виду заданий КИМ 09.02.07-5-2027 (ГИА ДЭ БУ).

```
db/abiturient_db(2).sql       актуальный дамп БД (phpMyAdmin, включает order_items и orders.template_id)
db/abiturient_db.sql          прежняя версия дампа (14 таблиц)
db/notes.sql                  задание 5: таблица notes + тестовые записи
db/secretary.sql              нужен только к прежнему дампу; в abiturient_db(2).sql уже учтён
db/exam_tasks_bu.sql          задания 1–3: новые таблицы (контрагенты, direction_exams)
db/Заказчики.json + import_counterparties.php/.sql   задание 2: импорт JSON из КИМ без изменений
db/query_total_score.sql      задание 3: запрос итогового конкурсного балла заявления
docs/ER_diagram.pdf           задание 1: ER-диаграмма БД «Абитуриент» (исходник docs/er.dot)
docs/API_documentation.docx   задание 6: документация API по шаблону Прил. 3
docs/exam_notes.md            как задания КИМ перенесены на тему ИС «Абитуриент»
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
1. Создать БД `abiturient_db` и импортировать `db/abiturient_db(2).sql`, затем `db/notes.sql` (phpMyAdmin или `mysql -u root -p abiturient_db < файл`).
   `db/secretary.sql` нужен только если используется прежний `abiturient_db.sql`.
   Задания 1–3: после дампа выполнить `db/exam_tasks_bu.sql`, затем `php db/import_counterparties.php` (или `db/import_counterparties.sql`), запрос — `db/query_total_score.sql`.
2. В `config/config.php` указать БД и `CRYPTO_KEY` (`bin2hex(random_bytes(32))`).
3. `php -S localhost:8000 -t public`
4. Postman: импортировать `tests/notes.postman_collection.json`, переменная `base_url`.
