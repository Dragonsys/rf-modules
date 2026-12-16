-- The lottery's tickets, draws and jackpots.

-- One row for each ticket bought. It waits for a draw while draw_id is empty; after the draw it holds how many
-- numbers matched and what was paid out.
CREATE TABLE IF NOT EXISTS mod_lottery_tickets (
    ticket_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    round_id INT UNSIGNED NOT NULL,
    empire_id INT UNSIGNED NOT NULL,
    numbers VARCHAR(32) NOT NULL,
    price BIGINT NOT NULL,
    bought_at BIGINT NOT NULL,
    draw_id INT UNSIGNED NULL,
    matches TINYINT UNSIGNED NULL,
    prize BIGINT NOT NULL DEFAULT 0,
    KEY idx_mod_lottery_waiting (round_id, draw_id),
    KEY idx_mod_lottery_empire (empire_id, draw_id),
    KEY idx_mod_lottery_draw (draw_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row for each draw. A round has one draw for each of its days, which the unique key enforces.
CREATE TABLE IF NOT EXISTS mod_lottery_draws (
    draw_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    round_id INT UNSIGNED NOT NULL,
    day INT UNSIGNED NOT NULL,
    numbers VARCHAR(32) NOT NULL,
    tickets INT UNSIGNED NOT NULL,
    winners INT UNSIGNED NOT NULL DEFAULT 0,
    jackpot_before BIGINT NOT NULL,
    jackpot_after BIGINT NOT NULL,
    drawn_at BIGINT NOT NULL,
    UNIQUE KEY uq_mod_lottery_day (round_id, day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- The jackpot of each round, and the resource it is paid in (the one the ruleset named when the first ticket was bought).
CREATE TABLE IF NOT EXISTS mod_lottery_jackpots (
    round_id INT UNSIGNED NOT NULL PRIMARY KEY,
    amount BIGINT NOT NULL,
    resource VARCHAR(32) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
