CREATE TABLE IF NOT EXISTS prospects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    category VARCHAR(32) NOT NULL,
    locality VARCHAR(120) NOT NULL,
    distance_km SMALLINT UNSIGNED NULL,
    email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    email_source VARCHAR(500) NOT NULL,
    excluded_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX (category, locality),
    INDEX (distance_km)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prospect_consents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prospect_id BIGINT UNSIGNED NOT NULL,
    decision VARCHAR(12) NOT NULL,
    effective_on DATE NOT NULL,
    evidence VARCHAR(500) NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    recorded_at DATETIME NOT NULL,
    INDEX (prospect_id, id),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prospect_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prospect_id BIGINT UNSIGNED NOT NULL,
    lead_id BIGINT UNSIGNED NULL UNIQUE,
    received_on DATE NOT NULL,
    reference VARCHAR(500) NOT NULL,
    scope VARCHAR(1000) NOT NULL,
    closed_at DATETIME NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    recorded_at DATETIME NOT NULL,
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (lead_id) REFERENCES leads(id),
    FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS correspondence_templates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS correspondence_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    prospect_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED NULL,
    consent_id BIGINT UNSIGNED NULL,
    recipient_name VARCHAR(180) NOT NULL,
    recipient_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    subject VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    scheduled_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    approved_at DATETIME NULL,
    approved_by BIGINT UNSIGNED NULL,
    accepted_at DATETIME NULL,
    confirmed_at DATETIME NULL,
    last_error VARCHAR(255) NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE (batch_key, prospect_id),
    INDEX (status, scheduled_at, id),
    INDEX (prospect_id, id),
    INDEX (request_id, status),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (request_id) REFERENCES prospect_requests(id),
    FOREIGN KEY (consent_id) REFERENCES prospect_consents(id),
    FOREIGN KEY (created_by) REFERENCES admins(id),
    FOREIGN KEY (approved_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prospect_activity (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prospect_id BIGINT UNSIGNED NOT NULL,
    message_id BIGINT UNSIGNED NULL,
    kind VARCHAR(16) NOT NULL,
    body TEXT NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX (prospect_id, id),
    INDEX (message_id, id),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (message_id) REFERENCES correspondence_messages(id),
    FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_id BIGINT UNSIGNED NULL,
    kind VARCHAR(16) NOT NULL,
    result VARCHAR(16) NOT NULL,
    error VARCHAR(255) NULL,
    attempted_at DATETIME NOT NULL,
    INDEX (attempted_at),
    INDEX (message_id, id),
    FOREIGN KEY (message_id) REFERENCES correspondence_messages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS correspondence_control (
    id TINYINT UNSIGNED PRIMARY KEY,
    paused TINYINT UNSIGNED NOT NULL DEFAULT 1,
    pause_reason VARCHAR(255) NOT NULL DEFAULT '',
    hourly_limit SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    daily_limit SMALLINT UNSIGNED NOT NULL DEFAULT 150
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO correspondence_control (id, pause_reason)
VALUES (1, 'Nowa kolejka oczekuje na uruchomienie przez administratora.')
ON DUPLICATE KEY UPDATE id = 1;
