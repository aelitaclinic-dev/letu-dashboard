#!/usr/bin/env python3
"""Resilient Beget FTP helper for natnizat_sinko (retries on 425 Bad IP)."""
from __future__ import annotations

import argparse
import os
import sys
import time
from ftplib import FTP, error_perm, error_temp
from pathlib import Path


HOST = os.environ.get("BEGET_FTP_HOST", "natnizat.beget.tech")
USER = os.environ.get("BEGET_FTP_USER", "natnizat_sinko")
PASS = os.environ["BEGET_FTP_PASSWORD"]


def connect(timeout: int = 30) -> FTP:
    ftp = FTP()
    ftp.connect(HOST, 21, timeout=timeout)
    ftp.login(USER, PASS)
    ftp.set_pasv(True)
    ftp.encoding = "utf-8"
    return ftp


def with_retry(op_name: str, fn, retries: int = 12, base_sleep: float = 1.2):
    last = None
    for i in range(retries):
        ftp = None
        try:
            ftp = connect()
            return fn(ftp)
        except Exception as e:  # noqa: BLE001 - need broad retry for flaky Beget
            last = e
            msg = str(e)
            transient = (
                "425" in msg
                or "Bad IP" in msg
                or "timed out" in msg.lower()
                or "Temporary" in msg
                or isinstance(e, (TimeoutError, ConnectionError, EOFError, error_temp))
            )
            if not transient and i > 2:
                raise
            time.sleep(base_sleep * (i + 1))
        finally:
            if ftp is not None:
                try:
                    ftp.quit()
                except Exception:
                    try:
                        ftp.close()
                    except Exception:
                        pass
    raise RuntimeError(f"{op_name} failed after retries: {last}")


def cmd_list(_: argparse.Namespace) -> None:
    def op(ftp: FTP):
        rows = []
        ftp.retrlines("LIST", rows.append)
        print("PWD", ftp.pwd())
        for row in rows:
            print(row)
        return rows

    with_retry("list", op)


def cmd_mkdir(args: argparse.Namespace) -> None:
    path = args.path.rstrip("/")

    def op(ftp: FTP):
        parts = [p for p in path.split("/") if p]
        cur = ""
        for part in parts:
            cur += "/" + part
            try:
                ftp.mkd(cur)
                print("mkdir", cur)
            except error_perm as e:
                if "550" in str(e) or "exists" in str(e).lower():
                    pass
                else:
                    # directory may already exist
                    try:
                        ftp.cwd(cur)
                    except Exception:
                        raise e
        return True

    with_retry(f"mkdir {path}", op)


def cmd_get(args: argparse.Namespace) -> None:
    remote = args.remote
    local = Path(args.local)
    local.parent.mkdir(parents=True, exist_ok=True)

    def op(ftp: FTP):
        with local.open("wb") as f:
            ftp.retrbinary(f"RETR {remote}", f.write)
        print("got", remote, "->", local, local.stat().st_size)
        return True

    with_retry(f"get {remote}", op)


def cmd_put(args: argparse.Namespace) -> None:
    local = Path(args.local)
    remote = args.remote

    def op(ftp: FTP):
        # ensure parent dir
        parent = str(Path(remote).parent).replace("\\", "/")
        if parent not in ("", ".", "/"):
            parts = [p for p in parent.split("/") if p]
            cur = ""
            for part in parts:
                cur += "/" + part
                try:
                    ftp.mkd(cur)
                except error_perm:
                    pass
        with local.open("rb") as f:
            ftp.storbinary(f"STOR {remote}", f)
        print("put", local, "->", remote, local.stat().st_size)
        return True

    with_retry(f"put {remote}", op)


def cmd_mirror_down(args: argparse.Namespace) -> None:
    remote_dir = args.remote.rstrip("/") or "/"
    local_dir = Path(args.local)
    local_dir.mkdir(parents=True, exist_ok=True)

    def list_names(ftp: FTP, path: str):
        names = []
        ftp.cwd(path)
        ftp.retrlines("NLST", names.append)
        return names

    names = with_retry("nlst", lambda ftp: list_names(ftp, remote_dir if remote_dir != "/" else "/"))
    print("remote names:", names)
    for name in names:
        base = name.rstrip("/").split("/")[-1]
        if base in (".", ".."):
            continue
        remote_path = f"{remote_dir.rstrip('/')}/{base}" if remote_dir != "/" else f"/{base}"
        # detect directory via cwd
        is_dir = False

        def probe(ftp: FTP):
            nonlocal is_dir
            try:
                ftp.cwd(remote_path)
                is_dir = True
            except error_perm:
                is_dir = False
            return True

        with_retry(f"probe {remote_path}", probe)
        if is_dir:
            # recurse shallow one level for stub (cgi-bin)
            sublocal = local_dir / base
            sublocal.mkdir(exist_ok=True)

            def nlst_sub(ftp: FTP):
                ftp.cwd(remote_path)
                out = []
                ftp.retrlines("NLST", out.append)
                return out

            children = with_retry(f"nlst {remote_path}", nlst_sub)
            for child in children:
                cbase = child.rstrip("/").split("/")[-1]
                if cbase in (".", ".."):
                    continue
                cmd_get(
                    argparse.Namespace(
                        remote=f"{remote_path}/{cbase}",
                        local=str(sublocal / cbase),
                    )
                )
        else:
            cmd_get(argparse.Namespace(remote=remote_path, local=str(local_dir / base)))


def cmd_mirror_up(args: argparse.Namespace) -> None:
    local_dir = Path(args.local)
    remote_dir = args.remote.rstrip("/") or ""
    files = [p for p in local_dir.rglob("*") if p.is_file()]
    print(f"uploading {len(files)} files to {remote_dir or '/'}")
    for i, path in enumerate(files, 1):
        rel = path.relative_to(local_dir).as_posix()
        remote = f"{remote_dir}/{rel}" if remote_dir else f"/{rel}"
        print(f"[{i}/{len(files)}] {rel}")
        cmd_put(argparse.Namespace(local=str(path), remote=remote))


def cmd_rm(args: argparse.Namespace) -> None:
    def op(ftp: FTP):
        ftp.delete(args.path)
        print("rm", args.path)
        return True

    with_retry(f"rm {args.path}", op)


def main() -> int:
    if not PASS:
        print("BEGET_FTP_PASSWORD missing", file=sys.stderr)
        return 2
    parser = argparse.ArgumentParser()
    sub = parser.add_subparsers(dest="cmd", required=True)

    p = sub.add_parser("list")
    p.set_defaults(func=cmd_list)

    p = sub.add_parser("mkdir")
    p.add_argument("path")
    p.set_defaults(func=cmd_mkdir)

    p = sub.add_parser("get")
    p.add_argument("remote")
    p.add_argument("local")
    p.set_defaults(func=cmd_get)

    p = sub.add_parser("put")
    p.add_argument("local")
    p.add_argument("remote")
    p.set_defaults(func=cmd_put)

    p = sub.add_parser("mirror-down")
    p.add_argument("remote")
    p.add_argument("local")
    p.set_defaults(func=cmd_mirror_down)

    p = sub.add_parser("mirror-up")
    p.add_argument("local")
    p.add_argument("remote")
    p.set_defaults(func=cmd_mirror_up)

    p = sub.add_parser("rm")
    p.add_argument("path")
    p.set_defaults(func=cmd_rm)

    args = parser.parse_args()
    args.func(args)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
