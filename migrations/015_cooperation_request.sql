-- Локальные заявки на сотрудничество: по одной таблице на алиас.
-- Заявка остаётся у алиаса, глобальная users только ссылка.

CREATE TABLE IF NOT EXISTS developer_cooperation_request (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED DEFAULT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    email VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    choice VARCHAR(16) NOT NULL DEFAULT 'other',
    status VARCHAR(16) NOT NULL DEFAULT 'new',
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_developer_coop_status (status, created_at),
    KEY idx_developer_coop_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS persona_cooperation_request LIKE developer_cooperation_request;
