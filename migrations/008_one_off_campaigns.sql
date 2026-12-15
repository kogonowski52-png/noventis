CREATE TABLE IF NOT EXISTS conversation_campaigns (
    campaign_id BIGINT UNSIGNED PRIMARY KEY,
    weekday_mask TINYINT UNSIGNED NOT NULL,
    offer_scope VARCHAR(1000) NOT NULL,
    FOREIGN KEY (campaign_id) REFERENCES email_campaigns(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversation_campaign_deliveries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT UNSIGNED NOT NULL,
    conversation_id BIGINT UNSIGNED NOT NULL,
    conversation_revision INT UNSIGNED NOT NULL,
    prospect_id BIGINT UNSIGNED NOT NULL,
    recipient_name VARCHAR(180) NOT NULL,
    recipient_email VARCHAR(254) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'selected',
    qualified_at DATETIME NULL,
    attempt_id BIGINT UNSIGNED NULL,
    attempted_at DATETIME NULL,
    accepted_at DATETIME NULL,
    last_error VARCHAR(255) NULL,
    UNIQUE (campaign_id, conversation_id),
    INDEX (campaign_id, status, id),
    INDEX (status, id),
    FOREIGN KEY (campaign_id) REFERENCES conversation_campaigns(campaign_id),
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (attempt_id) REFERENCES mail_attempts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS conversation_campaign_uses (
    prospect_id BIGINT UNSIGNED NOT NULL,
    conversation_on DATE NOT NULL,
    conversation_id BIGINT UNSIGNED NOT NULL UNIQUE,
    delivery_id BIGINT UNSIGNED NOT NULL UNIQUE,
    attempted_at DATETIME NOT NULL,
    PRIMARY KEY (prospect_id, conversation_on),
    FOREIGN KEY (prospect_id) REFERENCES prospects(id),
    FOREIGN KEY (conversation_id) REFERENCES prospect_conversations(id),
    FOREIGN KEY (delivery_id) REFERENCES conversation_campaign_deliveries(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
