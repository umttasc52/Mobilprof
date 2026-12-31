-- SuperFreeAPI v2 — veritabanı şeması (MySQL 8 / MariaDB 10.4+, utf8mb4, InnoDB)

CREATE TABLE IF NOT EXISTS users (
    id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username      VARCHAR(60)     NOT NULL,
    password_hash VARCHAR(255)    NOT NULL,
    api_key_hash  CHAR(64)        NULL,
    api_key_prefix VARCHAR(16)    NULL,
    is_admin      TINYINT(1)      NOT NULL DEFAULT 0,
    created_at    DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_api_key_hash (api_key_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS providers (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_user_id  BIGINT UNSIGNED NULL,
    slug           VARCHAR(60)     NOT NULL,
    name           VARCHAR(120)    NOT NULL,
    base_url       VARCHAR(255)    NOT NULL,
    auth_header    VARCHAR(80)     NOT NULL DEFAULT 'Authorization',
    auth_prefix    VARCHAR(40)     NOT NULL DEFAULT 'Bearer',
    extra_headers  TEXT            NULL,
    priority       INT             NOT NULL DEFAULT 100,
    enabled        TINYINT(1)      NOT NULL DEFAULT 1,
    avg_latency_ms INT UNSIGNED    NULL,
    latency_at     DATETIME        NULL,
    created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_providers_slug_owner (slug, owner_user_id),
    KEY idx_providers_owner (owner_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS models (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    provider_id     BIGINT UNSIGNED NOT NULL,
    model_id        VARCHAR(160)    NOT NULL,
    display_name    VARCHAR(160)    NULL,
    context_window  INT UNSIGNED    NULL,
    supports_stream TINYINT(1)      NOT NULL DEFAULT 1,
    supports_tools  TINYINT(1)      NOT NULL DEFAULT 0,
    supports_vision TINYINT(1)      NOT NULL DEFAULT 0,
    quota_hint      VARCHAR(80)     NULL,
    enabled         TINYINT(1)      NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_provider_model (provider_id, model_id),
    KEY idx_models_provider (provider_id),
    CONSTRAINT fk_models_provider FOREIGN KEY (provider_id)
        REFERENCES providers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_provider_keys (
    id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id        BIGINT UNSIGNED NOT NULL,
    provider_id    BIGINT UNSIGNED NOT NULL,
    label          VARCHAR(100)    NULL,
    key_ciphertext TEXT            NULL,
    key_iv         VARCHAR(64)     NULL,
    key_tag        VARCHAR(64)     NULL,
    enabled        TINYINT(1)      NOT NULL DEFAULT 1,
    health_status  VARCHAR(40)     NULL,
    last_used_at   DATETIME        NULL,
    created_at     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_provider (user_id, provider_id),
    KEY idx_upk_user (user_id),
    KEY idx_upk_provider (provider_id),
    CONSTRAINT fk_upk_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_upk_provider FOREIGN KEY (provider_id)
        REFERENCES providers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cooldowns (
    user_id              BIGINT UNSIGNED NOT NULL,
    provider_id          BIGINT UNSIGNED NOT NULL,
    user_provider_key_id BIGINT UNSIGNED NULL,
    until                DATETIME        NOT NULL,
    reason               VARCHAR(255)    NOT NULL DEFAULT '',
    PRIMARY KEY (user_id, provider_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS provider_quota (
    provider_id         BIGINT UNSIGNED NOT NULL,
    remaining_requests  INT UNSIGNED    NULL,
    remaining_tokens    BIGINT UNSIGNED NULL,
    resets_at           DATETIME        NULL,
    observed_at         DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (provider_id),
    CONSTRAINT fk_pq_provider FOREIGN KEY (provider_id)
        REFERENCES providers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS response_cache (
    cache_key     CHAR(64)     NOT NULL,
    is_stream     TINYINT(1)   NOT NULL DEFAULT 0,
    response_body MEDIUMTEXT   NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at    DATETIME     NOT NULL,
    PRIMARY KEY (cache_key),
    KEY idx_rc_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usage_stats (
    id                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id           BIGINT UNSIGNED NOT NULL,
    provider_id       BIGINT UNSIGNED NOT NULL,
    model_id          VARCHAR(160)    NULL,
    status            SMALLINT        NOT NULL,
    is_stream         TINYINT(1)      NULL,
    prompt_tokens     INT UNSIGNED    NULL,
    completion_tokens INT UNSIGNED    NULL,
    latency_ms        INT UNSIGNED    NULL,
    error             TEXT            NULL,
    created_at        DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_usage_user_created (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usage_totals (
    user_id           BIGINT UNSIGNED NOT NULL,
    provider_id       BIGINT UNSIGNED NOT NULL,
    model_id          VARCHAR(160)    NOT NULL,
    requests          BIGINT UNSIGNED NOT NULL DEFAULT 0,
    failures          BIGINT UNSIGNED NOT NULL DEFAULT 0,
    prompt_tokens     BIGINT UNSIGNED NOT NULL DEFAULT 0,
    completion_tokens BIGINT UNSIGNED NOT NULL DEFAULT 0,
    last_status       SMALLINT        NULL,
    last_used_at      DATETIME        NULL,
    PRIMARY KEY (user_id, provider_id, model_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
