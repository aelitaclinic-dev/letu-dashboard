#!/usr/bin/env python3
"""Complete WordPress install on sinkostyling.ru using env secrets (no secret printing)."""
from __future__ import annotations

import json
import os
import secrets
import string
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from http.cookiejar import Cookie, CookieJar
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
FTP = ROOT / "scripts" / "beget_ftp.py"
SITE = "https://sinkostyling.ru"


def presence(name: str) -> bool:
    return bool(os.environ.get(name))


def require_secrets() -> dict[str, str]:
    needed = ["BEGET_FTP_PASSWORD", "BEGET_DB_NAME", "BEGET_DB_USER", "BEGET_DB_PASSWORD"]
    missing = [n for n in needed if not presence(n)]
    if missing:
        print("MISSING_SECRETS", ",".join(missing))
        sys.exit(2)
    host = os.environ.get("BEGET_DB_HOST") or "localhost"
    print("SECRETS_OK")
    print("BEGET_DB_HOST_SET", "yes" if os.environ.get("BEGET_DB_HOST") else "default_localhost")
    return {
        "db_name": os.environ["BEGET_DB_NAME"],
        "db_user": os.environ["BEGET_DB_USER"],
        "db_password": os.environ["BEGET_DB_PASSWORD"],
        "db_host": host,
        "ftp_password": os.environ["BEGET_FTP_PASSWORD"],
    }


def ftp_put(local: Path, remote: str) -> None:
    import importlib.util

    spec = importlib.util.spec_from_file_location("beget_ftp", FTP)
    mod = importlib.util.module_from_spec(spec)
    assert spec and spec.loader
    spec.loader.exec_module(mod)
    mod.cmd_put(type("A", (), {"local": str(local), "remote": remote})())


def ftp_mirror_theme() -> None:
    import importlib.util

    spec = importlib.util.spec_from_file_location("beget_ftp", FTP)
    mod = importlib.util.module_from_spec(spec)
    assert spec and spec.loader
    spec.loader.exec_module(mod)
    theme_local = ROOT / "theme" / "sinko-styling"
    mod.cmd_mirror_up(
        type("A", (), {"local": str(theme_local), "remote": "/wp-content/themes/sinko-styling"})()
    )


def http_opener():
    cj = CookieJar()
    opener = urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(cj),
        urllib.request.HTTPSHandler(),
    )
    cj.set_cookie(
        Cookie(
            0,
            "beget",
            "begetok",
            None,
            False,
            "sinkostyling.ru",
            False,
            False,
            "/",
            False,
            False,
            None,
            False,
            None,
            None,
            {},
        )
    )
    return opener


def post_form(opener, url: str, data: dict, timeout: int = 300) -> str:
    body = urllib.parse.urlencode(data).encode()
    req = urllib.request.Request(
        url,
        data=body,
        headers={
            "User-Agent": "sinko-installer/1.0",
            "Content-Type": "application/x-www-form-urlencoded",
        },
        method="POST",
    )
    with opener.open(req, timeout=timeout) as r:
        return r.read().decode("utf-8", "replace")


def gen_password(n: int = 24) -> str:
    alphabet = string.ascii_letters + string.digits + "!@#$%^&*-_"
    return "".join(secrets.choice(alphabet) for _ in range(n))


def main() -> int:
    cfg = require_secrets()
    opener = http_opener()

    admin_user = os.environ.get("SINKO_WP_ADMIN_USER", "sinko_admin")
    admin_email = os.environ.get("SINKO_WP_ADMIN_EMAIL", "hello@sinkostyling.ru")
    admin_password = os.environ.get("SINKO_WP_ADMIN_PASSWORD") or gen_password()
    creds_path = Path("/tmp/sinko-wp-admin-credentials.json")
    creds_path.write_text(
        json.dumps(
            {
                "url": f"{SITE}/wp-admin/",
                "user": admin_user,
                "email": admin_email,
                "password": admin_password,
            },
            ensure_ascii=False,
            indent=2,
        ),
        encoding="utf-8",
    )
    os.chmod(creds_path, 0o600)
    print("ADMIN_CREDS_FILE", str(creds_path))

    # Upload installer
    ftp_put(ROOT / "scripts" / "install-wp-beget.php", "/install-wp-beget.php")
    print("UPLOAD_INSTALLER_OK")

    try:
        out = post_form(
            opener,
            f"{SITE}/install-wp-beget.php",
            {
                "db_name": cfg["db_name"],
                "db_user": cfg["db_user"],
                "db_password": cfg["db_password"],
                "db_host": cfg["db_host"],
                "site_title": "SINKO STYLING",
                "admin_user": admin_user,
                "admin_password": admin_password,
                "admin_email": admin_email,
                "language": "ru_RU",
            },
            timeout=600,
        )
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace")
        print("INSTALL_HTTP_ERROR", e.code)
        print(body[:2000])
        return 1

    # Never print DB secrets; installer output is safe
    print(out)
    if "DONE" not in out and "already installed" not in out.lower():
        return 1

    # Upload child theme then plugins bootstrap
    print("UPLOAD_THEME")
    ftp_mirror_theme()
    ftp_put(ROOT / "scripts" / "bootstrap-plugins.php", "/bootstrap-plugins.php")
    try:
        out2 = post_form(opener, f"{SITE}/bootstrap-plugins.php", {"ok": "1"}, timeout=900)
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace")
        print("PLUGINS_HTTP_ERROR", e.code)
        print(body[:2000])
        return 1
    print(out2)
    if "DONE" not in out2:
        return 1

    print("WP_INSTALL_COMPLETE")
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
