-- Migration 002: contact person of a partner, per project.
-- Run it ONCE on a TDW database imported from the previous version of schema.sql.
-- (Simplest alternative: re-import database/schema.sql then database/seed.sql, which already contain it.)
-- The contact is stored on the link (project_partners), not on the shared partner row: the same
-- university can have a different contact person in each project.

USE TDW;
SET NAMES utf8mb4;

ALTER TABLE project_partners
    ADD COLUMN contact_name VARCHAR(150) NULL AFTER role,
    ADD COLUMN contact_email VARCHAR(190) NULL AFTER contact_name;
