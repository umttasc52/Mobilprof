<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Strict']);
    session_start();
}
require_once dirname(__DIR__, 2) . '/config/database.php';

function bill_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function bill_csrf(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
if (!isset($_SESSION['admin_id'])) {
    header('Location: ./');
    exit;
}

$pdo = db();
$error = '';
$message = '';
$editingProduct = null;
$apps = $pdo->query('SELECT id, app_name, slug, package_name, billing_enabled FROM apps ORDER BY app_name')->fetchAll(PDO::FETCH_ASSOC);
$appsById = [];
foreach ($apps as $appRow) {
    $appsById[(int)$appRow['id']] = $appRow;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Oturum doğrulaması başarısız. Sayfayı yenileyin.');
    }

    try {
        $action = (string)($_POST['action'] ?? '');
        $appId = (int)($_POST['app_id'] ?? 0);
        if (!isset($appsById[$appId])) {
            throw new RuntimeException('Geçerli bir uygulama seçin.');
        }
        $app = $appsById[$appId];
        $slug = (string)$app['slug'];

        if ($action === 'save_product') {
            $productRowId = (int)($_POST['product_row_id'] ?? 0);
            $productId = trim((string)($_POST['product_id'] ?? ''));
            if ($productRowId > 0) {
                $existing = $pdo->prepare('SELECT product_id, app_slug FROM app_billing_products WHERE id = ? LIMIT 1');
                $existing->execute([$productRowId]);
                $existingRow = $existing->fetch(PDO::FETCH_ASSOC);
                if (!$existingRow || (string)$existingRow['app_slug'] !== $slug) {
                    throw new RuntimeException('Düzenlenecek ürün bulunamadı.');
                }
                if ((string)$existingRow['product_id'] !== $productId) {
                    throw new RuntimeException('Satın alma geçmişinin bozulmaması için ürün kimliği düzenleme sırasında değiştirilemez.');
                }
            }
            $name = trim((string)($_POST['product_name'] ?? ''));
            $type = (string)($_POST['product_type'] ?? 'inapp');
            $entitlement = trim((string)($_POST['entitlement_key'] ?? ''));
            $price = trim((string)($_POST['price_label'] ?? ''));

            if (!preg_match('/^[a-z][a-z0-9_.]{0,99}$/', $productId)) {
                throw new RuntimeException('Ürün kimliği küçük harfle başlamalı; harf, rakam, nokta ve alt çizgi içermelidir.');
            }
            if ($name === '' || mb_strlen($name) > 120) {
                throw new RuntimeException('Ürün adı zorunludur ve 120 karakteri aşamaz.');
            }
            if (!in_array($type, ['inapp', 'subscription', 'consumable'], true)) {
                throw new RuntimeException('Ürün türü geçersiz.');
            }
            if (!preg_match('/^[a-z][a-z0-9_.]{0,99}$/', $entitlement)) {
                throw new RuntimeException('Yetki anahtarı biçimi geçersiz.');
            }
            if (mb_strlen($price) > 80) {
                throw new RuntimeException('Fiyat notu çok uzun.');
            }

            $values = [
                $name,
                $type,
                $entitlement,
                $price !== '' ? $price : null,
                isset($_POST['is_active']) ? 1 : 0,
                isset($_POST['offline_enabled']) ? 1 : 0
            ];
            if ($productRowId > 0) {
                $stmt = $pdo->prepare(
                    'UPDATE app_billing_products
                     SET product_name = ?, product_type = ?, entitlement_key = ?, price_label = ?, is_active = ?, offline_enabled = ?
                     WHERE id = ? AND app_slug = ?'
                );
                $stmt->execute([...$values, $productRowId, $slug]);
                $message = $app['app_name'] . ' satın alma ürünü güncellendi.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO app_billing_products
                        (app_slug, product_id, product_name, product_type, entitlement_key, price_label, is_active, offline_enabled)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        product_name=VALUES(product_name),
                        product_type=VALUES(product_type),
                        entitlement_key=VALUES(entitlement_key),
                        price_label=VALUES(price_label),
                        is_active=VALUES(is_active),
                        offline_enabled=VALUES(offline_enabled)'
                );
                $stmt->execute([
                    $slug, $productId, ...$values
                ]);
                $message = $app['app_name'] . ' için satın alma ürünü kaydedildi.';
            }
        } elseif ($action === 'delete_product') {
            $productRowId = (int)($_POST['product_row_id'] ?? 0);
            $history = $pdo->prepare(
                'SELECT COUNT(*) FROM app_purchases
                 WHERE app_slug = ?
                   AND product_id = (SELECT product_id FROM app_billing_products WHERE id = ? AND app_slug = ? LIMIT 1)'
            );
            $history->execute([$slug, $productRowId, $slug]);

            if ((int)$history->fetchColumn() > 0) {
                $stmt = $pdo->prepare('UPDATE app_billing_products SET is_active = 0 WHERE id = ? AND app_slug = ?');
                $stmt->execute([$productRowId, $slug]);
                $message = 'Satın alma geçmişi bulunduğu için ürün silinmedi; pasife alındı.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM app_billing_products WHERE id = ? AND app_slug = ?');
                $stmt->execute([$productRowId, $slug]);
                $message = 'Ürün silindi.';
            }
        } elseif ($action === 'toggle_billing') {
            $enabled = isset($_POST['billing_enabled']) ? 1 : 0;
            $stmt = $pdo->prepare('UPDATE apps SET billing_enabled = ? WHERE id = ?');
            $stmt->execute([$enabled, $appId]);
            $message = 'Satın alma servisi durumu güncellendi.';
        } else {
            throw new RuntimeException('Geçersiz işlem.');
        }
    } catch (Throwable $exception) {
        $error = $exception instanceof PDOException && (string)$exception->getCode() === '23000'
            ? 'Bu uygulamada bu ürün kimliği zaten kayıtlı.'
            : $exception->getMessage();
    }

    $apps = $pdo->query('SELECT id, app_name, slug, package_name, billing_enabled FROM apps ORDER BY app_name')->fetchAll(PDO::FETCH_ASSOC);
    $appsById = [];
    foreach ($apps as $appRow) {
        $appsById[(int)$appRow['id']] = $appRow;
    }
}

