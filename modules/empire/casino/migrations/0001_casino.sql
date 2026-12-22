-- The casino's games.

-- One row for each game a player starts. A game that is still being played has no `back` yet; once it is over, `back` is
-- what the house paid out (0 for a loss), and `shown` tells in words how it went. While a game is open, `shown` is what
-- is on the table and `moves` lists what the player may do next, comma separated. Anything the player must not see (the
-- house's hidden dice, the cards still in the deck) is kept apart, in the module's state through the host.
CREATE TABLE IF NOT EXISTS mod_casino_games (
    game_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    round_id INT UNSIGNED NOT NULL,
    empire_id INT UNSIGNED NOT NULL,
    game VARCHAR(16) NOT NULL,
    stake BIGINT NOT NULL,
    back BIGINT NULL,
    shown VARCHAR(1000) NOT NULL DEFAULT '',
    moves VARCHAR(40) NOT NULL DEFAULT '',
    started_at BIGINT NOT NULL,
    finished_at BIGINT NULL,
    KEY idx_mod_casino_empire (empire_id, game_id),
    KEY idx_mod_casino_round (round_id, game)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
