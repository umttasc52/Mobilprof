# MobilProf Android API Rehberi

Public dokümantasyon: `https://mobilprof.store/docs`

Sağlık kontrolü: `https://mobilprof.store/health`

API ana adresi: `https://mobilprof.store/api/v1`

Her uygulamanın kalıcı bir slug değeri ve Android paket adı vardır. Yönetim panelinde uygulamayı oluşturup Android projesindeki `applicationId` ile aynı paket adını kaydedin.

## Uygulama bilgileri

**GET** `/apps/{slug}`

Örnek: `https://mobilprof.store/api/v1/apps/ornek-uygulama`

Başarılı cevapta `success: true`, `data.app` ve `data.links` bulunur. Başlıca alanlar:

- `package_name`, `version_name`, `version_code`
- `icon_url`, `play_store_url`, `email`, `updated_at`
- `admob`: uygulama ve reklam birimi kimlikleri
- `info`: panelden eklenen özel anahtar-değer bilgileri
- `policies`: hangi politika metinlerinin yayınlandığı bilgisi
- `privacy_url`, `terms_url`, `info_url`, `json_url`, `api_url`

Bu uç nokta API anahtarı istemez.

## Bilgi linki ve JSON

- Bilgi sayfası: `https://mobilprof.store/app/{slug}`
- Doğrudan JSON linki: `https://mobilprof.store/app/{slug}.json`
- API: `https://mobilprof.store/api/v1/apps/{slug}`

`/app/{slug}.json` adresi API ile aynı JSON yapısını döndürür ve API anahtarı gerektirmez. Uygulama veya oyununuz açılışta bu adresi çağırarak sürüm, AdMob kimlikleri, politika bağlantıları ve özel bilgileri alabilir.

### Özel bilgiler

Yönetim panelinde **Uygulamalar → Düzenle → Uygulama / oyun bilgileri** bölümünden anahtar-değer bilgileri ekleyin. Değerler JSON cevabında `data.app.info` nesnesinde metin olarak döner. Parola, API anahtarı veya gizli bilgi eklemeyin.

Örnek:

```json
{
  "success": true,
  "data": {
    "app": {
      "app_name": "Örnek Uygulama",
      "slug": "ornek-uygulama",
      "version_name": "1.0.0",
      "version_code": 1,
      "info": {
        "discord_url": "https://discord.gg/example",
        "maintenance": "false",
        "min_version": "1.0.0"
      },
      "policies": { "privacy": true, "terms": true },
      "json_url": "https://mobilprof.store/app/ornek-uygulama.json",
      "api_url": "https://mobilprof.store/api/v1/apps/ornek-uygulama"
    },
    "links": {
      "info": "https://mobilprof.store/app/ornek-uygulama",
      "json": "https://mobilprof.store/app/ornek-uygulama.json",
      "api": "https://mobilprof.store/api/v1/apps/ornek-uygulama",
      "privacy": "https://mobilprof.store/privacy/ornek-uygulama",
      "terms": "https://mobilprof.store/terms/ornek-uygulama"
    }
  }
}
```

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

Yönetim panelinde **Uygulamalar → Düzenle → API anahtarı** bölümünden anahtar oluşturun. Sistem 32 baytlık kriptografik rastgele anahtar üretir. Ham anahtar yalnızca oluşturma/yenileme işleminden sonra bir kez gösterilir; güvenli biçimde uygulamanıza kopyalayın. Veritabanında yalnızca SHA-256 özeti ve ilk 12 karakteri saklanır. Yenileme mevcut anahtarı iptal eder. İptal edilen anahtar tekrar kullanılamaz. Hata raporlama endpoint'i, uygulama için anahtar oluşturulduğunda anahtarı zorunlu tutar. Anahtar Android istemcisine gömülürse çıkarılabileceğini unutmayın; bu anahtar uygulama düzeyinde erişim kontrolüdür ve kullanıcı kimliğini kanıtlamaz.

## Gizlilik ve kullanım koşulları

- `GET /apps/{slug}/privacy`
- `GET /apps/{slug}/terms`

Web sayfaları: `/privacy/{slug}` ve `/terms/{slug}`. JSON cevabındaki `data.body` alanı sayfa içeriğidir.

## HTTP hata kodları

| HTTP | Anlamı |
|---|---|
| 400 | Geçersiz JSON veya eksik alan |
| 401 | API anahtarı eksik, geçersiz veya uygulama için henüz oluşturulmamış |
| 403 | Paket adı uyuşmazlığı |
| 404 | Uygulama veya politika bulunamadı |
| 405 | Yanlış HTTP metodu |
| 413 | İstek gövdesi fazla büyük |
| 429 | İstek sınırı aşıldı |
| 503 | Sunucu geçici olarak kullanılamıyor |
