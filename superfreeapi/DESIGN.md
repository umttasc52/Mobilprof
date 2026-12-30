# SuperFreeAPI — Tasarım (v2)

## Hedef
FreeLLMAPI'nin çalışma modelini `superfreeapi` adıyla, **farklı görünümle**, PHP 8.1+ / MySQL / **mysqli** üzerinde kurmak:
- Kullanıcılar kendi ücretsiz sağlayıcı anahtarlarını (BYOK) panele ekler.
- Tek bir `sfapi_…` SuperFreeAPI anahtarıyla tüm ücretsiz modellere erişir.
- `auto` ve model bazlı **otomatik geçiş** (429/5xx/zaman aşımında sıradaki sağlayıcıya), kalıcı cooldown ve kota takibi.
- **Streaming (SSE)** ilk sürümde var.
- Sağlayıcı ve model kataloğu **admin panelinden manuel** yönetilir; sınır yok, OpenAI-uyumlu her uç eklenebilir (maksimum kapsam).
- Tüm dosyalar yalnızca `superfreeapi/` içinde; Mobilprof sitesine dokunulmaz.

## Klasör yapısı
```
superfreeapi/
  index.php             # tek giriş noktası (API + web + admin yönlendirme)
  .htaccess             # rewrite → index.php, private/ ve config.php engeli
  config.example.php    # DB bilgileri + app_secret (AES-256-GCM için)
  schema.sql            # MySQL şeması
  private/              # .htaccess: Require all denied
    db.php              # mysqli bağlantı + hazır bilgi yardımcıları
    http.php            # JSON yanıt, Bearer, alt dizin desteği
    auth.php            # kayıt/giriş, CSRF, oturum, tek kullanıcı anahtarı
    catalog.php         # provider/model CRUD ve sorguları
    vault.php           # BYOK anahtar şifreleme (openssl AES-256-GCM)
    gateway.php         # rota seçimi, cooldown/kota, cURL, SSE failover
  views/                # layout, home, auth, dashboard, playground, admin, docs
  assets/               # site.css, site.js
  README.md
```
Mevcut `php/` ve Node sürümü (`src/`, `package.json`, `db/`) silinmez; yeni uygulama kök `index.php` üzerinden çalışır, eskileri legacy olarak kalır.

## Veritabanı (mysqli)
- `users`: `id`, `username` (unique), `password_hash`, `api_key_hash` (SHA-256), `api_key_prefix`, `is_admin`, `created_at`.
- `providers`: `id`, `slug`, `name`, `base_url`, `auth_header` (default `Authorization`), `auth_prefix` (default `Bearer`), `extra_headers` (JSON), `priority`, `enabled`, `created_at`. Admin ekler/düzenler.
- `models`: `id`, `provider_id`, `model_id`, `display_name`, `context_window`, `supports_stream`, `supports_tools`, `supports_vision`, `quota_hint`, `enabled`, `UNIQUE(provider_id, model_id)`.
- `user_provider_keys`: `id`, `user_id`, `provider_id`, `label`, `key_ciphertext`, `key_iv`, `key_tag`, `enabled`, `health_status`, `last_used_at`, `created_at`.
- `cooldowns`: `user_id`, `provider_id`, `user_provider_key_id`, `until`, `reason` — kalıcı, restart'ta sıfırlanmaz.
- `usage_stats`: `id`, `user_id`, `provider_id`, `model_id`, `status`, `is_stream`, `prompt_tokens`, `completion_tokens`, `latency_ms`, `error`, `created_at` + özet için `usage_totals` tablosu.

## API davranışı
- `GET /health` — açık, DB durumu.
- `GET /v1/models` — kullanıcının aktif anahtarına sahip olduğu modeller + `auto`.
- `GET /v1/providers/status` — kullanıcıya ait sağlayıcıların durum/cooldown/kota bilgisi.
- `POST /v1/chat/completions` — OpenAI-uyumlu JSON veya SSE (`stream: true`):
  - `model: "auto"` → tüm uygun rotalar öncelik sırasıyla; açık model adı → o modeli sunan sağlayıcılar; `provider/model` → doğrudan eşleşme.
  - Her denemede kullanıcının ilgili sağlayıcı anahtarı çözülür, `Retry-After` destekli cooldown kontrolü yapılır.
  - 429 / 5xx / cURL hatasında başarısız rota işaretlenir, sonraki rotaya geçilir; yanıt başlığı `X-SuperFreeAPI-Route: <provider>/<model>`.
  - Streaming'de ilk bayt gönderilmeden önce failover yapılır; ilk bayttan sonra akış kesilmez, SSE hata olayı eklenir.
  - Başarısız/başarılı istek, token ve gecikme MySQL'e kaydedilir.
- Kullanıcı anahtarı: `Authorization: Bearer sfapi_…` (yalnızca hash saklanır; panelden görüntülenip yenilenebilir).

## Görünüm (FreeLLMAPI'den farklı)
Koyu lacivert/zümrüt + turkuaz vurgu (`#0b1f2a`, `#22d3ee`, `#a3e635`), ızgara dokulu arka plan, kart tabanlı düzen, Türkçe ilk dil.
- `/` tanıtım + canlı sayaçlar + nasıl çalışır + başlangıç adımları
- `/register`, `/login` yalnızca kullanıcı; `/admin/setup` (tek seferlik, self-delete), `/admin/login`, `/admin` yönetici tarafı
- `/dashboard`: tek API anahtarı, sağlayıcı anahtar kasası (ekleme/test/silme), model kataloğu arama/filtre, kullanım istatistikleri, playground
- `/admin`: sağlayıcı ve model ekleme/düzenleme (manuel katalog), kullanıcı listesi

## Uygulama sırası
1. Şema + `private/db.php` + kurulum/bootstrap admin
2. Kullanıcı kimliği + tek API anahtarı + CSRF/oturum
3. Admin katalog CRUD + BYOK şifreli anahtar kasası
4. Gateway: rota/failover + kalıcı cooldown/kota + JSON/SSE streaming
5. Arayüz (tanıtım, giriş, panel, playground, admin) + README
6. Yerel MariaDB + sahte upstream ile uçtan uca test (failover, streaming, cooldown, katalog)

## Notlar
- Sağlayıcı anahtarları veritabanında AES-256-GCM ile şifreli tutulur; `app_secret` yalnızca `config.php` içinde.
- "Maksimum sağlayıcı": katalog sabit değil; admin OpenAI-uyumlu istediği kadar sağlayıcı/model ekleyebilir, ayrıca kurulumda bilinen ücretsiz uçlar için başlangıç kayıtları konur.
- Ücretsiz katman kotası ve ToS sağlayıcıya aittir; bu sistem kotayı aşmaz, yalnızca yönetir.
