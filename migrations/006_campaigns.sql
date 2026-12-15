CREATE TABLE IF NOT EXISTS email_campaigns (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    html TEXT NOT NULL,
    logo TINYINT UNSIGNED NOT NULL,
    audience JSON NOT NULL,
    audience_count INT UNSIGNED NOT NULL DEFAULT 0,
    starts_at DATETIME NOT NULL,
    next_at DATETIME NOT NULL,
    window_start CHAR(5) NOT NULL,
    window_end CHAR(5) NOT NULL,
    interval_minutes TINYINT UNSIGNED NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    pause_reason VARCHAR(255) NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NOT NULL,
    approved_by BIGINT UNSIGNED NULL,
    approved_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    INDEX (status, next_at, id),
    FOREIGN KEY (created_by) REFERENCES admins(id),
    FOREIGN KEY (approved_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS campaign_deliveries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED NOT NULL,
    prospect_id BIGINT UNSIGNED NOT NULL,
    consent_id BIGINT UNSIGNED NOT NULL,
    recipient_name VARCHAR(180) NOT NULL,
    recipient_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    attempt_id BIGINT UNSIGNED NULL,
    attempted_at DATETIME NULL,
    accepted_at DATETIME NULL,
    last_error VARCHAR(255) NULL,
    UNIQUE (campaign_id, recipient_email),
    INDEX (campaign_id, status, id),
    INDEX (status, id),
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (consent_id) REFERENCES prospect_consents(id),
    FOREIGN KEY (attempt_id) REFERENCES mail_attempts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS campaign_tests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED NOT NULL,
    nonce CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
    attempt_id BIGINT UNSIGNED NOT NULL,
    tested_by BIGINT UNSIGNED NOT NULL,
    tested_at DATETIME NOT NULL,
    status VARCHAR(16) NOT NULL,
    last_error VARCHAR(255) NULL,
    INDEX (campaign_id, id),
    INDEX (status, id),
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id),
    FOREIGN KEY (attempt_id) REFERENCES mail_attempts(id),
    FOREIGN KEY (tested_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS imported_prospect_consents (
    prospect_id BIGINT UNSIGNED NOT NULL,
    evidence_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (prospect_id, evidence_key),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mail_scheduler (
    id TINYINT UNSIGNED PRIMARY KEY,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO mail_scheduler (id) VALUES (1) ON DUPLICATE KEY UPDATE id = 1;
