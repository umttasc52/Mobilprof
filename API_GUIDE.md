# MobilProf Android API Rehberi

Public dokümantasyon: `https://mobilprof.store/docs`

Sağlık kontrolü: `https://mobilprof.store/health`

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

Yönetim panelinde **Uygulamalar → Düzenle → API anahtarı** bölümünden anahtar oluşturun. Sistem 32 baytlık kriptografik rastgele anahtar üretir. Ham anahtar yalnızca oluşturma/yenileme işleminden sonra bir kez gösterilir; güvenli biçimde uygulamanıza kopyalayın. Veritabanında yalnızca SHA-256 özeti ve ilk 12 karakteri saklanır. Yenileme mevcut anahtarı iptal eder. İptal edilen anahtar tekrar kullanılamaz. Hata raporlama endpoint'i, uygulama için anahtar oluşturulduğunda anahtarı zorunlu tutar. Cüzdan endpoint'i ise anahtar oluşturulmamışsa da istekleri reddeder; kullanmadan önce panelden anahtar oluşturun. Anahtar Android istemcisine gömülürse çıkarılabileceğini unutmayın; bu anahtar uygulama düzeyinde erişim kontrolüdür ve cüzdan sahibinin kimliğini kanıtlamaz.

## Gizlilik ve kullanım koşulları

- `GET /apps/{slug}/privacy`
- `GET /apps/{slug}/terms`

Web sayfaları: `/privacy/{slug}` ve `/terms/{slug}`. JSON cevabındaki `data.body` alanı sayfa içeriğidir.

## HTTP hata kodları

| HTTP | Anlamı |
|---|---|
| 400 | Geçersiz JSON veya eksik alan |
| 401 | API anahtarı eksik, geçersiz veya cüzdan endpoint'i için henüz oluşturulmamış |
| 403 | Paket adı uyuşmazlığı |
| 404 | Uygulama veya politika bulunamadı |
| 405 | Yanlış HTTP metodu |
| 413 | İstek gövdesi fazla büyük |
| 429 | İstek sınırı aşıldı |
| 503 | Sunucu geçici olarak kullanılamıyor |


## Satovıo BTC cüzdan girişi

**POST** `/apps/{slug}/wallets`

Başlıklar: `Content-Type: application/json`, `X-MobilProf-Key: UYGULAMA_API_ANAHTARI`.

Gövde:
```json
{
  "package_name": "com.app.satovio",
  "address": "BTC_CUZDAN_ADRESI"
}
```

Başarılı cevap `data.account_id` ve kayıtlı `data.address` alanlarını döndürür. Aynı uygulamada aynı adres tekrar gönderildiğinde kayıt yeniden kullanılır. Bu endpoint şu anda Bitcoin imzası doğrulamaz; adresi bilmek sahipliği kanıtlamaz ve dönen hesap kimliği güvenli kullanıcı girişi olarak kullanılmamalıdır. Gerçek cüzdan girişi için BIP-322 veya desteklenen cüzdanların imza biçimini doğrulayan bir challenge akışı eklenmelidir. Hesaplar `app_slug` ile ayrılır.
