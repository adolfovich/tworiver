-- Read-only. Select the TEST database in phpMyAdmin before running.
SELECT DATABASE() AS selected_database, VERSION() AS server_version;

-- Both duplicate queries must return zero rows.
SELECT user_id, type, COUNT(*) AS quantity
FROM purses GROUP BY user_id, type HAVING COUNT(*) > 1;
SELECT destanation_order_id, COUNT(*) AS quantity
FROM pre_payments WHERE destanation_order_id IS NOT NULL
GROUP BY destanation_order_id HAVING COUNT(*) > 1;

-- Must be zero; investigate existing empty IDs instead of changing them blindly.
SELECT COUNT(*) AS empty_provider_ids
FROM pre_payments WHERE TRIM(destanation_order_id) = '';

-- Save these totals and compare after migration while writes are stopped.
SELECT COUNT(*) AS users_count FROM users;
SELECT type, COUNT(*) AS wallets_count, SUM(balance) AS balance_total
FROM purses GROUP BY type ORDER BY type;
SELECT COUNT(*) AS indications_count FROM Indications;
SELECT COUNT(*) AS orders_count, SUM(amount) AS orders_total FROM pre_payments;

SHOW INDEX FROM purses;
SHOW INDEX FROM pre_payments;
SHOW INDEX FROM counters;
SHOW INDEX FROM users_contracts;
