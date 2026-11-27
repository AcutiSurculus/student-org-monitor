-- ============================================================
-- SIA101 Deliverable 7 - Physical Database
-- System : Student Organizations Monitoring System (MCC Org Monitor)
-- DBMS   : MySQL / MariaDB (XAMPP, managed with phpMyAdmin)
-- Tables : 11 (8 existing + 3 new: task_assignments,
--              participation_reports, audit_logs)
-- Soft delete: deleted_at column on organizations, users, announcements,
--              tasks, submissions, awards, notifications
-- ============================================================

DROP DATABASE IF EXISTS mcc_org_monitor;
CREATE DATABASE mcc_org_monitor CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE mcc_org_monitor;

-- 1. ORGANIZATIONS ------------------------------------------
CREATE TABLE organizations (
    org_id       INT(11)      NOT NULL AUTO_INCREMENT,
    org_name     VARCHAR(100) NOT NULL,
    campus_rank  INT(11)      NOT NULL DEFAULT 0,
    total_points INT(11)      NOT NULL DEFAULT 0,
    status       ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (org_id),
    UNIQUE KEY uq_org_name (org_name)
) ENGINE=InnoDB;

-- 2. USERS ---------------------------------------------------
-- org_id is NULL-able because System Administrators belong to no organization.
CREATE TABLE users (
    user_id   INT(11)      NOT NULL AUTO_INCREMENT,
    org_id    INT(11)      NULL,
    full_name VARCHAR(100) NOT NULL,
    email     VARCHAR(100) NOT NULL,
    password  VARCHAR(255) NOT NULL,          -- stores password_hash() output only
    role      ENUM('Student','Officer','Admin') NOT NULL DEFAULT 'Student',
    status    ENUM('Pending','Active')          NOT NULL DEFAULT 'Pending',
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_user_email (email),
    KEY idx_users_org (org_id),
    CONSTRAINT fk_users_org FOREIGN KEY (org_id)
        REFERENCES organizations (org_id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. ANNOUNCEMENTS -------------------------------------------
CREATE TABLE announcements (
    announcement_id INT(11)      NOT NULL AUTO_INCREMENT,
    org_id          INT(11)      NOT NULL,
    posted_by       INT(11)      NOT NULL,
    title           VARCHAR(150) NOT NULL,
    content         TEXT         NOT NULL,
    date_posted     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (announcement_id),
    KEY idx_ann_org (org_id),
    KEY idx_ann_poster (posted_by),
    CONSTRAINT fk_ann_org FOREIGN KEY (org_id)
        REFERENCES organizations (org_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_ann_user FOREIGN KEY (posted_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. TASKS ---------------------------------------------------
-- Points = (estimated_hours x 10) x skill_multiplier x impact_multiplier
CREATE TABLE tasks (
    task_id           INT(11)      NOT NULL AUTO_INCREMENT,
    org_id            INT(11)      NOT NULL,
    title             VARCHAR(150) NOT NULL,
    description       TEXT         NULL,
    due_date          DATE         NOT NULL,
    estimated_hours   FLOAT        NOT NULL,
    skill_multiplier  FLOAT        NOT NULL DEFAULT 1.0,   -- 1.0 / 1.25 / 1.5
    impact_multiplier FLOAT        NOT NULL DEFAULT 1.0,   -- 1.0 / 1.25 / 1.5
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (task_id),
    KEY idx_tasks_org (org_id),
    CONSTRAINT fk_tasks_org FOREIGN KEY (org_id)
        REFERENCES organizations (org_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_skill  CHECK (skill_multiplier  IN (1.0, 1.25, 1.5)),
    CONSTRAINT chk_impact CHECK (impact_multiplier IN (1.0, 1.25, 1.5)),
    CONSTRAINT chk_hours  CHECK (estimated_hours > 0)
) ENGINE=InnoDB;

-- 5. TASK_ASSIGNMENTS (NEW) ----------------------------------
-- Records WHICH members an officer assigned to a task (tasks <-> users, M:N).
CREATE TABLE task_assignments (
    assignment_id INT(11) NOT NULL AUTO_INCREMENT,
    task_id       INT(11) NOT NULL,
    user_id       INT(11) NOT NULL,
    assigned_by   INT(11) NOT NULL,
    date_assigned DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (assignment_id),
    UNIQUE KEY uq_task_user (task_id, user_id),
    KEY idx_asg_user (user_id),
    KEY idx_asg_by (assigned_by),
    CONSTRAINT fk_asg_task FOREIGN KEY (task_id)
        REFERENCES tasks (task_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_asg_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_asg_by FOREIGN KEY (assigned_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. SUBMISSIONS ---------------------------------------------
CREATE TABLE submissions (
    submission_id     INT(11)      NOT NULL AUTO_INCREMENT,
    task_id           INT(11)      NOT NULL,
    user_id           INT(11)      NOT NULL,
    file_url          VARCHAR(255) NULL,
    submission_status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
    points_awarded    INT(11)      NOT NULL DEFAULT 0,
    date_submitted    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (submission_id),
    UNIQUE KEY uq_sub_task_user (task_id, user_id),
    KEY idx_sub_user (user_id),
    CONSTRAINT fk_sub_task FOREIGN KEY (task_id)
        REFERENCES tasks (task_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sub_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. AWARDS --------------------------------------------------
CREATE TABLE awards (
    award_id        INT(11)      NOT NULL AUTO_INCREMENT,
    award_name      VARCHAR(100) NOT NULL,
    description     TEXT         NULL,
    required_points INT(11)      NOT NULL,
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (award_id),
    UNIQUE KEY uq_award_name (award_name)
) ENGINE=InnoDB;

-- 8. AWARD_PREDICTIONS (output of the Python ML script) ------
CREATE TABLE award_predictions (
    prediction_id       INT(11) NOT NULL AUTO_INCREMENT,
    user_id             INT(11) NOT NULL,
    award_id            INT(11) NOT NULL,
    progress_percentage FLOAT   NOT NULL DEFAULT 0,
    status              ENUM('On Track','In Progress','Qualified') NOT NULL DEFAULT 'In Progress',
    ai_reasoning        TEXT    NULL,
    last_updated        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (prediction_id),
    UNIQUE KEY uq_pred_user_award (user_id, award_id),
    KEY idx_pred_award (award_id),
    CONSTRAINT fk_pred_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_pred_award FOREIGN KEY (award_id)
        REFERENCES awards (award_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 9. PARTICIPATION_REPORTS (NEW) -----------------------------
-- Log of official participation reports generated for graduating students.
CREATE TABLE participation_reports (
    report_id       INT(11)  NOT NULL AUTO_INCREMENT,
    user_id         INT(11)  NOT NULL,
    generated_by    INT(11)  NOT NULL,
    total_points    INT(11)  NOT NULL DEFAULT 0,
    tasks_completed INT(11)  NOT NULL DEFAULT 0,
    school_year     VARCHAR(20) NOT NULL,
    date_generated  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (report_id),
    KEY idx_rep_user (user_id),
    KEY idx_rep_by (generated_by),
    CONSTRAINT fk_rep_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_rep_by FOREIGN KEY (generated_by)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 10. NOTIFICATIONS ------------------------------------------
CREATE TABLE notifications (
    notification_id INT(11)      NOT NULL AUTO_INCREMENT,
    user_id         INT(11)      NOT NULL,
    message         VARCHAR(255) NOT NULL,
    is_read         TINYINT(1)   NOT NULL DEFAULT 0,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL,   -- logical deletion: NULL = visible
    PRIMARY KEY (notification_id),
    KEY idx_notif_user (user_id),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- 11. AUDIT_LOGS (NEW) ---------------------------------------
-- Supports SDG 16 (transparency/accountability): who did what, and when.
CREATE TABLE audit_logs (
    log_id     INT(11)      NOT NULL AUTO_INCREMENT,
    user_id    INT(11)      NULL,
    action     VARCHAR(100) NOT NULL,     -- e.g. 'APPROVE_SUBMISSION'
    details    VARCHAR(255) NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (log_id),
    KEY idx_log_user (user_id),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================
INSERT INTO organizations (org_name) VALUES
 ('MCC Artisans Multimedia'), ('Sidlakanan Publication'), ('CBMC');

INSERT INTO awards (award_name, description, required_points) VALUES
 ('Leadership Awardee', 'Recognizes outstanding leadership and management in organization activities.', 1000),
 ('Service Awardee',    'Recognizes consistent service and participation in organization activities.', 800);

-- Create the first admin from PHP so the password is properly hashed, e.g.:
--   echo password_hash('YourAdminPassword', PASSWORD_DEFAULT);
-- then: INSERT INTO users (org_id, full_name, email, password, role, status)
--       VALUES (NULL, 'System Admin', 'admin@mandauecitycollege.com', '<hash>', 'Admin', 'Active');
