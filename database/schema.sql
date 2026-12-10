-- ============================================================
-- Daairatul Ushaq Harazimi — Contribution Management Platform
-- Schema v1.1 (Stage 0 + per-member weekly amounts)
-- MySQL 5.6.5+ / MariaDB 10.2+ (XAMPP default)
-- Charset: utf8mb4  |  Engine: InnoDB
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. administrators
-- ------------------------------------------------------------
CREATE TABLE administrators (
    id                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username                  VARCHAR(64)  NOT NULL UNIQUE,
    password_hash             VARCHAR(255) NOT NULL,
    display_name              VARCHAR(128) NOT NULL,
    status                    ENUM('active','disabled') NOT NULL DEFAULT 'active',
    must_change_password      TINYINT(1)   NOT NULL DEFAULT 1,
    last_login_at             DATETIME     NULL,
    failed_login_count        INT UNSIGNED NOT NULL DEFAULT 0,
    failed_login_window_start DATETIME     NULL,
    created_at                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                           ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. members
-- v1.1: weekly_amount is REQUIRED. Admin sets it at registration.
-- Minimum enforced at app + DB level (₦50).
-- ------------------------------------------------------------
CREATE TABLE members (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(180) NOT NULL,
    profile_photo VARCHAR(255) NULL,
    joined_at     DATE         NOT NULL,
    weekly_amount DECIMAL(12,2) NOT NULL DEFAULT 200.00,
    archived_at   DATETIME     NULL,
    status        ENUM('active','archived') NOT NULL DEFAULT 'active',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_members_status (status),
    INDEX idx_members_joined (joined_at),
    INDEX idx_members_name   (full_name),
    CONSTRAINT chk_members_weekly_amount CHECK (weekly_amount >= 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. cycles
-- weekly_amount here is the CYCLE DEFAULT (used as pre-fill
-- for new members and as the fallback expected amount).
-- ------------------------------------------------------------
CREATE TABLE cycles (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(128) NOT NULL,
    start_date    DATE         NOT NULL,
    end_date      DATE         NOT NULL,
    weekly_amount DECIMAL(12,2) NOT NULL,
    status        ENUM('active','closed','reset') NOT NULL DEFAULT 'active',
    closed_at     DATETIME     NULL,
    closed_by     INT UNSIGNED NULL,
    reset_at      DATETIME     NULL,
    reset_by      INT UNSIGNED NULL,
    created_by    INT UNSIGNED NULL,
    notes         TEXT         NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_cycles_status (status),
    INDEX idx_cycles_dates  (start_date, end_date),
    CONSTRAINT fk_cycles_closed_by  FOREIGN KEY (closed_by)  REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT fk_cycles_reset_by   FOREIGN KEY (reset_by)   REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT fk_cycles_created_by FOREIGN KEY (created_by) REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT chk_cycles_dates  CHECK (end_date >= start_date),
    CONSTRAINT chk_cycles_amount CHECK (weekly_amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. contribution_weeks
-- expected_amount here is the CYCLE DEFAULT for that week.
-- The member-specific expected is resolved in calculations.php
-- (member.weekly_amount, or the allocation snapshot when set).
-- ------------------------------------------------------------
CREATE TABLE contribution_weeks (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cycle_id        INT UNSIGNED NOT NULL,
    week_number     INT UNSIGNED NOT NULL,
    start_date      DATE         NOT NULL,
    end_date        DATE         NOT NULL,
    due_date        DATE         NOT NULL,
    expected_amount DECIMAL(12,2) NOT NULL,
    is_reset        TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_weeks_cycle_weeknum (cycle_id, week_number),
    UNIQUE KEY uq_weeks_cycle_start   (cycle_id, start_date),
    INDEX idx_weeks_cycle_reset (cycle_id, is_reset),
    INDEX idx_weeks_dates       (start_date, end_date),
    CONSTRAINT fk_weeks_cycle FOREIGN KEY (cycle_id) REFERENCES cycles(id) ON DELETE RESTRICT,
    CONSTRAINT chk_weeks_dates  CHECK (end_date >= start_date),
    CONSTRAINT chk_weeks_due    CHECK (due_date >= start_date AND due_date <= end_date),
    CONSTRAINT chk_weeks_amount CHECK (expected_amount >= 0),
    CONSTRAINT chk_weeks_num    CHECK (week_number > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. payment_transactions
-- ------------------------------------------------------------
CREATE TABLE payment_transactions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cycle_id        INT UNSIGNED NOT NULL,
    member_id       INT UNSIGNED NOT NULL,
    amount_received DECIMAL(12,2) NOT NULL,
    payment_date    DATE         NOT NULL,
    reference       VARCHAR(128) NULL,
    status          ENUM('valid','reversed') NOT NULL DEFAULT 'valid',
    reversed_by     INT UNSIGNED NULL,
    reversed_at     DATETIME     NULL,
    reversal_reason TEXT         NULL,
    recorded_by     INT UNSIGNED NOT NULL,
    is_reset        TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                 ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pt_cycle_member (cycle_id, member_id),
    INDEX idx_pt_member_date  (member_id, payment_date),
    INDEX idx_pt_status       (status),
    INDEX idx_pt_cycle_reset  (cycle_id, is_reset),
    CONSTRAINT fk_pt_cycle       FOREIGN KEY (cycle_id)   REFERENCES cycles(id)         ON DELETE RESTRICT,
    CONSTRAINT fk_pt_member      FOREIGN KEY (member_id)  REFERENCES members(id)        ON DELETE RESTRICT,
    CONSTRAINT fk_pt_recorded_by FOREIGN KEY (recorded_by) REFERENCES administrators(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pt_reversed_by FOREIGN KEY (reversed_by) REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT chk_pt_amount CHECK (amount_received > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. payment_allocations
-- v1.1: expected_amount_at_allocation is the member's weekly
-- amount SNAPSHOT at the time this allocation was created.
-- It is what the matrix / reversals / history read from, so
-- that a later edit to members.weekly_amount (Prospective mode)
-- does not rewrite what past payments were measured against.
-- ------------------------------------------------------------
CREATE TABLE payment_allocations (
    id                          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payment_transaction_id      INT UNSIGNED NOT NULL,
    member_id                   INT UNSIGNED NOT NULL,
    contribution_week_id        INT UNSIGNED NOT NULL,
    allocated_amount            DECIMAL(12,2) NOT NULL,
    expected_amount_at_allocation DECIMAL(12,2) NULL,
    is_reset                    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at                  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_alloc_tx_week (payment_transaction_id, contribution_week_id),
    INDEX idx_alloc_member_week (member_id, contribution_week_id),
    INDEX idx_alloc_week        (contribution_week_id),
    CONSTRAINT fk_alloc_tx     FOREIGN KEY (payment_transaction_id) REFERENCES payment_transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_alloc_member FOREIGN KEY (member_id)              REFERENCES members(id)               ON DELETE RESTRICT,
    CONSTRAINT fk_alloc_week   FOREIGN KEY (contribution_week_id)   REFERENCES contribution_weeks(id)    ON DELETE RESTRICT,
    CONSTRAINT chk_alloc_amount CHECK (allocated_amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. week_exceptions (unchanged)
-- ------------------------------------------------------------
CREATE TABLE week_exceptions (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cycle_id             INT UNSIGNED NOT NULL,
    member_id            INT UNSIGNED NOT NULL,
    contribution_week_id INT UNSIGNED NOT NULL,
    reason               VARCHAR(255) NOT NULL,
    created_by           INT UNSIGNED NOT NULL,
    is_reset             TINYINT(1)   NOT NULL DEFAULT 0,
    created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_exc_member_week (member_id, contribution_week_id),
    INDEX idx_exc_cycle (cycle_id),
    CONSTRAINT fk_exc_cycle      FOREIGN KEY (cycle_id)             REFERENCES cycles(id)              ON DELETE RESTRICT,
    CONSTRAINT fk_exc_member     FOREIGN KEY (member_id)            REFERENCES members(id)             ON DELETE RESTRICT,
    CONSTRAINT fk_exc_week       FOREIGN KEY (contribution_week_id) REFERENCES contribution_weeks(id)  ON DELETE RESTRICT,
    CONSTRAINT fk_exc_created_by FOREIGN KEY (created_by)           REFERENCES administrators(id)      ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. system_settings (unchanged)
-- ------------------------------------------------------------
CREATE TABLE system_settings (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key   VARCHAR(128) NOT NULL UNIQUE,
    setting_value TEXT         NOT NULL,
    updated_by    INT UNSIGNED NULL,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ss_updated_by FOREIGN KEY (updated_by) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9. audit_logs (unchanged)
-- ------------------------------------------------------------
CREATE TABLE audit_logs (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    administrator_id INT UNSIGNED NULL,
    action           VARCHAR(64)  NOT NULL,
    entity_type      VARCHAR(64)  NOT NULL,
    entity_id        INT UNSIGNED NULL,
    description      TEXT         NULL,
    ip_address       VARCHAR(45)  NULL,
    user_agent       VARCHAR(255) NULL,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_entity  (entity_type, entity_id),
    INDEX idx_audit_admin   (administrator_id),
    INDEX idx_audit_created (created_at),
    CONSTRAINT fk_audit_admin FOREIGN KEY (administrator_id) REFERENCES administrators(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10. member_amount_history (NEW v1.1)
-- Records every change to members.weekly_amount.
-- mode = 'prospective' (past weeks keep old amount) or
--        'retroactive' (past weeks recalculated).
-- ------------------------------------------------------------
CREATE TABLE member_amount_history (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_id       INT UNSIGNED NOT NULL,
    old_amount      DECIMAL(12,2) NULL,
    new_amount      DECIMAL(12,2) NOT NULL,
    mode            ENUM('prospective','retroactive') NOT NULL,
    effective_date  DATE         NOT NULL,
    changed_by      INT UNSIGNED NULL,
    changed_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes           VARCHAR(255) NULL,
    INDEX idx_mah_member (member_id, changed_at),
    INDEX idx_mah_date   (effective_date),
    CONSTRAINT fk_mah_member     FOREIGN KEY (member_id)  REFERENCES members(id)         ON DELETE CASCADE,
    CONSTRAINT fk_mah_changed_by FOREIGN KEY (changed_by) REFERENCES administrators(id) ON DELETE SET NULL,
    CONSTRAINT chk_mah_new_amount CHECK (new_amount >= 50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;