$productRows = $pdo->query(
    'SELECT p.*, a.id AS app_id, a.app_name, a.package_name
     FROM app_billing_products p
     INNER JOIN apps a ON a.slug = p.app_slug
     ORDER BY a.app_name, p.created_at DESC'
)->fetchAll(PDO::FETCH_ASSOC);
$productsByApp = [];
foreach ($productRows as $productRow) {
    $productsByApp[(int)$productRow['app_id']][] = $productRow;
}
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $editStmt = $pdo->prepare('SELECT * FROM app_billing_products WHERE id = ? LIMIT 1');
    $editStmt->execute([$editId]);
    $editingProduct = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($editingProduct) {
        $editingAppId = 0;
        foreach ($apps as $appRow) {
            if ((string)$appRow['slug'] === (string)$editingProduct['app_slug']) {
                $editingAppId = (int)$appRow['id'];
                break;
            }
        }
        if ($editingAppId === 0) $editingProduct = null;
        else $editingProduct['app_id'] = $editingAppId;
    }
}
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Satın Alma Yönetimi | MobilProf</title>
<link rel="stylesheet" href="assets/admin.css?v=<?= (int)filemtime(__DIR__ . '/assets/admin.css') ?>">
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/menu.php'; ?>
<main class="main">
<header class="topbar">
    <div class="topbar-leading">
        <button class="mobile-menu" id="menuToggle" aria-label="Menüyü aç" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
        <div class="crumb">MobilProf <span class="crumb-separator">/</span> <strong>Satın Alma Yönetimi</strong></div>
    </div>
