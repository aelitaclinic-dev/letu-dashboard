# Секреты окружения для sinkostyling.ru

| Имя | Назначение |
|---|---|
| `BEGET_FTP_PASSWORD` | FTP `natnizat_sinko` @ `natnizat.beget.tech` |
| `BEGET_DB_NAME` | Имя MySQL БД |
| `BEGET_DB_USER` | Пользователь MySQL |
| `BEGET_DB_PASSWORD` | Пароль MySQL |
| `BEGET_DB_HOST` | Хост MySQL (часто `localhost` или `*.mysql.beget.tech`) |

## Если секреты «добавлены», но агент их не видит

Секреты из **Dashboard → Environments** попадают в **новые** запуски агента.  
Уже идущий run получает значения только через карточку **Add secrets** в чате (как с `BEGET_FTP_PASSWORD`).

### Точное действие в интерфейсе

1. В этом чате Cloud Agent найдите карточку **«Инъекция MySQL-секретов в текущий запуск»** / **Add secrets**.
2. Введите значения для `BEGET_DB_NAME`, `BEGET_DB_USER`, `BEGET_DB_PASSWORD`, `BEGET_DB_HOST` (если карточка показана).
3. Подтвердите (**Save / Continue**).
4. Напишите в чат: «секреты инжектированы» — агент продолжит установку без нового запуска.

**Альтернатива:** **Restart agent** / новый Follow-up на том же окружении — тогда секреты подтянутся из Environment Secrets автоматически.

Не присылайте значения паролей в чат текстом.
