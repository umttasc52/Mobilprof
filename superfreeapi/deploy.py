#!/usr/bin/env python3
"""SuperFreeAPI — GitHub'sız doğrudan FTP(S) deploy aracı.

Ayarlar: ~/.config/sfapi-deploy.json (0600, repoya eklenmez).
Kapsam: yalnızca bu dosyanın bulunduğu superfreeapi/ klasörü.
"""

from __future__ import annotations

import argparse
import ftplib
import json
import os
import stat
import subprocess
import sys
import time
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent
DEFAULT_CONFIG = Path.home() / ".config" / "sfapi-deploy.json"
BACKUP_ROOT = Path.home() / ".config" / "sfapi-deploy-backups"

EXCLUDE_FILES = {
    "config.php",
    ".gitignore",
    "DEPLOY.md",
    "DESIGN.md",
    "PLAN.md",
    "deploy.py",
    ".env",
    ".env.example",
}
EXCLUDE_DIRS = {"__pycache__", ".git", ".github", "node_modules"}
EXCLUDE_PREFIXES = (".env.",)


def load_config(path: Path) -> dict:
    if not path.is_file():
        raise SystemExit(
            f"Ayar dosyası yok: {path}\n"
            "Örnek:\n"
            '  mkdir -p ~/.config && printf \'{"host":"ftp.example.com","port":21,'
            '"user":"USER","password":"PASS","remote_dir":"./superfreeapi",'
            '"ftps":true,"passive":true}\' > ~/.config/sfapi-deploy.json\n'
            "  chmod 600 ~/.config/sfapi-deploy.json"
        )
    mode = path.stat().st_mode
    if mode & (stat.S_IRGRP | stat.S_IROTH):
        print(f"Uyarı: {path} izinleri çok açık (chmod 600 önerilir).", file=sys.stderr)
    data = json.loads(path.read_text(encoding="utf-8"))
    for key in ("host", "user", "password", "remote_dir"):
        if not isinstance(data.get(key), str) or not data[key].strip():
            raise SystemExit(f"Ayar dosyasında '{key}' eksik veya boş: {path}")
    data.setdefault("port", 21)
    data.setdefault("ftps", True)
    data.setdefault("passive", True)
    return data


def collect_files(only: str | None = None) -> list[Path]:
    files: list[Path] = []
    for dirpath, dirnames, filenames in os.walk(ROOT):
        dirnames[:] = sorted(d for d in dirnames if d not in EXCLUDE_DIRS)
        for name in sorted(filenames):
            if name in EXCLUDE_FILES or name.startswith(EXCLUDE_PREFIXES):
                continue
            full = Path(dirpath) / name
            rel = full.relative_to(ROOT).as_posix()
            if only and not (rel == only or rel.startswith(only.rstrip("/") + "/")):
                continue
            files.append(full)
    return files


def php_lint(files: list[Path]) -> None:
    phps = [f for f in files if f.suffix.lower() == ".php"]
    if not phps:
        return
    for f in phps:
        res = subprocess.run(["php", "-l", str(f)], capture_output=True, text=True)
        if res.returncode != 0:
            raise SystemExit(f"PHP sözdizimi hatası: {f}\n{res.stdout}{res.stderr}".strip())
    print(f"php -l: {len(phps)} dosya temiz ✓")


def connect(cfg: dict) -> ftplib.FTP:
    host, port, user, password = cfg["host"], int(cfg["port"]), cfg["user"], cfg["password"]
    ftp: ftplib.FTP = ftplib.FTP_TLS(timeout=30) if cfg["ftps"] else ftplib.FTP(timeout=30)
    try:
        ftp.connect(host, port)
        ftp.login(user, password)
        if cfg["ftps"]:
            ftp.prot_p()
        ftp.set_pasv(bool(cfg["passive"]))
        try:
            ftp.voidcmd("UTF8")
        except ftplib.all_errors:
            pass
        print(f"FTP{'S' if cfg['ftps'] else ''} bağlantısı: {host}:{port} ✓")
        return ftp
    except Exception:
        try:
            ftp.quit()
        except Exception:
            pass
        raise


def cwd_parts(ftp: ftplib.FTP, parts: list[str]) -> None:
    for part in parts:
        if not part or part == ".":
            continue
        try:
            ftp.cwd(part)
        except ftplib.error_perm:
            ftp.mkd(part)
            ftp.cwd(part)


