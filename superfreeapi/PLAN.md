# SuperFreeAPI v2 Implementation Plan

> Kapsam: yalnızca `superfreeapi/`. Stack: PHP 8.1+, MySQL/MariaDB, mysqli, cURL, openssl.
> Doğrulama: `php -l` + yerel MariaDB + sahte OpenAI-uyumlu upstream (PHP built-in server) ile uçtan uca senaryolar.

## Dosya yapısı
| Dosya | Sorumluluk |
|---|---|
| `index.php` | Tek giriş noktası; `/v1/*`, `/health`, web ve admin rotaları |
| `.htaccess` | Rewrite → `index.php`; `private/` ve `config.php` erişim engeli |
| `.gitignore` | `config.php` yoksay |
| `config.example.php` | DB bilgileri, `app_secret`, `app_name`, cooldown ayarları |
| `schema.sql` | MySQL tabloları |
| `private/db.php` | mysqli bağlantı + `SfDb`/`SfStatement` yardımcıları |
| `private/http.php` | `json()`, `bearerToken()`, `basePath()`, `h()`, `redirect()` |
| `private/auth.php` | Kayıt/giriş, CSRF, oturum, tek `sfapi_…` anahtarı |
| `private/catalog.php` | Sağlayıcı/model CRUD, kullanıcı için rota üretimi |
| `private/vault.php` | BYOK anahtarlarını AES-256-GCM şifreleme/çözme, sağlık kontrolü |
| `private/gateway.php` | Cooldown/kota, cURL JSON+SSE, otomatik geçiş, kullanım kaydı |
| `views/*.php` | `layout`, `home`, `auth`, `dashboard`, `admin`, `docs` |
| `assets/site.css`, `assets/site.js` | Farklı görsel kimlik, arama/filtre, kopyalama, playground |
| `README.md` | Kurulum ve API kullanımı |

## Görevler

### 1. Temizlik + şema + mysqli çekirdeği
- Eski `php/`, `src/`, `db/`, `package.json`, `tsconfig.json`, `.env.example`, `.gitkeep` sil.
- `schema.sql`, `config.example.php`, `.htaccess`, `.gitignore`, `private/db.php`, `private/http.php` yaz.
- **Test:** `php -l`; yerel MariaDB'ye `schema.sql` yükle; `db()` ile CRUD/fetchColumn/rowCount/lastInsertId doğrula.

### 2. Kimlik doğrulama + tek birleşik API anahtarı
- `private/auth.php`: ayrı kullanıcı/yönetici oturumu ve girişi, `password_hash`, CSRF, `sfapi_…` anahtar üretimi (SHA-256 hash, prefix) ve yenileme; `setup.php` ile tek seferlik ilk yönetici kurulumu (self-delete).
- `views/layout.php`, `views/auth.php`, `index.php` auth rotaları.
- **Test:** kayıt → giriş → anahtar oluşturma/yenileme → CSRF reddi → oturum kapanışı (curl + cookie jar).

### 3. Admin kataloğu + BYOK şifreli kasa
- `private/catalog.php`: `providers` ve `models` ekleme/düzenleme/silme (OpenAI-uyumlu her `base_url`).
- `private/vault.php`: kullanıcı başına sağlayıcı anahtarı ekleme, AES-256-GCM şifreleme, çözme, silme, test isteği.
- `views/admin.php`, dashboard'un kasa ve katalog bölümleri.
- **Test:** admin sağlayıcı+model ekler; kullanıcı anahtar ekler; DB'de plaintext olmadığı, çözünce doğru anahtar geldiği doğrulanır.

### 4. Gateway: otomatik geçiş + kalıcı cooldown + SSE streaming
- `private/gateway.php`:
  - `auto` / açık model / `provider/model` rota sıralaması (öncelik + uygun anahtar + cooldown).
  - 429/5xx/cURL hatasında MySQL `cooldowns` yaz, sonraki rotaya geç; `Retry-After` desteği.
  - `stream: false` → JSON passthrough; `stream: true` → SSE passthrough (ilk bayttan önce failover, sonrasında SSE hata olayı).
  - `X-SuperFreeAPI-Route`, `usage_stats` / `usage_totals` kaydı.
- `GET /health`, `GET /v1/models`, `GET /v1/providers/status`, `POST /v1/chat/completions`.
- **Test:** sahte upstream A (429) + B (200 JSON), A (500) + B (SSE), `auto` sırası, cooldown kalıcılığı, yetkisiz istek 401, bilinmeyen model 404.

### 5. Farklı görünüm + kullanıcı paneli + dokümantasyon
- `assets/site.css`, `assets/site.js`, `views/home.php`, `views/dashboard.php`, `views/docs.php`.
- Görsel kimlik: lacivert `#0b1f2a` + turkuaz `#22d3ee` + zümrüt `#a3e635`, ızgara doku, kartlar, Türkçe.
- Panel: birleşik anahtar, kasa, model arama/filtre, playground, kullanım tablosu.
- `README.md` güncelle.
- **Test:** tüm sayfalar HTTP 200, CSRF korumalı formlar, mobil/masaüstü görünüm kontrolü (tarayıcı ekran görüntüsü).

### 6. Uçtan uca doğrulama ve teslim
- Tüm PHP dosyaları `php -l`.
- Tam akış: kurulum → admin katalog → kullanıcı kayıt + BYOK → `/v1/models` → JSON ve SSE chat → failover → cooldown → istatistik.
- Geçici test DB/config/süreçleri temizle; `git status` ile yalnızca `superfreeapi/` değişikliğini doğrula.
