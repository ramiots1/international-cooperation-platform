-- ARCO (TDW 2026-2027) : schema (import this file first, then seed.sql)
-- Every table is InnoDB, utf8mb4 / utf8mb4_bin. utf8mb4_bin is case-sensitive:
-- use LOWER(col) LIKE LOWER(?) for searches, and store usernames/emails in lower case.

CREATE DATABASE IF NOT EXISTS TDW CHARACTER SET utf8mb4 COLLATE utf8mb4_bin;
USE TDW;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS blocked_email_domains, audit_log, site_contents, project_evaluations, project_documents,
    project_partners, partners, project_support_needs, support_need_types, project_failures,
    failure_reasons, project_status_history, projects, countries, calls, programmes,
    project_types, users, institutions, regions, roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------- reference tables

CREATE TABLE roles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    label VARCHAR(60) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE regions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_regions_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE institutions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(190) NOT NULL,
    acronym VARCHAR(20) NOT NULL,
    type ENUM('university','school','research_centre') NOT NULL DEFAULT 'university',
    wilaya VARCHAR(60) NULL,
    region_id INT UNSIGNED NOT NULL,
    -- A self-registered institution waits for the gestionnaire (ministry) to verify it.
    verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    verified_by INT UNSIGNED NULL,  -- FK added after the users table (the two tables point to each other)
    verified_at DATETIME NULL,
    -- 1 = new researcher accounts wait for the institution's approval; 0 = they are active at once.
    requires_account_validation TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_institutions_acronym (acronym),
    KEY idx_institutions_verification (verification_status),
    CONSTRAINT fk_institutions_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    institution_id INT UNSIGNED NULL,
    -- One state per account. Only 'active' can log in.
    --   pending  = waiting for its institution (porteur) or for the gestionnaire (institution account)
    --   rejected = registration refused; disabled = switched off by the admin
    account_status ENUM('pending','active','rejected','disabled') NOT NULL DEFAULT 'pending',
    approved_by INT UNSIGNED NULL,  -- who approved or rejected the registration
    approved_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_institution_status (institution_id, account_status),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON DELETE RESTRICT,
    CONSTRAINT fk_users_institution FOREIGN KEY (institution_id) REFERENCES institutions (id) ON DELETE RESTRICT,
    CONSTRAINT fk_users_approved_by FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

ALTER TABLE institutions
    ADD CONSTRAINT fk_institutions_verified_by FOREIGN KEY (verified_by) REFERENCES users (id) ON DELETE RESTRICT;

