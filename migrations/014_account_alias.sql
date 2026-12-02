-- Локальные расширения аккаунта: по одной таблице на алиас (кроме www).
-- Одна БД домена, локальные таблицы отделены префиксом алиаса.

CREATE TABLE IF NOT EXISTS docs_account_alias (
    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    plan VARCHAR(16) NOT NULL DEFAULT 'trial',
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    trial_started_at DATETIME(6) NULL,
    trial_ends_at DATETIME(6) NULL,
    subscription_started_at DATETIME(6) NULL,
    subscription_ends_at DATETIME(6) NULL,
    source VARCHAR(16) NOT NULL DEFAULT 'trial',
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    KEY idx_docs_account_alias_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS persona_account_alias LIKE docs_account_alias;
CREATE TABLE IF NOT EXISTS developer_account_alias LIKE docs_account_alias;
CREATE TABLE IF NOT EXISTS news_account_alias LIKE docs_account_alias;
CREATE TABLE IF NOT EXISTS api_account_alias LIKE docs_account_alias;
