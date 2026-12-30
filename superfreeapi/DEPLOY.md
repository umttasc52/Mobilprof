# SuperFreeAPI — GitHub'sız FTP(S) Deploy Tasarımı

## Amaç
GitHub / Actions kullanmadan, AntiGem içindeki tek komutla yalnızca `superfreeapi/` klasörünü sunucuya FTP(S) ile yüklemek.

## Bileşenler
- `superfreeapi/deploy.py` — Python 3 stdlib (`ftplib.FTP_TLS`, `argparse`, `json`, `pathlib`); ek paket gerekmez.
- `$HOME/.config/sfapi-deploy.json` (chmod 0600) — sunucu bilgileri. **Asla repoya eklenmez.**
  ```json
  {
    "host": "ftp.example.com",
    "port": 21,
    "user": "ftp_user",
    "password": "...",
    "remote_dir": "./superfreeapi",
    "ftps": true,
    "passive": true
  }
  ```

## Davranış
1. Kapsam: yalnızca `superfreeapi/` içindeki dosyalar; kök Mobilprof dosyalarına dokunmaz.
2. Dışlamalar: `.git*`, `config.php`, `.gitignore`, `DEPLOY.md`, `DESIGN.md`, `PLAN.md`, `deploy.py`, `__pycache__/`, `.env*`.
   Zorunlu güvenlik dosyaları (`.htaccess`, `private/.htaccess`, `config.example.php`, `schema.sql`, `setup.php`) dahil edilir. `setup.php` ilk yönetici oluşturulunca kendini siler; sonraki deploy'larda yeniden yüklenirse bile `admin_count() > 0` kontrolü nedeniyle çalışmaz ve anında kendini siler.
3. Ön kontroller: tüm `.php` dosyalarına `php -l`; `config.php` yükleme listesinde ise hata; ayar dosyası yoksa kurulum komutunu göster.
4. Bağlantı: `ftps=true` ise `FTP_TLS` + `prot_p()` (veri kanalı TLS); değilse düz `FTP`. Pasif mod, `utf8`.
5. Uzak dizin: `remote_dir` yoksa recursive `ftp_mkdir` ile oluşturulur; alt dizinler tek tek yaratılır.
6. `--dry-run`: yüklenecek dosyaları ve toplam boyutu listeler, bağlantı kurmaz.
7. `--backup`: üzerine yazılacak uzak dosyaları `$HOME/.config/sfapi-deploy-backups/<zaman>/` altına indirir.
8. Yükleme: `STOR` ile dosya yükleme, başarısız dosyada 1 kez yeniden deneme.
9. Doğrulama: her yüklenen dosya için `ftp.size()` ile uzak boyut yerel boyutla karşılaştırılır; uyuşmazlıkta non-zero çıkış.
10. Rapor: yüklenen / atlanan dosya sayısı, toplam bayt, süre.

## Kullanım
```bash
python3 superfreeapi/deploy.py --dry-run
python3 superfreeapi/deploy.py --backup
python3 superfreeapi/deploy.py --only private/gateway.php
```
AntiGem sohbetinden "deploy et" denildiğinde aynı komut çalıştırılır; GitHub'a hiç dokunulmaz.
