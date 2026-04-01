-- Jalankan script ini di phpMyAdmin atau MySQL CLI
-- untuk membuat database dan tabel tracking

CREATE DATABASE IF NOT EXISTS satudata_tracking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE satudata_tracking;

CREATE TABLE IF NOT EXISTS dataset_stats (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dataset_id    VARCHAR(255) NOT NULL UNIQUE,
    dataset_title TEXT,
    views         INT UNSIGNED NOT NULL DEFAULT 0,
    downloads     INT UNSIGNED NOT NULL DEFAULT 0,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_views     (views DESC),
    INDEX idx_downloads (downloads DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
