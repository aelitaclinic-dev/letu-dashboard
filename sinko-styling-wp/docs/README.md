# Пакет сборки SINKO STYLING (sinkostyling.ru)

## Содержимое

- `preview/` — статический макет главной и карточки товара (ориентир L’Oréal Professionnel)
- `theme/sinko-styling/` — дочерняя тема Hello Elementor + вкладки товара WooCommerce
- `docs/VISUAL-BRIEF.md` — визуальный бриф
- `docs/EDITING.md` — инструкция по правкам в админке
- `scripts/deploy-ftp.sh` — бэкап public_html по FTP перед установкой

## Публикация на Beget

1. Секреты `BEGET_FTP_USER` / `BEGET_FTP_PASSWORD`
2. `scripts/deploy-ftp.sh` — копия текущей заглушки
3. Установка WordPress в `sinkostyling.ru/public_html` (Beget «одна кнопка» или `wp core download`)
4. Плагины: Elementor, WooCommerce, UpdraftPlus (+ Fluent Forms при интеграции Битрикс24)
5. Тема: Hello Elementor + загрузить `theme/sinko-styling`
6. Собрать главную в Elementor по `preview/index.html`
7. Создать товар-образец по `preview/product.html`

## Платные компоненты

Старт возможен на бесплатном стеке. Elementor Pro Advanced Solo ($84/год) — только после явного согласования.
