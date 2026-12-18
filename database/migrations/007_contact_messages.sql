CREATE TABLE IF NOT EXISTS contact_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    author_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NULL,
    body TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    handled_at DATETIME NULL,
    handled_by BIGINT UNSIGNED NULL,
    INDEX idx_contact_messages_status (status, created_at),
    INDEX idx_contact_messages_created (created_at),
    CONSTRAINT chk_contact_messages_status CHECK (status IN ('pending', 'read', 'rejected')),
    CONSTRAINT fk_contact_messages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_contact_messages_handler FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
