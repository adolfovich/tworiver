-- Run once before deploying password_hash authentication. Existing hashes are preserved.
ALTER TABLE users MODIFY COLUMN pass VARCHAR(255) NOT NULL;
