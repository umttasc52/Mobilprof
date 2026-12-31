<?php

/**
 * SuperFreeAPI v2 — örnek yapılandırma dosyası.
 *
 * Bu dosyayı `config.php` olarak kopyalayın ve kendi değerlerinizi girin.
 * config.php asla sürüm kontrolüne eklemeyin (.gitignore içerir).
 */

return [
    // Uygulama adı (arayüzde görünen isim)
    'app_name' => 'SuperFreeAPI',

    // Veritabanı bağlantı bilgileri
    'db_host' => 'localhost',
    'db_name' => 'YOUR_DATABASE',
    'db_user' => 'YOUR_USER',
    'db_password' => 'YOUR_PASSWORD',

    // API anahtarlarını şifrelemek için kullanılan gizli anahtar.
    // Uzun, rastgele bir değerle değiştirin (ör. 64 karakterlik rastgele dize).
    'app_secret' => 'CHANGE_TO_A_LONG_RANDOM_SECRET',

    // Eski tek seferlik kurulum anahtarı (setup.php kaldırıldı; geriye dönük uyumluluk için duruyor).
    'setup_key' => 'CHANGE_TO_A_TEMP_SETUP_KEY',

    // Hata sonrası aynı sağlayıcı için bekleme süresi (saniye)
    'cooldown_seconds' => 45,

    // Aynı istek gövdesi için yanıt önbelleği süresi (saniye). 0 = kapalı. Varsayılan 300.
    'cache_ttl_seconds' => 300,
];
