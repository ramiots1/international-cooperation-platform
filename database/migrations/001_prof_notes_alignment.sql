-- Migration 001: alignment with the professor's notes (Phase B).
-- Run it ONCE on a TDW database imported from the previous version of schema.sql + seed.sql.
-- (Simplest alternative: re-import database/schema.sql then database/seed.sql, which already contain all of this.)

USE TDW;
SET NAMES utf8mb4;

-- 1. Role codes in the professor's vocabulary.
UPDATE roles SET code = 'porteur',      label = 'Project holder (researcher)' WHERE code = 'holder';
UPDATE roles SET code = 'institution',  label = 'Institution'                 WHERE code = 'manager';
UPDATE roles SET code = 'gestionnaire', label = 'Gestionnaire (Ministry)'     WHERE code = 'ministry';

-- 2. Institutions: verified by the gestionnaire; configurable account validation.
--    Project-level validation (validation_mode) is dropped.
ALTER TABLE institutions
    ADD COLUMN verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending' AFTER region_id,
    ADD COLUMN verified_by INT UNSIGNED NULL AFTER verification_status,
    ADD COLUMN verified_at DATETIME NULL AFTER verified_by,
    ADD COLUMN requires_account_validation TINYINT(1) NOT NULL DEFAULT 1 AFTER verified_at;
-- Institutions that already exist were created by the administrator: they are trusted.
UPDATE institutions SET verification_status = 'verified', verified_at = NOW();
ALTER TABLE institutions
    DROP COLUMN validation_mode,
    ADD KEY idx_institutions_verification (verification_status),
    ADD CONSTRAINT fk_institutions_verified_by FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT;

-- 3. Users: one account_status replaces approval_status + is_active.
ALTER TABLE users
    ADD COLUMN account_status ENUM('pending','active','rejected','disabled') NOT NULL DEFAULT 'pending' AFTER institution_id;
UPDATE users SET account_status = CASE
    WHEN approval_status = 'pending'  THEN 'pending'
    WHEN approval_status = 'rejected' THEN 'rejected'
    WHEN is_active = 1                THEN 'active'
    ELSE 'disabled'
END;
-- The new index is added first: the foreign key on institution_id always needs one.
ALTER TABLE users ADD KEY idx_users_institution_status (institution_id, account_status);
ALTER TABLE users
    DROP INDEX idx_users_approval,
    DROP COLUMN approval_status,
    DROP COLUMN is_active;

-- 4. Public email domains refused at registration.
CREATE TABLE blocked_email_domains (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    domain VARCHAR(100) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blocked_email_domains_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
INSERT INTO blocked_email_domains (domain) VALUES
('gmail.com'), ('googlemail.com'), ('yahoo.com'), ('yahoo.fr'), ('ymail.com'), ('hotmail.com'),
('hotmail.fr'), ('outlook.com'), ('outlook.fr'), ('live.com'), ('msn.com'), ('icloud.com'),
('aol.com'), ('gmx.com'), ('protonmail.com'), ('proton.me'), ('mail.ru'), ('yandex.com');

-- 5. Projects: origin + "the institution has seen it"; project-level validation dropped.
ALTER TABLE projects
    DROP FOREIGN KEY fk_projects_validated_by;
ALTER TABLE projects
    DROP COLUMN validation_status,
    DROP COLUMN validated_by,
    DROP COLUMN validated_at,
    DROP COLUMN validation_comment,
    ADD COLUMN origin ENUM('porteur','institution') NOT NULL DEFAULT 'porteur' AFTER decision_date,
    ADD COLUMN institution_acknowledged_at DATETIME NULL AFTER origin;
-- Existing projects are considered already seen by their institution.
UPDATE projects SET institution_acknowledged_at = created_at;

-- 6. A refusal straight from 'submitted' must be able to store that stage.
ALTER TABLE project_failures
    MODIFY stage_at_failure ENUM('intention','draft','preparation','submitted','evaluation') NOT NULL;

-- 7. Demo accounts renamed to the professor's vocabulary (passwords = usernames).
UPDATE users SET username = 'institution', email = 'cooperation@usthb.dz',
       password_hash = '$2y$12$WGK4hOLFssh3GHjT8j/AT.FlMgQU0L2LRK/PZY1.i2gmpMfGOP0oy' WHERE username = 'manager';
UPDATE users SET username = 'gestionnaire',
       password_hash = '$2y$12$RZ3ZOYLBgQ8nfzd5ykl0g.Pmy3AxgAvVyxSXnvkgp6KXaY0l.y876' WHERE username = 'ministry';
UPDATE users SET username = 'oran1', email = 'cooperation@univ-oran1.dz',
       password_hash = '$2y$12$WGK4hOLFssh3GHjT8j/AT.FlMgQU0L2LRK/PZY1.i2gmpMfGOP0oy' WHERE username = 'm.oran';
UPDATE users SET email = 'user@usthb.dz' WHERE username = 'user';
