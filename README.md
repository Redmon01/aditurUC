# aditurUC — ИС «Абитуриент»

## Структура

```
config/config.php     настройки БД, ключ шифрования, параметры безопасности
src/                  ядро: db.php, Auth.php, Crypto.php, Logger.php
public/               корень веб-сервера (document root)
  index.php           вход
  register.php        регистрация абитуриента
  forgot.php          восстановление пароля
  dashboard.php       перенаправление по роли
  logout.php          выход
  captcha/            get.php, check.php + наборы картинок (set1…)
  admin/              панель администратора
  lk/                 личный кабинет абитуриента (pages/ — вкладки)
  api/                API-заглушка (CSRF-токен, остальное 501)
  assets/css|js|img   стили, скрипты, изображения
tools/                служебное, не для публикации: test_db.php, editor.html
```

## Запуск

1. В `config/config.php` укажите параметры БД и `CRYPTO_KEY` (`bin2hex(random_bytes(32))`).
2. Направьте document root на папку `public/`
   (или: `php -S localhost:8000 -t public`).
3. Папку `tools/` на боевой сервер не выкладывайте.
