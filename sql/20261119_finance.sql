-- Precondition: financial tables use InnoDB; no duplicate (user_id, type) wallets.
ALTER TABLE purses ADD UNIQUE KEY uq_purses_user_type (user_id, type);
-- Verified: no duplicate/empty provider IDs. Pending orders use NULL.
ALTER TABLE pre_payments ADD UNIQUE KEY uq_pre_payments_provider (destanation_order_id);
CREATE TABLE financial_commands (
    command_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    fingerprint CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    completed TINYINT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
