-- ONLY for the unchanged schema exported in u3469771_test.sql on 2026-11-28.
-- Stop writes, back up, and pass 01_precheck.sql first.
-- Run statements individually. DDL commits implicitly. Do not rerun completed statements.
ALTER TABLE purses ADD UNIQUE KEY uq_purses_user_type (user_id, type);
ALTER TABLE pre_payments ADD UNIQUE KEY uq_pre_payments_provider (destanation_order_id);
ALTER TABLE counters ADD INDEX idx_counters_user_dismantling (user_id, dismantling_date, contract_id);
ALTER TABLE counters ADD INDEX idx_counters_contract_dismantling (contract_id, dismantling_date);
ALTER TABLE users_contracts ADD INDEX idx_contracts_user_end (`user`, date_end);
