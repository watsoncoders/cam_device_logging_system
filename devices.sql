CREATE TABLE IF NOT EXISTS snapshot_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    snapshot_id VARCHAR(32) NOT NULL,
    user_numeric_id BIGINT UNSIGNED NOT NULL,            -- מזהה משתמש מספרי (זמן הכניסה הראשונה)
    folder_name VARCHAR(100) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    image_url VARCHAR(255) NOT NULL,                     -- כתובת יחסית/מלאה של התמונה
    device_type VARCHAR(20) NOT NULL,                    -- mobile / tablet / desktop
    latitude DECIMAL(10,7) NULL,
    longitude DECIMAL(10,7) NULL,
    accuracy FLOAT NULL,
    country_code VARCHAR(2) NULL,
    country_name VARCHAR(100) NULL,
    ip VARCHAR(45) NULL,
    user_agent TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_time (user_numeric_id, created_at),
    INDEX idx_ip_time (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS tracked_users (
    user_numeric_id BIGINT UNSIGNED PRIMARY KEY,
    first_seen DATETIME NOT NULL,
    last_seen DATETIME NOT NULL,
    last_latitude DECIMAL(10,7) NULL,
    last_longitude DECIMAL(10,7) NULL,
    last_accuracy FLOAT NULL,
    last_device_type VARCHAR(20) NOT NULL,
    last_ip VARCHAR(45) NULL,
    last_country_code VARCHAR(2) NULL,
    last_country_name VARCHAR(100) NULL,
    consent_given TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS snapshot_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_numeric_id BIGINT UNSIGNED NOT NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME NULL,
    status ENUM('pending','processed','failed') NOT NULL DEFAULT 'pending',
    admin_id INT UNSIGNED NULL,
    INDEX idx_user_status (user_numeric_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
