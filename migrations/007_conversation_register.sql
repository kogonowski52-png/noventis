CREATE TABLE IF NOT EXISTS prospect_conversations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prospect_id BIGINT UNSIGNED NOT NULL,
    conversation_on DATE NOT NULL,
    declared_status VARCHAR(160) NOT NULL,
    contact_person VARCHAR(255) NOT NULL,
    declared_scope VARCHAR(1000) NOT NULL,
    notes TEXT NOT NULL,
    review_state VARCHAR(16) NOT NULL DEFAULT 'pending',
    verified_scope VARCHAR(1000) NULL,
    review_evidence VARCHAR(1000) NULL,
    reviewed_by BIGINT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    marketing_consent_id BIGINT UNSIGNED NULL,
    imported_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    revision INT UNSIGNED NOT NULL DEFAULT 1,
    INDEX (prospect_id, conversation_on, id),
    INDEX (review_state, conversation_on, id),
    INDEX (conversation_on, id),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (reviewed_by) REFERENCES admins(id),
    FOREIGN KEY (marketing_consent_id) REFERENCES prospect_consents(id),
    FOREIGN KEY (imported_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prospect_conversation_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    event VARCHAR(16) NOT NULL,
    snapshot TEXT NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX (conversation_id, id),
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id),
    FOREIGN KEY (admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prospect_conversation_keys (
    fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversation_consent_resets (
    consent_id BIGINT UNSIGNED PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    FOREIGN KEY (consent_id) REFERENCES prospect_consents(id),
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversation_offer_messages (
    message_id BIGINT UNSIGNED PRIMARY KEY,
    conversation_id BIGINT UNSIGNED NOT NULL,
    approved_revision INT UNSIGNED NULL,
    INDEX (conversation_id, message_id),
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id),
    FOREIGN KEY (message_id) REFERENCES correspondence_messages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversation_offer_uses (
    prospect_id BIGINT UNSIGNED NOT NULL,
    conversation_on DATE NOT NULL,
    conversation_id BIGINT UNSIGNED NOT NULL UNIQUE,
    message_id BIGINT UNSIGNED NOT NULL UNIQUE,
    attempted_at DATETIME NOT NULL,
    PRIMARY KEY (prospect_id, conversation_on),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id),
    FOREIGN KEY (message_id) REFERENCES correspondence_messages(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
