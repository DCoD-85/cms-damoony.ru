CREATE TABLE IF NOT EXISTS domain_admins (
    user_id BIGINT UNSIGNED NOT NULL,
    role VARCHAR(32) NOT NULL DEFAULT 'domainadmin',
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (user_id),
    KEY idx_domain_admins_role (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO domain_admins (user_id, role, status, created_at, updated_at)
SELECT id, 'superadmin', 'active', UTC_TIMESTAMP(6), UTC_TIMESTAMP(6)
FROM users
WHERE role = 'admin';
