CREATE TABLE IF NOT EXISTS item_comments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    author_name_snapshot VARCHAR(120) NOT NULL,
    body TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    moderated_at DATETIME NULL,
    moderated_by BIGINT UNSIGNED NULL,
    INDEX idx_item_comments_public (item_id, status, created_at),
    INDEX idx_item_comments_moderation (status, created_at),
    CONSTRAINT chk_item_comments_status CHECK (status IN ('pending', 'approved', 'rejected')),
    CONSTRAINT fk_item_comments_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    CONSTRAINT fk_item_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_item_comments_moderator FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
