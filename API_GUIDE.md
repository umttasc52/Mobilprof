# MobilProf API – Android Entegrasyon Rehberi

Bu doküman, Android uygulamasının MobilProf API'sine nasıl bağlanacağını ve Google Play satın alma işlemlerini nasıl doğrulatacağını açıklar.

**API ana adresi:** \`https://mobilprof.store/api/v1\`

Örneklerdeki \`ornek-uygulama\` ve \`com.example.app\` değerlerini kendi uygulamanızın bilgileriyle değiştirin. Her uygulamanın kalıcı bir slug değeri ve Android paket adı vardır.

## 1. Yönetim panelinde hazırlık

1. MobilProf panelinde uygulamayı oluşturun.
2. Android projesindeki \`applicationId\` ile aynı paket adını kaydedin.
3. Uygulama kaydındaki **Satın alma ürünleri** bölümüne girin.
4. Google Play Console ürün kimliğini, ürün türünü ve entitlement anahtarını ekleyin.
5. Ürünleri etkinleştirin ve satın alma doğrulamasını açın.

Ürün türleri:
- \`inapp\`: Tek seferlik, tüketilmeyen ürün.
- \`subscription\`: Otomatik yenilenen abonelik.
- \`consumable\`: Tüketilebilir ürün; sunucu doğrulama sonrasında Google Play'de tüketir.

\`entitlement_key\`, uygulamada açılacak özelliğin anahtarıdır. Örnek: \`remove_ads\`, \`premium\`, \`coins_100\`.

## 2. Uygulama bilgilerini alın

**GET**
\`\`\`
https://mobilprof.store/api/v1/apps/ornek-uygulama
\`\`\`

Başarılı cevapta \`success: true\` ve \`data.app\` bulunur. Önemli alanlar: \`package_name\`, \`version_name\`, \`version_code\`, \`icon_url\`, \`admob\`, \`billing.enabled\`, \`privacy_url\`, \`terms_url\` ve \`api_url\`.

Bu uç nokta herkese açık uygulama bilgisi döndürür; API anahtarı gerekmez. Yönetici parolası veya servis hesabı bilgilerini Android uygulamasına koymayın.

## 3. Ürün kataloğunu alın

**GET**
\`\`\`
https://mobilprof.store/api/v1/apps/ornek-uygulama/products
\`\`\`

Örnek cevap:
\`\`\`json
{
  "success": true,
  "data": {
    "app_slug": "ornek-uygulama",
    "products": [
      {
        "product_id": "premium_lifetime",
        "product_name": "Reklamsız Sürüm",
        "product_type": "inapp",
        "entitlement_key": "remove_ads",
        "price_label": "Tek seferlik",
        "offline_enabled": true
      }
    ]
  }
}
\`\`\`

Yalnızca panelde aktif edilen ürünler döner. Google Play Billing sorgusunda \`product_id\` değerlerini kullanın. Kullanıcıya gösterilecek gerçek fiyatı Google Play Billing'den alın; \`price_label\` yalnızca panel açıklamasıdır.

## 4. Android projesini bağlayın

Android projesinde Google Play Billing Library ve HTTP istemcisi (ör. OkHttp veya Retrofit) kullanın. Manifest dosyasında internet izni olmalıdır:

\`\`\`xml
<uses-permission android:name="android.permission.INTERNET" />
\`\`\`

Aşağıdaki Kotlin örneği OkHttp ile API çağrısı yapar. Gradle'a projenizle uyumlu OkHttp sürümünü ekleyin:

\`\`\`kotlin
implementation("com.squareup.okhttp3:okhttp:<project-compatible-version>")
\`\`\`

\`\`\`kotlin
import okhttp3.MediaType.Companion.toMediaType
import okhttp3.Request
import okhttp3.RequestBody.Companion.toRequestBody
import okhttp3.OkHttpClient
import org.json.JSONObject

object MobilProfApi {
    private const val BASE_URL = "https://mobilprof.store/api/v1"
    private const val APP_SLUG = "ornek-uygulama"
    private val client = OkHttpClient()

    private fun get(path: String): JSONObject {
        val request = Request.Builder().url(BASE_URL + path).get().build()
        client.newCall(request).execute().use { response ->
            val body = response.body?.string()
                ?: throw IllegalStateException("API boş cevap döndürdü")
            if (!response.isSuccessful) {
                throw IllegalStateException("API HTTP \${response.code}: $body")
            }
            val json = JSONObject(body)
            if (!json.optBoolean("success")) {
                throw IllegalStateException("API isteği başarısız")
            }
            return json.getJSONObject("data")
        }
    }

    fun getAppConfig(): JSONObject =
        get("/apps/$APP_SLUG").getJSONObject("app")

    fun getProducts(): JSONObject =
        get("/apps/$APP_SLUG/products")

    fun verifyPurchase(
        packageName: String,
        productId: String,
        purchaseToken: String,
        restore: Boolean = false
    ): JSONObject {
        val payload = JSONObject()
            .put("package_name", packageName)
            .put("product_id", productId)
            .put("purchase_token", purchaseToken)

        val endpoint = if (restore) "restore" else "purchase"
        val request = Request.Builder()
            .url("$BASE_URL/apps/$APP_SLUG/$endpoint")
            .post(payload.toString().toRequestBody(
                "application/json; charset=utf-8".toMediaType()
            ))
            .build()

        client.newCall(request).execute().use { response ->
            val body = response.body?.string()
                ?: throw IllegalStateException("API boş cevap döndürdü")
            val json = JSONObject(body)
            if (!response.isSuccessful || !json.optBoolean("success")) {
                val error = json.optString("error", "http_\${response.code}")
                throw IllegalStateException("Satın alma doğrulanamadı: $error")
            }
            return json.getJSONObject("data")
        }
    }
}
\`\`\`

Bu örnek fonksiyonları ana iş parçacığında çağırmayın. Coroutine kullanıyorsanız ağ çağrılarını \`Dispatchers.IO\` üzerinde çalıştırın.

## 5. Google Play satın alma akışı

MobilProf API ödeme ekranını açmaz. Ödeme işlemini Android uygulaması Google Play Billing Library ile yürütür. MobilProf ürün kataloğunu sağlar ve Google Play'den alınan satın alma token'ını sunucuda doğrular.

Akış:
1. Uygulama bilgilerini alın ve \`billing.enabled\` değerini kontrol edin.
2. \`/products\` üzerinden ürün kataloğunu alın.
3. Google Play Billing bağlantısını kurun ve katalogdaki \`product_id\` değerlerini Billing Library ile sorgulayın.
4. Google Play ürün detaylarıyla satın alma ekranını başlatın.
5. Satın alma başarılı olduğunda \`Purchase.purchaseToken\` ve ürün kimliğini alın.
6. Token'ı MobilProf \`/purchase\` uç noktasına gönderin.
7. Yalnızca sunucu cevabında \`verified: true\` geldikten sonra özelliği açın.
8. Billing Library'nin satın alma onaylama (acknowledge) gereksinimlerini uygulayın. Sunucu da bekleyen onay durumunu Google Play API üzerinden onaylar; istemci tarafında çift onay ve zaten onaylanmış satın alma durumlarını doğru ele alın.

**POST**
\`\`\`
https://mobilprof.store/api/v1/apps/ornek-uygulama/purchase
Content-Type: application/json
\`\`\`

İstek:
\`\`\`json
{
  "package_name": "com.example.app",
  "product_id": "premium_lifetime",
  "purchase_token": "GOOGLE_PLAY_PURCHASE_TOKEN"
}
\`\`\`

Başarılı cevap:
\`\`\`json
{
  "success": true,
  "data": {
    "verified": true,
    "product_id": "premium_lifetime",
    "product_type": "inapp",
    "entitlement_key": "remove_ads",
    "expires_at": null,
    "offline_enabled": true,
    "consumable": false
  }
}
\`\`\`

İstemci kendi entitlement değerini göndermez. Yetki anahtarını sunucu, uygulamaya ait ürün kataloğundan belirler.

## 6. Satın alımları geri yükleme

Uygulama yeniden kurulduğunda veya kullanıcı geri yükleme yaptığında:
1. Google Play Billing Library ile kullanıcının satın alımlarını sorgulayın.
2. Her satın alımın ürün kimliğini ve token'ını alın.
3. Aynı doğrulama fonksiyonunu \`restore = true\` ile çağırın. İstek \`/restore\` adresine POST gönderir.
4. Yalnızca başarılı sunucu doğrulamasından sonra yetkiyi uygulayın.

**POST**
\`\`\`
https://mobilprof.store/api/v1/apps/ornek-uygulama/restore
\`\`\`

Gövde, \`/purchase\` isteğiyle aynıdır: \`package_name\`, \`product_id\`, \`purchase_token\`.

Aboneliklerde sunucu güncel abonelik durumunu ve bitiş tarihini kontrol eder. Süresi bitmiş veya geçerli olmayan abonelik yetki sağlamaz.

## 7. Çevrimdışı kullanım

Ürünün \`offline_enabled\` değeri \`true\` ise uygulama, sunucudan başarılı doğrulama aldıktan sonra yetki bilgisini yerel olarak saklayabilir.

- İlk doğrulama internet bağlantısıyla yapılmalıdır.
- Yalnızca daha önce sunucuda doğrulanmış yetkiyi saklayın.
- İnternet geldiğinde satın alımı yeniden doğrulayın ve yerel yetkiyi güncelleyin.
- Aboneliklerde \`expires_at\` değerini dikkate alın.
- Cihaz çevrimdışıyken iptal bilgisi cihaza anında ulaşamaz; yerel yetkinin güncelliği son başarılı doğrulama zamanına bağlıdır.

## 8. Hata raporu gönderme

**POST**
\`\`\`
https://mobilprof.store/api/v1/apps/ornek-uygulama/errors
Content-Type: application/json
\`\`\`

\`\`\`json
{
  "package_name": "com.example.app",
  "level": "error",
  "message": "Örnek hata",
  "stack": "Stack trace",
  "source": "android",
  "version": "1.0.0",
  "device": "Android device"
}
\`\`\`

Başarılı cevap HTTP 201 ve \`success: true\` döndürür. Hata mesajlarına parola, erişim token'ı, satın alma token'ı veya kişisel veri eklemeyin.

## 9. Gizlilik ve kullanım koşulları

Web sayfasını açmak için:
\`\`\`kotlin
val url = "https://mobilprof.store/privacy/ornek-uygulama"
startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
\`\`\`

JSON uç noktaları:
- \`GET /api/v1/apps/ornek-uygulama/privacy\`
- \`GET /api/v1/apps/ornek-uygulama/terms\`

Cevap içindeki \`data.body\` alanı sayfa içeriğidir.

## 10. HTTP hata kodları

| HTTP | Anlamı |
|---|---|
| 400 | Geçersiz JSON veya eksik alan |
| 403 | Paket adı uyuşmazlığı, geçersiz satın alma veya satın almanın kapalı olması |
| 404 | Uygulama veya politika bulunamadı |
| 405 | Yanlış HTTP metodu |
| 413 | İstek gövdesi izin verilen boyutu aşıyor |
| 429 | İstek sınırı aşıldı; \`retry_after\` değerini dikkate alın |
| 503 | Sunucu veya Google Play doğrulama servisi geçici olarak kullanılamıyor |

Ağ hatalarında ve 503 cevaplarında kontrollü yeniden deneyin. 403 cevabında yetki vermeyin.

## 11. Sunucu ve Google Play yapılandırması

Aşağıdaki gizli değerler yalnızca sunucuda tanımlanmalıdır:

- \`GOOGLE_PLAY_SERVICE_ACCOUNT_JSON\`
- \`GOOGLE_PUBSUB_AUDIENCE\`
- \`GOOGLE_PUBSUB_SERVICE_ACCOUNT_EMAIL\`

Google Play Console'da ürünleri oluşturun, servis hesabına gerekli Android Publisher erişimini verin ve Real-time Developer Notifications (RTDN) bildirimlerini doğrulanmış Pub/Sub push ile \`https://mobilprof.store/rtdn.php\` adresine yönlendirin.

Servis hesabı JSON dosyasını veya özel anahtarları APK/AAB içine koymayın.

## 12. Veritabanı

Mevcut veritabanında, yedek aldıktan sonra migration dosyalarını tarih sırasıyla uygulayın:

1. `admin/database/migrations/20261220_lifetime_purchase_management.sql`
2. `admin/database/migrations/20261221_reusable_multi_app_billing.sql`
3. `admin/database/migrations/20261222_multi_product_entitlements.sql`

İlk migration satın alma kayıtları, yönetici giriş sınırı ve API hız sınırı tablolarını oluşturur. İkinci migration ürün kataloğunu oluşturur. Üçüncü migration çoklu ürün yetkilerini ve API kimlik bilgileri tablosunu tamamlar. Yeni kurulumlarda güncel `admin/database/schema.sql` kullanılmalıdır. Her durumda migration öncesinde yedek alın.

## 12.1 Uygulama API anahtarı

Uygulama başına API anahtarı kullanmak için 32 baytlık rastgele bir anahtar üretin. Ham anahtarı yalnızca Android uygulamanızın güvenli yapılandırmasında saklayın; veritabanına SHA-256 özeti ve ilk 12 karakteri kaydedin. Örnek PHP üretimi:

```php
$key = bin2hex(random_bytes(32));
$hash = hash('sha256', $key);
$prefix = substr($key, 0, 12);
// $hash ve $prefix değerlerini app_api_credentials tablosuna ekleyin.
// $key değerini yalnızca bir kez güvenli biçimde uygulamanıza aktarın.
```

İsteklerde `X-MobilProf-Key: <key>` başlığını gönderin. Uygulama için en az bir aktif anahtar tanımlandığında satın alma doğrulama ve hata raporlama POST uç noktaları bu anahtarı zorunlu tutar. Hiç anahtar tanımlanmamış eski kurulumlar geriye dönük uyumluluk için mevcut davranışla çalışır. Anahtar sızarsa ilgili kaydı `is_active=0` yapın veya `revoked_at` alanını doldurun ve yeni anahtar oluşturun.

## 13. Uygulamaya özel değerler

Her uygulamada şu değerleri kendi projenize göre değiştirin:
- \`APP_SLUG\`: MobilProf panelindeki slug.
- \`package_name\`: Android \`applicationId\` ile birebir aynı.
- \`product_id\`: Google Play Console ve MobilProf panelinde aynı ürün kimliği.
- \`entitlement_key\`: Uygulamanızın özellik kontrolünde kullandığı anahtar.

Birden fazla Android uygulaması aynı API'yi kullanabilir. Ürün ve satın alma kayıtları uygulama slug'ı ve paket adıyla birbirinden ayrılır.
