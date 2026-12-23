# MobilProf Android API Rehberi

API ana adresi: `https://mobilprof.store/api/v1`

Her uygulamanın kalıcı bir slug değeri ve Android paket adı vardır. Yönetim panelinde uygulamayı oluşturup Android projesindeki `applicationId` ile aynı paket adını kaydedin.

## Uygulama bilgileri

**GET** `/apps/{slug}`

Örnek: `https://mobilprof.store/api/v1/apps/ornek-uygulama`

Başarılı cevapta `success: true` ve `data.app` bulunur. Alanlar: `package_name`, `version_name`, `version_code`, `icon_url`, `admob`, `privacy_url`, `terms_url` ve `api_url`.

## Hata raporlama

**POST** `/apps/{slug}/errors`

Başlıklar: `Content-Type: application/json`, `X-MobilProf-Key: UYGULAMA_API_ANAHTARI`.

```json
{
  "package_name": "com.example.app",
  "level": "error",
  "message": "Örnek hata",
  "stack": "Stack trace",
  "source": "android",
  "version": "1.0.0",
  "device": "Android device"
}
```

Desteklenen seviyeler: `error`, `warning`, `fatal`, `info`. Parola, erişim token'ı veya kişisel veri göndermeyin.

## API anahtarı

Uygulama başına 32 baytlık rastgele anahtar üretin. Ham anahtarı yalnızca güvenli biçimde uygulamaya aktarın; veritabanında SHA-256 özeti ve ilk 12 karakteri saklanır. Anahtar iptal edilirse kaydı devre dışı bırakıp yenisini oluşturun.

## Gizlilik ve kullanım koşulları

- `GET /apps/{slug}/privacy`
- `GET /apps/{slug}/terms`

Web sayfaları: `/privacy/{slug}` ve `/terms/{slug}`. JSON cevabındaki `data.body` alanı sayfa içeriğidir.

## HTTP hata kodları

| HTTP | Anlamı |
|---|---|
| 400 | Geçersiz JSON veya eksik alan |
| 401 | API anahtarı eksik veya geçersiz |
| 403 | Paket adı uyuşmazlığı |
| 404 | Uygulama veya politika bulunamadı |
| 405 | Yanlış HTTP metodu |
| 413 | İstek gövdesi fazla büyük |
| 429 | İstek sınırı aşıldı |
| 503 | Sunucu geçici olarak kullanılamıyor |
