-- The moneylender's accounts, its ledger and the last day it saw.

-- One row for each empire that has borrowed or used the vault. owed is the loan with its interest (0 for none); due_at is
-- when the loan falls due while owed is above 0; interest_day is the round day whose daily run last added interest;
-- banned_until is when the empire may borrow again after a collection. vault is what the empire keeps in its vault, out
-- of the empire itself, so attacks and thieves cannot reach it.
CREATE TABLE IF NOT EXISTS mod_moneylender_accounts (
    empire_id INT UNSIGNED NOT NULL PRIMARY KEY,
    round_id INT UNSIGNED NOT NULL,
    owed BIGINT NOT NULL DEFAULT 0,
    due_at BIGINT NULL,
    interest_day INT UNSIGNED NOT NULL DEFAULT 0,
    banned_until BIGINT NOT NULL DEFAULT 0,
    vault BIGINT NOT NULL DEFAULT 0,
    KEY idx_mod_moneylender_owing (round_id, owed)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- What happened to an account, newest last: a loan, a repayment, a day's interest, a collection, a deposit (with its
-- fee) and a withdrawal. owed_after and vault_after are the balances once it was done.
CREATE TABLE IF NOT EXISTS mod_moneylender_ledger (
    ledger_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    round_id INT UNSIGNED NOT NULL,
    empire_id INT UNSIGNED NOT NULL,
    kind VARCHAR(16) NOT NULL,
    amount BIGINT NOT NULL,
    fee BIGINT NOT NULL DEFAULT 0,
    owed_after BIGINT NOT NULL,
    vault_after BIGINT NOT NULL,
    at BIGINT NOT NULL,
    KEY idx_mod_moneylender_empire (empire_id, ledger_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The round day of the latest daily run the module saw, so a loan opened since then first pays interest at the next run.
CREATE TABLE IF NOT EXISTS mod_moneylender_days (
    round_id INT UNSIGNED NOT NULL PRIMARY KEY,
    last_day INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