-- Public email providers refused at registration (only institutional emails are accepted).
CREATE TABLE blocked_email_domains (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    domain VARCHAR(100) NOT NULL,  -- lower case, without '@'
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_blocked_email_domains_domain (domain)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE project_types (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    name VARCHAR(80) NOT NULL,
    budget_rule ENUM('none','optional','required') NOT NULL DEFAULT 'optional',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_project_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE programmes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    acronym VARCHAR(40) NOT NULL,
    name VARCHAR(190) NOT NULL,
    funder VARCHAR(150) NULL,
    scope ENUM('national','international') NOT NULL DEFAULT 'international',
    website VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_programmes_acronym (acronym)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE calls (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    programme_id INT UNSIGNED NOT NULL,
    title VARCHAR(190) NOT NULL,
    year SMALLINT UNSIGNED NOT NULL,
    open_date DATE NULL,
    close_date DATE NULL,
    result_date DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_calls_programme_title (programme_id, title),
    KEY idx_calls_close_date (close_date),
    CONSTRAINT fk_calls_programme FOREIGN KEY (programme_id) REFERENCES programmes (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE countries (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    iso2 CHAR(2) NOT NULL,
    name_fr VARCHAR(100) NOT NULL,
    name_en VARCHAR(100) NOT NULL,
    continent ENUM('Africa','Europe','Asia','North America','South America','Oceania') NOT NULL,
    lat DECIMAL(9,6) NULL,
    lng DECIMAL(9,6) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_countries_iso2 (iso2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE failure_reasons (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    label VARCHAR(150) NOT NULL,
    category ENUM('eligibility','partners','deadline','budget','scientific_quality','evaluation_criteria','other') NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_failure_reasons_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE support_need_types (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    label VARCHAR(120) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_support_need_types_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------- projects

CREATE TABLE projects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference VARCHAR(20) NULL,  -- P-<year>-<id>, filled right after the INSERT (needs the id)
    title VARCHAR(255) NOT NULL,
    summary TEXT NULL,
    project_type_id INT UNSIGNED NOT NULL,
    scope ENUM('national','international') NULL,
    institution_id INT UNSIGNED NOT NULL,
    holder_id INT UNSIGNED NULL,
    holder_name VARCHAR(160) NULL,
    holder_email VARCHAR(150) NULL,
    programme_id INT UNSIGNED NULL,
    call_id INT UNSIGNED NULL,
    status ENUM('intention','draft','preparation','submitted','evaluation','accepted','refused','abandoned') NOT NULL,
    estimated_budget DECIMAL(12,2) NULL,
    currency CHAR(3) NULL,
    submission_date DATE NULL,
    external_reference VARCHAR(120) NULL,
    decision_date DATE NULL,
    -- 'porteur' = recorded by the researcher; 'institution' = created by the institution and assigned to a holder.
    origin ENUM('porteur','institution') NOT NULL DEFAULT 'porteur',
    -- NULL = the institution has not yet seen this project declared in its name.
    institution_acknowledged_at DATETIME NULL,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    archived_at DATETIME NULL,
    archived_by INT UNSIGNED NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_projects_reference (reference),
    KEY idx_projects_status (status),
    KEY idx_projects_institution_status (institution_id, status),
    KEY idx_projects_call (call_id),
    KEY idx_projects_archived (is_archived),
    CONSTRAINT chk_projects_budget CHECK (estimated_budget IS NULL OR estimated_budget >= 0),
    CONSTRAINT chk_projects_holder CHECK (holder_id IS NOT NULL OR holder_name IS NOT NULL),
    CONSTRAINT fk_projects_type FOREIGN KEY (project_type_id) REFERENCES project_types (id) ON DELETE RESTRICT,
    CONSTRAINT fk_projects_institution FOREIGN KEY (institution_id) REFERENCES institutions (id) ON DELETE RESTRICT,
    CONSTRAINT fk_projects_holder FOREIGN KEY (holder_id) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_projects_programme FOREIGN KEY (programme_id) REFERENCES programmes (id) ON DELETE RESTRICT,
    CONSTRAINT fk_projects_call FOREIGN KEY (call_id) REFERENCES calls (id) ON DELETE RESTRICT,
    CONSTRAINT fk_projects_archived_by FOREIGN KEY (archived_by) REFERENCES users (id) ON DELETE RESTRICT,
    CONSTRAINT fk_projects_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE project_status_history (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    from_status ENUM('intention','draft','preparation','submitted','evaluation','accepted','refused','abandoned') NULL,
    to_status ENUM('intention','draft','preparation','submitted','evaluation','accepted','refused','abandoned') NOT NULL,
    changed_by INT UNSIGNED NOT NULL,
    on_behalf TINYINT(1) NOT NULL DEFAULT 0,
    comment VARCHAR(255) NULL,
    changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_project_date (project_id, changed_at),
    KEY idx_history_to_status (to_status),
    CONSTRAINT fk_history_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE project_failures (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    failure_reason_id INT UNSIGNED NOT NULL,
    -- Status the project had when it failed: intention = idea never realised,
    -- draft/preparation = never submitted, submitted/evaluation = refused by the funder.
    stage_at_failure ENUM('intention','draft','preparation','submitted','evaluation') NOT NULL,
    comment VARCHAR(255) NULL,
    recorded_by INT UNSIGNED NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_failures (project_id, failure_reason_id, stage_at_failure),
    CONSTRAINT fk_failures_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_failures_reason FOREIGN KEY (failure_reason_id) REFERENCES failure_reasons (id) ON DELETE RESTRICT,
    CONSTRAINT fk_failures_user FOREIGN KEY (recorded_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE project_support_needs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    support_need_type_id INT UNSIGNED NOT NULL,
    comment VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,  -- unticking a need deactivates it (no DELETE allowed)
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    handled_by INT UNSIGNED NULL,
    handled_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_support_needs (project_id, support_need_type_id),
    CONSTRAINT fk_needs_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_needs_type FOREIGN KEY (support_need_type_id) REFERENCES support_need_types (id) ON DELETE RESTRICT,
    CONSTRAINT fk_needs_handled_by FOREIGN KEY (handled_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------- partners

CREATE TABLE partners (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(190) NOT NULL,
    name_normalized VARCHAR(190) NOT NULL,
    country_id INT UNSIGNED NOT NULL,
    city VARCHAR(100) NULL,
    parent_organisation VARCHAR(190) NULL,
    partner_type ENUM('university','research_centre','company','ngo','public_body') NOT NULL DEFAULT 'university',
    website VARCHAR(255) NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_partners_name_country (name_normalized, country_id),
    CONSTRAINT fk_partners_country FOREIGN KEY (country_id) REFERENCES countries (id) ON DELETE RESTRICT,
    CONSTRAINT fk_partners_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE project_partners (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    partner_id INT UNSIGNED NOT NULL,
    role ENUM('coordinator','partner','associate') NOT NULL DEFAULT 'partner',
    contact_name VARCHAR(150) NULL,   -- the person at the partner for THIS project (optional)
    contact_email VARCHAR(190) NULL,  -- shown only, never used to send mail
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_project_partners (project_id, partner_id),
    KEY idx_project_partners_partner (partner_id),
    CONSTRAINT fk_pp_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_pp_partner FOREIGN KEY (partner_id) REFERENCES partners (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------- documents, evaluations

CREATE TABLE project_documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    doc_type ENUM('proposal','budget_sheet','agreement_letter','evaluation_report','other') NOT NULL DEFAULT 'other',
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(80) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_archived TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_documents_stored_name (stored_name),
    CONSTRAINT fk_documents_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_documents_user FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE project_evaluations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    kind ENUM('comment','recommendation') NOT NULL DEFAULT 'comment',
    content TEXT NOT NULL,
    score DECIMAL(5,2) NULL,
    source VARCHAR(100) NULL,
    received_date DATE NULL,
    recorded_by INT UNSIGNED NOT NULL,
    recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_evaluations_project (project_id),
    CONSTRAINT fk_evaluations_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE RESTRICT,
    CONSTRAINT fk_evaluations_user FOREIGN KEY (recorded_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

-- ---------------------------------------------------------------- site content, audit

CREATE TABLE site_contents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    content_key VARCHAR(50) NOT NULL,
    title VARCHAR(190) NULL,
    body TEXT NULL,
    image_path VARCHAR(255) NULL,
    position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_by INT UNSIGNED NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_site_contents_key (content_key),
    CONSTRAINT fk_site_contents_user FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;

CREATE TABLE audit_log (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    action VARCHAR(60) NOT NULL,
    entity VARCHAR(60) NOT NULL,
    entity_id INT UNSIGNED NULL,
    old_values TEXT NULL,
    new_values TEXT NULL,
    ip VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_entity (entity, entity_id),
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin;
