<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function sfapi_migrate(): void
{
    $db = db();
    $hasOwner = false;
    foreach ($db->query('SHOW COLUMNS FROM providers')->fetchAll() as $col) {
        if ((string)$col['Field'] === 'owner_user_id') {
            $hasOwner = true;
            break;
        }
    }
    if (!$hasOwner) {
        $db->exec('ALTER TABLE providers ADD COLUMN owner_user_id BIGINT UNSIGNED NULL AFTER id');
    }

    $indexes = [];
    foreach ($db->query('SHOW INDEX FROM providers')->fetchAll() as $idx) {
        $indexes[(string)$idx['Key_name']] = true;
    }
    if (isset($indexes['uq_providers_slug']) && !isset($indexes['uq_providers_slug_owner'])) {
        $db->exec('ALTER TABLE providers DROP INDEX uq_providers_slug, ADD UNIQUE KEY uq_providers_slug_owner (slug, owner_user_id), ADD KEY idx_providers_owner (owner_user_id)');
    } elseif (!isset($indexes['uq_providers_slug_owner'])) {
        $db->exec('ALTER TABLE providers ADD UNIQUE KEY uq_providers_slug_owner (slug, owner_user_id)');
    }
    if (!isset($indexes['idx_providers_owner']) && !isset($indexes['uq_providers_slug'])) {
        $db->exec('ALTER TABLE providers ADD KEY idx_providers_owner (owner_user_id)');
    }
}