</header>
<div class="content">
<section class="billing-page">
    <div class="page-heading">
        <h1>Satın Alma Yönetimi</h1>
        <p>Yeni ürün eklerken uygulamayı seçin. Kayıtlı ürünler aşağıda uygulama adına göre listelenir.</p>
    </div>

    <?php if ($error !== ''): ?><div class="notice err"><?= bill_h($error) ?></div><?php elseif ($message !== ''): ?><div class="notice"><?= bill_h($message) ?></div><?php endif; ?>

    <details id="billing-product-form" class="billing-add-details" <?= $editingProduct ? 'open' : '' ?>>
        <summary><span class="billing-add-icon">+</span><span><?= $editingProduct ? 'Satın alma ürününü düzenle' : 'Yeni satın alma ekle' ?></span></summary>
        <div class="billing-add-content">
            <form method="post" class="form-grid">
                <input type="hidden" name="csrf" value="<?= bill_h(bill_csrf()) ?>">
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="product_row_id" value="<?= (int)($editingProduct['id'] ?? 0) ?>">
                <div class="field">
                    <label for="billingApp">UYGULAMA</label>
                    <?php if ($editingProduct): ?><input type="hidden" name="app_id" value="<?= (int)$editingProduct['app_id'] ?>"><?php endif; ?>
                    <select id="billingApp" name="app_id" required <?= $editingProduct ? 'disabled' : '' ?>>
                        <option value="">Uygulama seçin</option>
                        <?php foreach ($apps as $appRow): ?>
                            <option value="<?= (int)$appRow['id'] ?>" <?= (int)($editingProduct['app_id'] ?? 0) === (int)$appRow['id'] ? 'selected' : '' ?> <?= $editingProduct ? 'disabled' : '' ?>><?= bill_h((string)$appRow['app_name']) ?> (<?= bill_h((string)$appRow['package_name']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="productId">GOOGLE PLAY ÜRÜN KİMLİĞİ</label>
                    <input id="productId" name="product_id" required maxlength="100" placeholder="premium_monthly" value="<?= bill_h((string)($editingProduct['product_id'] ?? '')) ?>" <?= $editingProduct ? 'readonly' : '' ?>>
                    <?php if ($editingProduct): ?><small>Satın alma geçmişi korunması için ürün kimliği sabit tutulur.</small><?php endif; ?>
                </div>
                <div class="field">
                    <label for="productName">ÜRÜN ADI</label>
                    <input id="productName" name="product_name" required maxlength="120" placeholder="Premium Aylık" value="<?= bill_h((string)($editingProduct['product_name'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="productType">ÜRÜN TÜRÜ</label>
                    <select id="productType" name="product_type">
                        <option value="inapp" <?= ($editingProduct['product_type'] ?? 'inapp') === 'inapp' ? 'selected' : '' ?>>Tek seferlik · Kalıcı</option>
                        <option value="subscription" <?= ($editingProduct['product_type'] ?? '') === 'subscription' ? 'selected' : '' ?>>Abonelik</option>
                        <option value="consumable" <?= ($editingProduct['product_type'] ?? '') === 'consumable' ? 'selected' : '' ?>>Tüketilebilir</option>
                    </select>
                </div>
                <div class="field">
                    <label for="entitlementKey">YETKİ ANAHTARI</label>
                    <input id="entitlementKey" name="entitlement_key" required maxlength="100" placeholder="premium_access" value="<?= bill_h((string)($editingProduct['entitlement_key'] ?? '')) ?>">
                    <small>Android uygulamasının açacağı özellik anahtarı.</small>
                </div>
                <div class="field">
                    <label for="priceLabel">FİYAT NOTU (İSTEĞE BAĞLI)</label>
                    <input id="priceLabel" name="price_label" maxlength="80" placeholder="Tek seferlik ödeme" value="<?= bill_h((string)($editingProduct['price_label'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label><input type="checkbox" name="is_active" value="1" <?= !isset($editingProduct['is_active']) || !empty($editingProduct['is_active']) ? 'checked' : '' ?>> Aktif ürün</label>
                    <label><input type="checkbox" name="offline_enabled" value="1" <?= !empty($editingProduct['offline_enabled']) ? 'checked' : '' ?>> Çevrimdışı kullanıma izin ver</label>
                </div>
                <div class="field"><button class="btn" type="submit"><?= $editingProduct ? 'Değişiklikleri kaydet' : 'Satın almayı kaydet' ?></button>
                    <?php if ($editingProduct): ?><a class="btn secondary" href="billing.php">Vazgeç</a><?php endif; ?></div>
            </form>
        </div>
    </details>

    <div class="billing-products-groups">
    <?php foreach ($apps as $appRow): $appProducts = $productsByApp[(int)$appRow['id']] ?? []; ?>
        <section class="panel billing-app-group">
            <div class="billing-app-heading">
                <div>
                    <h2><?= bill_h((string)$appRow['app_name']) ?></h2>
                    <p><?= bill_h((string)$appRow['package_name']) ?> · <?= count($appProducts) ?> ürün</p>
                </div>
                <form method="post" class="billing-app-toggle">
                    <input type="hidden" name="csrf" value="<?= bill_h(bill_csrf()) ?>">
                    <input type="hidden" name="action" value="toggle_billing">
                    <input type="hidden" name="app_id" value="<?= (int)$appRow['id'] ?>">
                    <label class="switch-label"><input type="checkbox" name="billing_enabled" value="1" <?= !empty($appRow['billing_enabled']) ? 'checked' : '' ?>> Satın alma servisi aktif</label>
                    <button class="btn" type="submit">Kaydet</button>
                </form>
            </div>
            <div class="billing-table-wrap">
                <table class="billing-table">
                    <thead><tr><th>Ürün</th><th>Tür</th><th>Yetki anahtarı</th><th>Fiyat notu</th><th>Durum</th><th>İşlem</th></tr></thead>
                    <tbody>
                    <?php if (!$appProducts): ?>
                        <tr><td colspan="6" class="billing-empty">Bu uygulama için henüz satın alma ürünü eklenmedi.</td></tr>
                    <?php else: foreach ($appProducts as $product): ?>
                        <tr>
                            <td><strong><?= bill_h((string)$product['product_name']) ?></strong><small><?= bill_h((string)$product['product_id']) ?></small></td>
                            <td><?= ['inapp' => 'Tek seferlik', 'subscription' => 'Abonelik', 'consumable' => 'Tüketilebilir'][$product['product_type']] ?? bill_h((string)$product['product_type']) ?></td>
                            <td><?= bill_h((string)$product['entitlement_key']) ?></td>
                            <td><?= bill_h((string)($product['price_label'] ?? '—')) ?></td>
                            <td><span class="billing-status <?= $product['is_active'] ? '' : 'is-revoked' ?>"><?= $product['is_active'] ? 'Aktif' : 'Pasif' ?></span></td>
                            <td>
                                <div class="billing-product-actions">
                                    <a class="btn secondary" href="billing.php?edit=<?= (int)$product['id'] ?>#billing-product-form">Düzenle</a>
                                    <form method="post" onsubmit="return confirm('Bu ürünü silmek istiyor musunuz? Satın alma geçmişi varsa ürün pasife alınır.');">
                                    <input type="hidden" name="csrf" value="<?= bill_h(bill_csrf()) ?>">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="app_id" value="<?= (int)$appRow['id'] ?>">
                                    <input type="hidden" name="product_row_id" value="<?= (int)$product['id'] ?>">
                                    <button class="delete-app-btn" type="submit">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endforeach; ?>
    <?php if (!$apps): ?><div class="panel billing-empty">Önce Uygulamalar bölümünden bir uygulama ekleyin.</div><?php endif; ?>
    </div>
    <p class="billing-note">Satın alma ürünleri uygulamanın benzersiz kimliği (slug) ile ilişkilendirilir. Geçmiş satın alma kaydı bulunan ürünler kalıcı olarak silinmez, pasife alınır.</p>
</section>
</div>
</main>
</div>
<script src="assets/admin.js" defer></script>
</body>
</html>
