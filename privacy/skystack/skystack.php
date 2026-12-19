<?php
declare(strict_types=1);

$appName = 'SkyStack';
$contactEmail = 'support@mobilprof.store';
$policyUrl = 'https://mobilprof.store/privacy/skystack/skystack.php';
$lastUpdated = '19 Aralık 2026';

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index,follow">
    <meta name="description" content="SkyStack mobil oyununun gizlilik politikası ve kişisel verilerin işlenmesi hakkında bilgiler.">
    <title>SkyStack - Gizlilik Politikası</title>

    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 24px 14px;
            background: #f3f5f8;
            color: #202735;
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.7;
        }
        main {
            max-width: 900px;
            margin: 0 auto;
            padding: 32px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,.06);
        }
        h1 { margin-top: 0; color: #172554; }
        h2 {
            margin-top: 30px;
            padding-bottom: 7px;
            border-bottom: 1px solid #e5e7eb;
            color: #1e3a8a;
            font-size: 20px;
        }
        p, li { font-size: 15px; }
        a { color: #1d4ed8; overflow-wrap: anywhere; }
        .updated {
            color: #64748b;
            font-size: 13px;
        }
        .notice {
            padding: 14px 17px;
            border-left: 4px solid #2563eb;
            background: #eff6ff;
            border-radius: 5px;
        }
        footer {
            margin-top: 35px;
            padding-top: 18px;
            border-top: 1px solid #e5e7eb;
            color: #64748b;
            font-size: 13px;
        }
        @media (max-width: 600px) {
            main { padding: 22px 17px; }
            h1 { font-size: 25px; }
        }
    </style>
</head>
<body>
<main>
    <h1><?= e($appName) ?> Gizlilik Politikası</h1>
    <p class="updated">Son güncelleme: <?= e($lastUpdated) ?></p>

    <p>
        Bu Gizlilik Politikası, <?= e($appName) ?> mobil uygulamasını
        kullanırken bilgilerinizin nasıl işlendiğini, hangi verilerin
        üçüncü taraf hizmet sağlayıcıları tarafından toplanabileceğini
        ve gizlilik tercihlerinizin nasıl yönetilebileceğini açıklar.
    </p>

    <div class="notice">
        <strong>Önemli:</strong>
        <?= e($appName) ?> uygulamasında reklam hizmetleri için
        Google Mobile Ads SDK ve kullanıcı izinlerinin yönetimi için
        Google User Messaging Platform (UMP) SDK kullanılmaktadır.
    </div>

    <h2>1. Uygulama hakkında</h2>
    <p>
        <?= e($appName) ?>, Android işletim sistemi için geliştirilmiş
        bir mobil oyundur. İncelenen uygulama sürümünde kullanıcı hesabı
        oluşturma veya uygulama içinden doğrudan kişisel bilgi girme
        özelliği bulunmamaktadır.
    </p>
    <p>
        Oyun içeriği uygulama içerisinde sunulur. Uygulama, reklam
        hizmetlerinin çalışması ve ağ bağlantısı için internet erişimi
        kullanır.
    </p>

    <h2>2. Toplanabilecek veriler</h2>
    <p>
        Uygulamanın kullandığı Google Mobile Ads SDK, reklamların
        sunulması, ölçümlenmesi, güvenliğin sağlanması ve dolandırıcılığın
        önlenmesi amacıyla bazı verileri otomatik olarak işleyebilir.
        Bu veriler şunları içerebilir:
    </p>
    <ul>
        <li>
            <strong>IP adresi:</strong>
            Genel konumun tahmin edilmesi, ağ iletişimi ve güvenlik
            işlemleri için kullanılabilir.
        </li>
        <li>
            <strong>Cihaz ve reklam tanımlayıcıları:</strong>
            Android Reklam Kimliği (Advertising ID), App Set ID ve
            uygun olduğu durumlarda cihaz veya hesapla ilişkili diğer
            tanımlayıcılar.
        </li>
        <li>
            <strong>Uygulama etkileşimleri:</strong>
            Uygulamanın açılması, reklam görüntüleme, dokunma ve
            reklam etkileşimleri gibi kullanım bilgileri.
        </li>
        <li>
            <strong>Tanılama bilgileri:</strong>
            SDK ve uygulama performansı, hata kayıtları, açılış süresi,
            takılma ve enerji kullanımı gibi teknik bilgiler.
        </li>
    </ul>
    <p>
        Bu verilerin işlenmesi Google'ın SDK yapılandırmasına,
        kullanıcının izin tercihlerine, cihaz ayarlarına ve ilgili
        bölgedeki mevzuata bağlı olabilir.
    </p>

    <h2>3. Verilerin kullanım amaçları</h2>
    <p>Yukarıdaki veriler aşağıdaki amaçlarla işlenebilir:</p>
    <ul>
        <li>Uygulama içerisinde reklam göstermek.</li>
        <li>Reklam performansını ve etkileşimlerini ölçmek.</li>
        <li>Reklam sahtekârlığını ve kötüye kullanımı önlemek.</li>
        <li>Reklam ve uygulama hizmetlerinin güvenliğini sağlamak.</li>
        <li>Teknik sorunları tespit etmek ve hizmet kalitesini geliştirmek.</li>
    </ul>

    <h2>4. Üçüncü taraf hizmet sağlayıcıları</h2>
    <p>
        Uygulama reklam hizmetleri için Google Mobile Ads SDK
        kullanmaktadır. Bu nedenle ilgili veriler Google ve
        hizmetin sunulması için gerekli iş ortakları tarafından
        işlenebilir veya paylaşılabilir.
    </p>
    <p>
        Google'ın veri işleme uygulamaları hakkında ayrıntılı bilgi:
    </p>
    <ul>
        <li>
            <a href="https://policies.google.com/privacy"
               target="_blank" rel="noopener noreferrer">
                Google Gizlilik Politikası
            </a>
        </li>
        <li>
            <a href="https://developers.google.com/admob/android/privacy/play-data-disclosure"
               target="_blank" rel="noopener noreferrer">
                Google Mobile Ads SDK - Veri açıklamaları
            </a>
        </li>
    </ul>
    <p>
        Google'ın veri işleme faaliyetleri kendi politikalarına ve
        kullanıcı tercihlerine tabidir.
    </p>

    <h2>5. Reklam izinleri ve gizlilik tercihleri</h2>
    <p>
        Uygulama, reklam izinlerini yönetmek için Google User Messaging
        Platform (UMP) SDK kullanır. Uygulama açılışında izin bilgileri
        güncellenir ve gerekli olduğunda kullanıcıya izin formu sunulur.
    </p>
    <p>
        Kullanıcı, uygulama içerisindeki
        <strong>Gizlilik Seçenekleri (Privacy Options)</strong>
        alanı üzerinden mevcut gizlilik tercihlerini yeniden
        görüntüleyebilir veya değiştirebilir. Bu alan, Google UMP
        tarafından gerekli görüldüğünde gösterilir.
    </p>
    <p>
        Reklamların sunulabilmesi, kullanıcının izin durumuna ve
        Google'ın ilgili bölge için uyguladığı kurallara bağlıdır.
        İzin verilmemesi bazı reklamların kişiselleştirilmesini veya
        reklam sunumunu etkileyebilir.
    </p>

    <h2>6. Verilerin saklanması ve güvenliği</h2>
    <p>
        Google Mobile Ads SDK tarafından toplanan verilerin saklanma
        süreleri ve silinme süreçleri ilgili hizmet sağlayıcının
        politikalarına tabidir. Geliştirici, Google'ın kendi sistemlerinde
        tuttuğu tüm verilere doğrudan erişemez veya bunların tamamını
        kendi adına silemez.
    </p>
    <p>
        Google, Mobile Ads SDK tarafından aktarılan verilerin aktarım
        sırasında TLS gibi güvenli iletişim yöntemleriyle korunmasını
        sağlar. Bununla birlikte internet üzerinden hiçbir aktarım
        yönteminin mutlak güvenlik garantisi vermediği unutulmamalıdır.
    </p>

    <h2>7. Çocukların gizliliği</h2>
    <p>
        Uygulamanın hedef kitlesi ve reklam yapılandırması, geliştiricinin
        Google Play Console ve AdMob hesaplarında belirlediği ayarlara
        uygun olmalıdır. Çocuklara yönelik kullanım veya çocuklardan
        veri işlenmesi söz konusuysa ilgili çocuk gizliliği ve reklam
        kuralları uygulanmalıdır.
    </p>
    <p>
        Çocuğunuza ait bilgilerin yanlışlıkla işlendiğini düşünüyorsanız
        bizimle iletişime geçebilirsiniz.
    </p>

    <h2>8. Kullanıcı hakları ve talepler</h2>
    <p>
        Bulunduğunuz ülkenin mevzuatına bağlı olarak kişisel verileriniz
        hakkında bilgi talep etme, verilerin düzeltilmesini veya
        silinmesini isteme, işlemeye itiraz etme ve gerekli durumlarda
        verdiğiniz izni geri çekme haklarına sahip olabilirsiniz.
    </p>
    <p>
        Google hizmetleri tarafından işlenen verilerle ilgili talepler
        için Google'ın gizlilik ve hesap araçlarını da kullanmanız
        gerekebilir.
    </p>

    <h2>9. Diğer internet siteleri</h2>
    <p>
        Uygulama veya bu politika içerisinde üçüncü taraf internet
        sitelerine bağlantılar bulunabilir. Bu sitelerin gizlilik
        uygulamalarından ilgili site sahipleri sorumludur.
    </p>

    <h2>10. Politika değişiklikleri</h2>
    <p>
        Bu politika, uygulama özelliklerinde, kullanılan SDK'larda,
        yürürlükteki mevzuatta veya veri işleme uygulamalarında
        değişiklik olması durumunda güncellenebilir. Güncel metin
        bu sayfada yayımlanır.
    </p>

    <h2>11. İletişim</h2>
    <p>
        Gizlilik politikası, kişisel veriler veya veri işleme
        uygulamaları hakkında sorularınız ve talepleriniz için
        bizimle iletişime geçebilirsiniz:
    </p>
    <p>
        <strong>Uygulama:</strong> <?= e($appName) ?><br>
        <strong>E-posta:</strong>
        <a href="mailto:<?= e($contactEmail) ?>">
            <?= e($contactEmail) ?>
        </a><br>
        <strong>Politika adresi:</strong>
        <a href="<?= e($policyUrl) ?>"><?= e($policyUrl) ?></a>
    </p>

    <footer>
        © <?= date('Y') ?> <?= e($appName) ?>.
        Tüm hakları saklıdır.
    </footer>
</main>
</body>
</html>
