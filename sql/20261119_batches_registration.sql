CREATE TABLE IF NOT EXISTS import_mutex (
    id INT NOT NULL PRIMARY KEY
) ENGINE=InnoDB;
INSERT IGNORE INTO import_mutex (id) VALUES (1);
CREATE TABLE IF NOT EXISTS indication_batches (
    batch_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    source VARCHAR(32) NOT NULL,
    result_json TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_registration_slots (
    slot_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    order_id INT NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_registrations (
    order_id INT NOT NULL PRIMARY KEY,
    state VARCHAR(16) NOT NULL,
    request_json TEXT NOT NULL,
    form_url TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS payment_request_keys (
    request_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    order_id INT NOT NULL
) ENGINE=InnoDB;
