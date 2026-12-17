-- The staff list: one row for each person the admin lists. It holds only what the admin typed.
CREATE TABLE IF NOT EXISTS mod_staff_members (
    member_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    role VARCHAR(60) NOT NULL,
    contact_kind VARCHAR(10) NOT NULL,
    contact VARCHAR(190) NOT NULL,
    sort_order INT UNSIGNED NOT NULL,
    KEY idx_mod_staff_order (sort_order, member_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
