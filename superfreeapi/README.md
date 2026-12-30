# SuperFreeAPI

Kendi ücretsiz sağlayıcı anahtarlarını **tek bir OpenAI-uyumlu API** altında birleştiren, otomatik geçişli (failover) gateway ve web paneli.

- **BYOK:** Kullanıcılar ücretsiz sağlayıcı anahtarlarını panele ekler; anahtarlar MySQL'de **AES-256-GCM** ile şifreli tutulur.
- **Tek anahtar:** Uygulamalar yalnızca `sfapi_…` birleşik anahtarını kullanır (veritabanında yalnızca SHA-256 hash saklanır).
- **Tek sanal model:** İstemcilere yalnızca `superfreeapi` modeli gösterilir; alt sağlayıcı ve model adları `/v1/models`, yanıt başlıkları, yanıt gövdesi ve hata detaylarında açılmaz.
- **Otomatik geçiş:** `model: "superfreeapi"` ile tüm aktif ücretsiz rotalar öncelik sırasıyla denenir; 429/5xx/boş yanıt/bağlantı hatasında kalıcı cooldown konur ve sıradaki rotaya geçilir (`Retry-After` destekli).
- **Streaming:** `stream: true` ile SSE aktarımı; ilk bayttan önce failover.
- **Manuel katalog:** Yönetici panelinden sınırsız sayıda OpenAI-uyumlu sağlayıcı ve model tanımlanır.
- **İstatistik:** İstek, hata, token ve gecikme kayıtları MySQL'de tutulur.

## Gereksinimler
- PHP 8.1+ (`mysqli` / mysqlnd, `curl`, `openssl`, `mbstring`)
- MySQL 8 / MariaDB 10.4+

## Kurulum
1. MySQL'de bir veritabanı ve kullanıcı oluşturun.
2. `schema.sql` dosyasını phpMyAdmin veya `mysql` ile içe aktarın (ilk sayfa açılışında tablolar otomatik de oluşturulur).
3. `config.example.php` dosyasını `config.php` olarak kopyalayın; `db_*`, uzun rastgele bir `app_secret` ve tek seferlik bir `setup_key` girin.
4. `superfreeapi/` klasörünü web köküne veya bir alt dizine yükleyin. `.htaccess` tüm yolları `index.php` içine yönlendirir, `config.php` ve `private/` erişime kapatılır.
5. **Yönetici ve kullanıcı tarafı ayrıdır:**
   - `/admin/setup` (veya `/setup`) adresini açıp `setup_key` ile **ilk yöneticiyi** oluşturun. Başarılı kurulumda `setup.php` dosyası **kendini otomatik olarak siler** ve sayfa bir daha açılamaz.
   - `/admin/login` → yalnızca yönetici oturumu; `/register` ve `/login` → yalnızca normal kullanıcı oturumu (kullanıcı kaydı asla yönetici yetkisi vermez).
6. Yönetim panelinden sağlayıcı (ör. `https://api.groq.com/openai/v1`) ve modellerini ekleyin.
7. Kullanıcı panelinden kendi ücretsiz sağlayıcı anahtarlarını ekleyip test edin; birleşik `sfapi_…` anahtarınızı kopyalayın.

## API
| Metot | Yol | Açıklama |
|---|---|---|
| GET | `/health` | Sağlık kontrolü (anahtarsız) |
| GET | `/v1/models` | Yalnızca `superfreeapi` tek modeli |
| GET | `/v1/providers/status` | Genel durum ve aktif rota sayısı |
| POST | `/v1/chat/completions` | OpenAI-uyumlu sohbet, JSON veya SSE |

```bash
curl https://sunucunuz/superfreeapi/v1/chat/completions \
  -H "Authorization: Bearer sfapi_ANAHTARIN" \
  -H "Content-Type: application/json" \
  -d '{"model":"superfreeapi","messages":[{"role":"user","content":"Merhaba"}]}'
```

Yanıttaki `model` alanı daima `superfreeapi` döner; gerçek rota yalnızca sunucudaki `usage_stats` / `usage_totals` tablolarında loglanır.

## Güvenlik ve sınırlar
- `config.php` ve `private/` asla herkese açık olmamalı; `app_secret` değiştirilmeden bırakılırsa anahtar kasası çalışmaz.
- Ücretsiz kotalar ve kullanım koşulları ilgili sağlayıcıya aittir; bu yazılım kotayı aşmaz, yalnızca rotalar arasında yönetir.
- Yönetici katalogu tamamen manuel yönetir; dış servislere bağımlılık yoktur.

## GitHub'sız doğrudan deploy
`deploy.py` yalnızca `superfreeapi/` klasörünü FTP(S) ile sunucuya yükler; GitHub ve Actions gerekmez. Ayarlar `~/.config/sfapi-deploy.json` içinde tutulur (repoya girmez):
```bash
python3 superfreeapi/deploy.py --dry-run
python3 superfreeapi/deploy.py --backup
```
Detaylar: `DEPLOY.md`.

Bkz. `DESIGN.md` (tasarım) ve `PLAN.md` (uygulama planı).
