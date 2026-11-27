-- ============================================================
-- MIGRATION: logical (soft) deletion
-- Run this ONCE in phpMyAdmin (SQL tab) on your existing mcc_org_monitor database.
-- A row with deleted_at = NULL is visible; a row with a date is "deleted"
-- (hidden from the system but kept in the database as a backup).
-- If you get "Duplicate column name 'deleted_at'", it was already applied.
-- ============================================================
USE mcc_org_monitor;

ALTER TABLE organizations ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
ALTER TABLE users         ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
ALTER TABLE announcements ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
ALTER TABLE tasks         ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
ALTER TABLE submissions   ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
ALTER TABLE awards        ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
ALTER TABLE notifications ADD COLUMN deleted_at DATETIME NULL DEFAULT NULL;
