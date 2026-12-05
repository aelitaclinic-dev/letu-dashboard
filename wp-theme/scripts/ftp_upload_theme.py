#!/usr/bin/env python3
"""Upload selected sinko-styling theme files via Beget FTP with PASV IP retries."""

from __future__ import annotations

import os
import re
import socket
import sys
import time
from pathlib import Path

HOST = sys.argv[1] if len(sys.argv) > 1 else "natnizat.beget.tech"
USER = os.environ["BEGET_DB_USER"]
# Prefer BEGET_SFTP_PASS when BEGET_FTP_PASSWORD is stale/incorrect.
PW = os.environ.get("BEGET_SFTP_PASS") or os.environ["BEGET_FTP_PASSWORD"]
LOCAL = Path(sys.argv[2] if len(sys.argv) > 2 else "wp-theme/sinko-styling").resolve()
REMOTE_BASE = "/wp-content/themes/sinko-styling"

FILES = [
    "style.css",
    "functions.php",
    "front-page.php",
    "header.php",
    "footer.php",
    "inc/mega-menu.php",
    "inc/academy.php",
    "page-templates/academy.php",
    "template-parts/sinko-header.php",
    "assets/css/header.css",
    "assets/css/home.css",
    "assets/css/academy.css",
    "assets/js/header.js",
    "assets/js/footer.js",
    "assets/js/home.js",
    "assets/js/academy.js",
    "inc/home-slider.php",
    "inc/footer-data.php",
    "inc/legal-pages.php",
    "inc/footer-capture.php",
    "inc/partnership-capture.php",
    "page-templates/legal.php",
    "assets/css/footer.css",
    "assets/css/legal.css",
    "assets/images/partners/wb.svg",
    "assets/images/partners/ozon.svg",
    "assets/images/partners/letoile.svg",
    "assets/images/partners/ooo.svg",
    "assets/images/hero-slide-care.jpg",
    "assets/images/hero-slide-argan-oil-duo.jpg",
    "assets/images/hero-slide-argan-oil-duo-mobile.jpg",
    "assets/images/hero-thumb-argan-oil-duo.jpg",
    "assets/images/hero-slide-color.jpg",
    "assets/images/hero-slide-reconstruction.jpg",
    "assets/images/hero-slide-education.jpg",
    "assets/images/slide-inoa-temp.jpg",
    "assets/images/slide-aeo-1200x1450.jpg",
    "assets/images/slide-aeo-690x1056.jpg",
    "assets/images/slide-sinko-9-easy-color-690x1056.jpg",
    "assets/images/sinko-platinum-portrait-690x1608.webp",
    "assets/images/sinko-platinum-portrait-690x1608.jpg",
    "assets/images/slide-sinko-ultra-vibrant-v2-690x1056.jpg",
    "assets/images/slide-sinko-ultra-vibrant-v2-690x1056.webp",
    "assets/images/sinko-vivid-hair-portrait-690x1608.webp",
    "assets/images/sinko-vivid-hair-portrait-690x1608.jpg",
    "assets/images/logo-sinko-styling.jpg",
    "assets/images/logo-sinko-styling.png",
    "assets/images/academy-hero-temp.jpg",
    "assets/images/academy-hero-mobile-temp.jpg",
    "assets/images/academy-video-cover-temp.jpg",
    "assets/images/academy-intro-temp.jpg",
    "assets/images/academy-process-temp.jpg",
    "assets/images/teacher-process-temp.jpg",
    "assets/images/teaser-levels-temp.jpg",
    "assets/images/teaser-video-temp.jpg",
    "assets/images/teaser-practice-temp.jpg",
    "assets/images/teaser-cities-temp.jpg",
    "assets/images/program-keratin-temp.jpg",
    "assets/images/program-botox-temp.jpg",
    "assets/images/program-splex-temp.jpg",
    "assets/images/program-curly-temp.jpg",
    "assets/images/program-chemical-temp.jpg",
]


def main() -> None:
    ctrl = socket.create_connection((HOST, 21), timeout=30)
    lip = ctrl.getsockname()[0]
    f = ctrl.makefile("rb")
    host_ip = ctrl.getpeername()[0]

    def rd() -> str:
        lines = []
        while True:
            line = f.readline().decode("utf8", "replace").rstrip("\r\n")
            lines.append(line)
            if len(line) >= 4 and line[:3].isdigit() and line[3] == " ":
                return line

    def cmd(s: str, show: bool = True) -> str:
        ctrl.sendall((s + "\r\n").encode())
        r = rd()
        if show:
            print(("PASS ***" if s.startswith("PASS") else s), "->", r)
        return r

    print(rd())
    cmd("USER " + USER)
    r = cmd("PASS " + PW)
    if not r.startswith("230"):
        raise SystemExit("login failed")
    cmd("TYPE I")
    cmd("OPTS UTF8 ON", show=False)

    def pasv() -> socket.socket:
        r = cmd("PASV", show=False)
        m = re.search(r"(\d+),(\d+),(\d+),(\d+),(\d+),(\d+)", r)
        if not m:
            raise RuntimeError(r)
        h = ".".join(m.groups()[:4])
        p = int(m.group(5)) * 256 + int(m.group(6))
        if h.startswith(("10.", "192.168.", "127.")):
            h = host_ip
        d = socket.socket()
        d.settimeout(30)
        d.bind((lip, 0))
        d.connect((h, p))
        return d

    def xfer(command: str, payload: bytes | None = None) -> bytes:
        for attempt in range(1, 201):
            d = pasv()
            ctrl.sendall((command + "\r\n").encode())
            r = rd()
            if r.startswith(("125", "150")):
                print(f"  ok attempt {attempt}: {command}")
                break
            d.close()
            if not r.startswith("425"):
                raise RuntimeError(f"{command} {r}")
            time.sleep(0.05)
        else:
            raise RuntimeError("gave up on " + command)

        if payload is None:
            buf = b""
            while True:
                chunk = d.recv(65536)
                if not chunk:
                    break
                buf += chunk
            d.close()
            rd()
            return buf

        sent = 0
        view = memoryview(payload)
        while sent < len(payload):
            n = d.send(view[sent:])
            if n == 0:
                raise RuntimeError("socket send failed")
            sent += n
        d.close()
        rd()
        return b""

    def ensure_dir(remote_dir: str) -> None:
        parts = [p for p in remote_dir.strip("/").split("/") if p]
        path = ""
        for part in parts:
            path += "/" + part
            r = cmd("MKD " + path, show=False)
            # 257 created, 550 exists — both fine
            if not (r.startswith("257") or r.startswith("550") or r.startswith("250")):
                # some servers reply 521
                if not r.startswith("521"):
                    pass

    for rel in FILES:
        local = LOCAL / rel
        if not local.is_file():
            raise SystemExit(f"missing local file: {local}")
        remote_dir = str(Path(REMOTE_BASE) / Path(rel).parent).replace("\\", "/")
        if remote_dir.endswith("/."):
            remote_dir = remote_dir[:-2]
        ensure_dir(remote_dir)
        cmd("CWD " + remote_dir, show=False)
        data = local.read_bytes()
        xfer("STOR " + Path(rel).name, data)
        print(f"uploaded {rel} ({len(data)} bytes)")

    cmd("QUIT", show=False)
    print("DONE")


if __name__ == "__main__":
    main()
