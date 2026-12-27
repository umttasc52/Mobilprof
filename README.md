# MobilProf

MobilProf, uygulama ve oyun geliştirirken ihtiyaç duyulan bilgileri tek link ve JSON API ile sunan; hata raporlama, AdMob yönetimi ve gizlilik/kullanım koşulları sayfalarını tek panel altında toplayan PHP tabanlı bir geliştirici platformudur.

- Genel site: <https://mobilprof.store/>
- API dokümantasyonu: <https://mobilprof.store/docs>
- Yönetim paneli: <https://mobilprof.store/admin/>

## Özellikler

- Uygulama başına kalıcı `slug`, paket adı, sürüm, iletişim adresi, mağaza bağlantısı ve AdMob kimlikleri
- Panelden yönetilen özel anahtar-değer bilgileri (`app_info`) ve bunları yayınlayan bilgi sayfası: `/app/{slug}`
- Doğrudan JSON linki `/app/{slug}.json` ve API `/api/v1/apps/{slug}`
- Uygulamaya özel API anahtarları (oluşturma, yenileme, iptal; veritabanında yalnızca SHA-256 özeti)
- Hata ve olay raporlama (`error`, `warning`, `fatal`, `info`) ve panelden görüntüleme
- Uygulama başına gizlilik politikası ve kullanım koşulu web sayfaları + API uçları
- IP + uygulama + endpoint başına istek sınırlaması
- PHP oturumu, CSRF doğrulaması ve sunucu taraflı giriş denemesi sınırlaması
- JSON sağlık kontrolü: `/health`

## Proje yapısı

```text
.
├── .github/workflows/ftp-deploy.yml   # PHP/şema doğrulama ve FTP dağıtımı
├── admin/
│   ├── assets/                        # Yönetim paneli CSS/JS
│   ├── database/
│   │   ├── scheme.sql                 # Yeni kurulumlar için veri içermeyen tam şema
│   │   └── migrations/                # Mevcut kurulumlar için SQL güncellemeleri
│   ├── apps.php                       # Uygulama listesi/düzenleme
│   ├── error.php                      # Hata kayıtları
│   ├── index.php                      # Giriş ve genel bakış
│   └── menu.php                       # Ortak kenar menüsü
├── applications/                      # Çalışma zamanında oluşan uygulama ikon/verileri
├── assets/site.css                    # Public site ortak teması
├── config/database.example.php        # Veritabanı bağlantı örneği (gerçek config commit edilmez)
├── lib/app-data.php                   # Uygulama bilgi yükleyici ve ortak JSON yapısı
├── api.php                            # JSON API
├── app.php                            # /app/{slug} bilgi sayfası ve /app/{slug}.json çıktısı
├── docs.php                           # Public API dokümantasyonu
├── health.php                         # Sağlık kontrolü
├── index.php                          # Public açılış sayfası
├── policy.php                         # Gizlilik / kullanım koşulu sayfaları
├── robots.txt / sitemap.xml
├── app-ads.txt
└── .htaccess                          # Yönlendirme ve güvenlik başlıkları
```

## Gereksinimler

- PHP 8.2+ (`pdo_mysql`, `mbstring`, `fileinfo`, `session`, `json` eklentileri)
- MySQL 8 / MariaDB 10.4+ (InnoDB, utf8mb4)
- Apache `mod_rewrite` ve `mod_headers` (`.htaccess` yönlendirmeleri için)
- GitHub Actions dağıtımı için FTP/FTPS erişimi

## Kurulum

1. Dosyaları web kök dizinine (`public_html` gibi) yükleyin veya depoyu çekin.
2. Veritabanını oluşturun ve şemayı içe aktarın:

   ```bash
   mysql -u KULLANICI -p VERITABANI_ADI < admin/database/scheme.sql
   ```

3. `config/database.example.php` dosyasını kopyalayıp **web kök dizininin bir üst seviyesindeki** `config/database.php` olarak kaydedin ve bilgilerinizi girin (değerleri doğrudan dosyaya yazabilir veya `MOBILPROF_DB_*` ortam değişkenlerini tanımlayabilirsiniz). Kökteki `api.php`, `policy.php`, `health.php` dosyaları `dirname(__DIR__) . '/config/database.php'`, `admin/` altındaki dosyalar `dirname(__DIR__, 2) . '/config/database.php'` yolunu kullanır; ikisi de aynı üst seviye `config/database.php` dosyasına işaret eder.

   ```bash
   mkdir -p ../config
   cp config/database.example.php ../config/database.php
   ```

4. `applications/` dizininin PHP süreci tarafından yazılabilir olduğundan emin olun. `admin/data/` dizini varsa erişimi kapalı kalmalıdır.
5. `https://mobilprof.store/admin/` adresini açın ve ilk yönetici hesabını oluşturun. Kurulum tamamlandıktan sonra güçlü bir parola kullanın ve hesabı paylaşmayın.
6. Uygulamayı panelden ekleyip API anahtarını oluşturun. Ayrıntılar: `/docs` ve `API_GUIDE.md`.

## Mevcut veritabanı güncellemeleri

Yeni kurulumlar `admin/database/scheme.sql` kullanır; migration çalıştırması gerekmez. Eski bir kurulumu güncellerken `admin/database/migrations/` altındaki dosyaları daha önce uygulanmamışsa uygulayın:

- `20261223_app_api_credentials.sql`
- `20261223_remove_google_play_billing.sql`
- `20261227_drop_legacy_api_error_rate_limits.sql`
- `20261227_drop_wallet_accounts.sql`
- `20261227_app_info.sql`

## Doğrulama

Yerelde PHP sözdizimi kontrolü:

```bash
find . -path ./.git -prune -o -type f -name '*.php' -print0 | xargs -0 -n1 php -l
```

GitHub Actions her push ve pull request'te şunları doğrular:

- Tüm PHP dosyalarının sözdizimi
- `admin/database/scheme.sql` içinde `INSERT`/parola özeti/gerçek AdMob kimliği bulunmaması
- `scheme.sql` dosyasının geçici bir MariaDB veritabanına hatasız içe aktarılması ve beklenen tabloların oluşması

## GitHub Actions ile dağıtım

`.github/workflows/ftp-deploy.yml` yalnızca `main` dalına yapılan push'larda (ve `main` üzerinde manuel tetiklemede) FTP/FTPS ile yayına alır. Gerekli repository secret'ları:

- `FTP_SERVER`
- `FTP_USERNAME`
- `FTP_PASSWORD`

Doğrulama başarısız olursa dağıtım çalışmaz. Geliştirme dosyaları (`.github/`, `config/`, `admin/database/`, `*.md`, `*.sql`, test scriptleri vb.) sunucuya yüklenmez. Dağıtım sonrası `/`, `/docs` ve `/health` adresleri kontrol edilir.

## Güvenlik notları

- `config/database.php`, veritabanı dökümleri ve üretim verileri asla depoya eklenmemelidir. `scheme.sql` yalnızca şema içerir.
- API anahtarı Android APK içine gömülürse çıkarılabilir; bu anahtar uygulama düzeyinde erişim kontrolüdür, kullanıcı kimliğini kanıtlamaz.
- `/app/{slug}.json` herkese açıktır; özel bilgi alanlarına parola, token veya gizli bilgi yazılmamalıdır.
- Hata raporlarında parola, token, ödeme bilgisi veya kişisel veri tutulmamalıdır.
- Yönetici parolası güçlü olmalı; API anahtarları sızdıysa panelden yenilenmelidir.
