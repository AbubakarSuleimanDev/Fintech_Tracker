-- ============================================================
-- Zawiyyatu Tijaniyya fil Madrasatil Imam Hassan — Seed Data
-- Run AFTER schema.sql.
--
-- v1.1 note: 'contribution.weekly_amount_default' is now ONLY
-- a pre-fill value for the Add Member form. Each member's actual
-- amount is stored in members.weekly_amount (required, min ₦50).
-- ============================================================

SET NAMES utf8mb4;
SET time_zone = '+01:00';  -- Africa/Lagos (WAT, no DST)

-- ------------------------------------------------------------
-- 1. First administrator
-- ------------------------------------------------------------
INSERT INTO administrators
    (username, password_hash, display_name, status, must_change_password)
VALUES
    ('admin',
     '$2y$10$uARTUkBVRp3aS12RBTw8vOeILOF9XauWdpl2/iAQQ248ruI99iDVa',
     'Administrator',
     'active',
     1);

-- ------------------------------------------------------------
-- 2. System settings
-- ------------------------------------------------------------
INSERT INTO system_settings (setting_key, setting_value, updated_by) VALUES
('org.name',                            'Zawiyyatu Tijaniyya fil Madrasatil Imam Hassan', 1),
('org.location',                        'Ajaokuta, Kogi State',   1),
('org.timezone',                        'Africa/Lagos',               1),
('org.collection_day',                  'Sunday',                     1),
('contribution.weekly_amount_default',  '200.00',                     1),
('contribution.excused_enabled',        '1',                          1),
('ranking.consistency_mode',            'longest_streak',             1),
('ranking.period_default',              'current_cycle',              1),
('members.archived_accrues_obligations','1',                          1),
('ui.animations_enabled',               '1',                          1),
('install.completed_at',                NOW(),                        1);

-- ------------------------------------------------------------
-- 3. Cycle 1 — inaugural cycle (43 Sundays, Oct 4 2026 → Jul 31 2027)
-- ------------------------------------------------------------
INSERT INTO cycles
    (name, start_date, end_date, weekly_amount, status, created_by, notes)
VALUES
    ('Cycle 1 · 2026/2027',
     '2026-10-04',
     '2027-07-31',
     200.00,
     'active',
     1,
     'Inaugural contribution cycle. Cycle default ₦200; each member may have their own weekly_amount.');

-- ------------------------------------------------------------
-- 4. Generate 43 contribution weeks for Cycle 1
-- ------------------------------------------------------------
DELIMITER $$
CREATE PROCEDURE seed_cycle1_weeks()
BEGIN
    DECLARE i  INT DEFAULT 1;
    DECLARE sd DATE DEFAULT '2026-10-04';
    WHILE i <= 43 DO
        INSERT INTO contribution_weeks
            (cycle_id, week_number, start_date, end_date, due_date, expected_amount)
        VALUES
            (1, i, sd,
             DATE_ADD(sd, INTERVAL 6 DAY),
             DATE_ADD(sd, INTERVAL 6 DAY),
             200.00);
        SET sd = DATE_ADD(sd, INTERVAL 7 DAY);
        SET i  = i + 1;
    END WHILE;
END$$
DELIMITER ;

CALL seed_cycle1_weeks();
DROP PROCEDURE seed_cycle1_weeks;