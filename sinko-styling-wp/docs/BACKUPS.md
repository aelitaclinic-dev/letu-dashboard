# Резервное копирование sinkostyling.ru

## Что уже стоит

- Плагин **UpdraftPlus** установлен и активирован.
- Копия заглушки Beget до WP: локально `sinko-styling-wp/backups/beget-stub-*`, на сервере `/_stub_backup_20261202/`.

## Настройка UpdraftPlus (в админке)

1. **Настройки → UpdraftPlus Backups** (или **UpdraftPlus** в меню).
2. Вкладка **Settings / Настройки**:
   - файлы + база данных;
   - расписание: файлы раз в неделю, БД раз в день (минимум);
   - удалённое хранилище: Google Drive / S3 / Beget FTP-папка вне `public_html` (рекомендуется).
3. Нажмите **Save Changes**, затем **Backup Now**.

## Бэкапы Beget

В панели Beget: **Инструменты → Бэкап** — снимки аккаунта по расписанию хостинга. Это второй контур на случай сбоя плагина.

## Восстановление

### Через UpdraftPlus

1. **UpdraftPlus Backups → Existing Backups**.
2. Выберите дату → **Restore**.
3. Отметьте Database + Plugins + Themes + Uploads → **Restore**.

### Через Beget

1. Панель Beget → **Бэкап** → выбрать дату.
2. Восстановить каталог `sinkostyling.ru/public_html` и/или БД MySQL сайта.
3. Если восстанавливали только файлы — проверьте `wp-config.php` и таблицы БД.

### Заглушка «до WordPress»

Файлы: `sinko-styling-wp/backups/beget-stub-*/index.php` и `/_stub_backup_20261202/index.php` на FTP.
