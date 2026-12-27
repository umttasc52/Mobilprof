# MobilProf

MobilProf, uygulama ve oyun geliştirirken ihtiyaç duyulan bilgileri tek link ve JSON API ile sunan; hata raporlama, AdMob yönetimi ve gizlilik/kullanım koşulları sayfalarını tek panel altında toplayan PHP tabanlı bir geliştirici platformudur.

- Genel site: <https://mobilprof.store/>
- API dokümantasyonu: <https://mobilprof.store/docs>
- Yönetim paneli: <https://mobilprof.store/admin/>

## Özellikler

- Uygulama başına kalıcı `slug`, paket adı, sürüm, iletişim adresi, mağaza bağlantısı ve AdMob kimlikleri
- Panelden yönetilen özel anahtar-değer bilgileri (`app_info`) ve bunları yayınlayan bilgi sayfası: `/app/{slug}`
- Tek link `/app/{slug}.json`: uygulama bilgileri, AdMob kimlikleri, özel bilgiler ve politika metinleri tek yanıtta
- API yüzeyi yalnızca hata raporlama için: `POST /api/v1/apps/{slug}/errors`
- Uygulamaya özel API anahtarları (oluşturma, yenileme, iptal; veritabanında yalnızca SHA-256 özeti)
- Hata ve olay raporlama (`error`, `warning`, `fatal`, `info`) ve panelden görüntüleme
- Uygulama başına gizlilik politikası ve kullanım koşulu web sayfaları + API uçları
- IP + uygulama + endpoint başına istek sınırlaması
- PHP oturumu, CSRF doğrulaması ve sunucu taraflı giriş denemesi sınırlaması
- JSON sağlık kontrolü: `/health`

## Proje yapısı

Root altındaki `index.php`, `docs.php`, `app.php`, `policy.php`, `api.php` ve `health.php` yalnızca ince giriş noktalarıdır; uygulama mantığı `src/` altında, veritabanı şeması `database/` altında tutulur. Migration dosyaları kaldırıldı; güncel şema `database/schema.sql` içindedir.

```text
.
├── .github/workflows/ftp-deploy.yml   # PHP/şema doğrulama ve FTP dağıtımı
├── admin/
│   ├── assets/                        # Yönetim paneli CSS/JS
│   ├── partials/
│   │   ├── sidebar.php                # Ortak kenar menüsü
│   │   └── topbar.php                 # Ortak üst çubuk ve profil menüsü
│   ├── bootstrap.php                  # Oturum, CSRF ve panel yardımcıları
│   ├── apps.php                       # Uygulama listesi/düzenleme
│   ├── error.php                      # Hata kayıtları
│   └── index.php                      # Giriş ve genel bakış
├── applications/.htaccess             # Çalışma zamanı ikon klasörü (git dışı)
├── assets/
│   ├── css/site.css                   # Public site ortak teması
│   └── js/site.js                     # Mobil menü, sekmeler, kopyalama, kod blokları
├── config/database.example.php        # Veritabanı bağlantı örneği (gerçek config commit edilmez)
├── database/schema.sql                # Veri içermeyen güncel tam şema
├── src/
│   ├── bootstrap.php                  # Public site yardımcıları ve config yükleyici
│   ├── app-data.php                   # Uygulama bilgi yükleyici ve ortak JSON yapısı
│   ├── controllers/
│   │   ├── api.php                    # JSON API (/api/v1/...)
│   │   ├── app.php                    # /app/{slug} bilgi sayfası + .json çıktısı
│   │   ├── health.php                 # /health
│   │   └── policy.php                 # /privacy/{slug} ve /terms/{slug}
│   └── views/
│       ├── layout/{header,footer}.php # Public site ortak başlık/alt bilgi
│       ├── home.php                   # Açılış sayfası
│       ├── docs.php                   # API dokümantasyonu
│       ├── app.php                    # Uygulama bilgi sayfası
│       ├── policy.php                 # Gizlilik / kullanım koşulu sayfası
│       └── error.php                  # 404 / 503 hata sayfası
├── index.php / docs.php / app.php / policy.php / api.php / health.php
├── robots.txt / sitemap.xml
├── app-ads.txt
└── .htaccess                          # Yönlendirme, erişim engelleri ve güvenlik başlıkları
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
   mysql -u KULLANICI -p VERITABANI_ADI < database/schema.sql
   ```

3. `config/database.example.php` dosyasını kopyalayıp **web kök dizininin bir üst seviyesindeki** `config/database.php` olarak kaydedin ve bilgilerinizi girin (değerleri doğrudan dosyaya yazabilir veya `MOBILPROF_DB_*` ortam değişkenlerini tanımlayabilirsiniz). `src/bootstrap.php` içindeki `mobilprof_config_path()` ve `admin/bootstrap.php` aynı üst seviye `config/database.php` dosyasını kullanır.

   ```bash
   mkdir -p ../config
   cp config/database.example.php ../config/database.php
   ```

4. `applications/` dizininin PHP süreci tarafından yazılabilir olduğundan emin olun (yalnızca ikon yüklemeleri için kullanılır). `src/` ve `database/` dizinlerine web'den erişim kapalı kalmalıdır.
5. `https://mobilprof.store/admin/` adresini açın ve ilk yönetici hesabını oluşturun. Kurulum tamamlandıktan sonra güçlü bir parola kullanın ve hesabı paylaşmayın.
6. Uygulamayı panelden ekleyin. Ayrıntılar: `/docs`.

## Doğrulama

Yerelde PHP sözdizimi kontrolü:

```bash
find . -path ./.git -prune -o -type f -name '*.php' -print0 | xargs -0 -n1 php -l
```

GitHub Actions her push ve pull request'te şunları doğrular:

- Tüm PHP dosyalarının sözdizimi
- `database/schema.sql` içinde `INSERT`/parola özeti/gerçek AdMob kimliği bulunmaması
- `database/schema.sql` dosyasının geçici bir MariaDB veritabanına hatasız içe aktarılması ve beklenen tabloların oluşması

## GitHub Actions ile dağıtım

`.github/workflows/ftp-deploy.yml` yalnızca `main` dalına yapılan push'larda (ve `main` üzerinde manuel tetiklemede) FTP/FTPS ile yayına alır. Gerekli repository secret'ları:

- `FTP_SERVER`
- `FTP_USERNAME`
- `FTP_PASSWORD`

Doğrulama başarısız olursa dağıtım çalışmaz. Geliştirme dosyaları (`.github/`, `config/`, `database/`, `*.md`, `*.sql`, test scriptleri vb.) sunucuya yüklenmez. Dağıtım sonrası `/`, `/docs` ve `/health` adresleri kontrol edilir.

## Güvenlik notları

- `config/database.php`, veritabanı dökümleri ve üretim verileri asla depoya eklenmemelidir. `database/schema.sql` yalnızca şema içerir.
- API anahtarı Android APK içine gömülürse çıkarılabilir; bu anahtar uygulama düzeyinde erişim kontrolüdür, kullanıcı kimliğini kanıtlamaz.
- `/app/{slug}.json` herkese açıktır; özel bilgi alanlarına parola, token veya gizli bilgi yazılmamalıdır.
- Hata raporlarında parola, token, ödeme bilgisi veya kişisel veri tutulmamalıdır.
- Yönetici parolası güçlü olmalı; API anahtarları sızdıysa panelden yenilenmelidir.