def ensure_remote_dir(ftp: ftplib.FTP, remote_dir: str) -> None:
    cleaned = remote_dir.replace("\\", "/").strip()
    if cleaned.startswith("/"):
        ftp.cwd("/")
        parts = [p for p in cleaned.split("/") if p and p != "."]
    else:
        parts = [p for p in cleaned.split("/") if p and p != "."]
    cwd_parts(ftp, parts)


def verify_size(ftp: ftplib.FTP, name: str, local_size: int) -> tuple[bool, str]:
    try:
        size = ftp.size(name)
    except ftplib.all_errors as exc:
        return True, f"boyut doğrulanamadı ({exc})"
    if size is None or size < 0:
        return True, "sunucu SIZE desteklemiyor"
    if size != local_size:
        return False, f"boyut uyuşmuyor (yerel {local_size}, uzak {size})"
    return True, ""


def main() -> int:
    ap = argparse.ArgumentParser(description="SuperFreeAPI doğrudan FTP(S) deploy")
    ap.add_argument("--config", type=Path, default=DEFAULT_CONFIG, help="ayar dosyası")
    ap.add_argument("--dry-run", action="store_true", help="yüklenecek dosyaları listele, bağlanma")
    ap.add_argument("--backup", action="store_true", help="üzerine yazılacak uzak dosyaları yedekle")
    ap.add_argument("--only", help="yalnızca bu dosya/alt klasör (ör. private/gateway.php)")
    ap.add_argument("--no-lint", action="store_true", help="php -l kontrolünü atla")
    args = ap.parse_args()

    files = collect_files(args.only)
    if not files:
        raise SystemExit("Yüklenecek dosya bulunamadı.")
    if not args.no_lint:
        php_lint(files)

    total = sum(f.stat().st_size for f in files)
    print(f"Kapsam: {len(files)} dosya, {total:,} bayt ({ROOT})")
    if args.dry_run:
        for f in files:
            print(f"  {f.relative_to(ROOT).as_posix()} ({f.stat().st_size} B)")
        print("Dry-run: FTP bağlantısı kurulmadı.")
        return 0

    cfg = load_config(args.config)
    stamp = datetime.now(timezone.utc).strftime("%Y%m%d-%H%M%S")
    backup_dir = BACKUP_ROOT / stamp

    ftp = connect(cfg)
    started = time.monotonic()
    uploaded = 0
    skipped = 0
    failures: list[str] = []

    try:
        ensure_remote_dir(ftp, cfg["remote_dir"])
        base_cwd = ftp.pwd()
        for f in files:
            rel = f.relative_to(ROOT).as_posix()
            local_size = f.stat().st_size
            parts = rel.split("/")[:-1]
            try:
                ftp.cwd(base_cwd)
                cwd_parts(ftp, parts)
                name = f.name
                if args.backup:
                    dest = backup_dir / rel
                    dest.parent.mkdir(parents=True, exist_ok=True)
                    try:
                        with dest.open("wb") as fh:
                            ftp.retrbinary(f"RETR {name}", fh.write)
                    except ftplib.all_errors:
                        dest.unlink(missing_ok=True)
                for attempt in range(2):
                    try:
                        with f.open("rb") as fh:
                            ftp.storbinary(f"STOR {name}", fh)
                        break
                    except ftplib.all_errors as exc:
                        if attempt == 1:
                            raise RuntimeError(str(exc)) from exc
                good, note = verify_size(ftp, name, local_size)
                if not good:
                    raise RuntimeError(note)
                uploaded += 1
                print(f"  ↑ {rel} ({local_size} B){' · ' + note if note else ''}")
            except Exception as exc:
                skipped += 1
                failures.append(f"{rel}: {exc}")
                print(f"  ✗ {rel}: {exc}", file=sys.stderr)
    finally:
        try:
            ftp.quit()
        except Exception:
            ftp.close()

    elapsed = time.monotonic() - started
    print(f"\nTamamlandı: {uploaded} yüklendi, {skipped} hata, {elapsed:.1f}s")
    if args.backup and backup_dir.exists():
        print(f"Yedek: {backup_dir}")
    if failures:
        for line in failures:
            print("  HATA:", line, file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
