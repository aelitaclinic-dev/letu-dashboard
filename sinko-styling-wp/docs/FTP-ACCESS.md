# FTP-доступ sinkostyling.ru

| Параметр | Значение |
|---|---|
| Сервер | `natnizat.beget.tech` |
| Логин | `natnizat_sinko` |
| Папка | `/sinkostyling.ru/public_html` (у FTP-пользователя часто chroot → `/`) |
| SSH | выключен |

## Облачный агент Cursor

1. Откройте окружение: [Cloud Agents → Environments](https://cursor.com/dashboard/cloud-agents/environments/e/98bf56d2-d7c5-11f1-ba91-f63b1661ac50)  
   или: **Cursor Dashboard → Cloud Agents → Secrets / Environment secrets**
2. Добавьте секрет:
   - **Имя:** `BEGET_FTP_PASSWORD`
   - **Значение:** пароль FTP-пользователя `natnizat_sinko`
3. Пароль в чат и в Git не отправляйте.
4. Напишите в этот чат: «пароль добавлен».

Логин и хост агент уже знает; отдельные секреты для них не обязательны.

## Локальный Cursor (вне Git)

Вариант A — файл вне репозитория:

```bash
# например ~/.config/sinko/beget-ftp.env  (права 600)
export BEGET_FTP_HOST=natnizat.beget.tech
export BEGET_FTP_USER=natnizat_sinko
export BEGET_FTP_PASSWORD='…'
```

Подключать перед работой: `set -a; source ~/.config/sinko/beget-ftp.env; set +a`

Вариант B — `~/.netrc` (права 600):

```
machine natnizat.beget.tech
login natnizat_sinko
password …
```

Не коммитьте `.env`, `.netrc` и файлы с паролем. В `.gitignore` репозитория их быть не должно как секретов проекта.
