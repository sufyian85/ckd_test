-- CKD Patient Diary — Database Schema
-- MySQL 5.7+/8.0

CREATE DATABASE IF NOT EXISTS ckd_patient_diary_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ckd_patient_diary_app;

-- ---------------------------------------------------------------
-- Users (patients only — no clinician/doctor role in this system)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name         VARCHAR(120)  NOT NULL,
    email             VARCHAR(190)  NOT NULL UNIQUE,
    password_hash     VARCHAR(255)  NOT NULL,
    date_of_birth     DATE          NULL,
    ckd_stage         VARCHAR(10)   NULL COMMENT 'e.g. 1,2,3a,3b,4,5',
    fluid_limit_ml    INT UNSIGNED  NULL COMMENT 'Clinician-set daily fluid allowance',
    sodium_limit_mg   INT UNSIGNED  NULL,
    potassium_limit_mg INT UNSIGNED NULL,
    phosphorus_limit_mg INT UNSIGNED NULL,
    protein_limit_g   INT UNSIGNED  NULL,
    created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vitals: blood pressure
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bp_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    systolic     SMALLINT UNSIGNED NOT NULL,
    diastolic    SMALLINT UNSIGNED NOT NULL,
    pulse        SMALLINT UNSIGNED NULL,
    recorded_at  DATETIME NOT NULL,
    notes        VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_bp_user_time (user_id, recorded_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vitals: weight
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS weight_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    weight_kg    DECIMAL(5,2) NOT NULL,
    recorded_at  DATETIME NOT NULL,
    notes        VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_weight_user_time (user_id, recorded_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vitals: fluid intake (contributes to daily allowance tracking)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fluid_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    volume_ml    SMALLINT UNSIGNED NOT NULL,
    source       VARCHAR(80) NULL COMMENT 'e.g. water, tea, soup',
    recorded_at  DATETIME NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_fluid_user_time (user_id, recorded_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Vitals: urine output (optional, advanced CKD)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS urine_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    volume_ml    SMALLINT UNSIGNED NOT NULL,
    recorded_at  DATETIME NOT NULL,
    notes        VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_urine_user_time (user_id, recorded_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Lab results (patient self-entry of clinician-provided values)
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS lab_results (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    lab_type     ENUM('egfr','creatinine','acr','potassium','phosphorus','hemoglobin','albumin') NOT NULL,
    value        DECIMAL(8,2) NOT NULL,
    unit         VARCHAR(20) NOT NULL,
    recorded_at  DATE NOT NULL,
    notes        VARCHAR(255) NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_lab_user_type_time (user_id, lab_type, recorded_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Medications
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medications (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    name             VARCHAR(120) NOT NULL,
    dose             VARCHAR(60)  NULL,
    frequency        VARCHAR(80)  NULL COMMENT 'e.g. Once daily, Twice daily',
    schedule_time    VARCHAR(60)  NULL COMMENT 'free text, e.g. 08:00, 20:00',
    nephrotoxic_flag TINYINT(1)   NOT NULL DEFAULT 0,
    active           TINYINT(1)   NOT NULL DEFAULT 1,
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_meds_user (user_id, active)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Medication adherence log
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS medication_logs (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    medication_id INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    status        ENUM('taken','missed','skipped') NOT NULL,
    taken_at      DATETIME NOT NULL,
    notes         VARCHAR(255) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (medication_id) REFERENCES medications(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_medlog_user_time (user_id, taken_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Diet entries
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS diet_entries (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    meal_type      ENUM('breakfast','lunch','dinner','snack') NOT NULL,
    food_name      VARCHAR(150) NOT NULL,
    sodium_mg      SMALLINT UNSIGNED NULL,
    potassium_mg   SMALLINT UNSIGNED NULL,
    phosphorus_mg  SMALLINT UNSIGNED NULL,
    protein_g      SMALLINT UNSIGNED NULL,
    fluid_ml       SMALLINT UNSIGNED NULL COMMENT 'if liquid/semi-liquid, also counts toward fluid allowance',
    logged_at      DATETIME NOT NULL,
    notes          VARCHAR(255) NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_diet_user_time (user_id, logged_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Symptom logs
-- ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS symptom_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    symptom_type ENUM('swelling','fatigue','nausea','itching','shortness_of_breath',
                       'urination_changes','muscle_cramps','poor_appetite',
                       'trouble_concentrating','sleep_problems','other') NOT NULL,
    severity     ENUM('mild','moderate','severe') NOT NULL,
    notes        VARCHAR(255) NULL,
    logged_at    DATETIME NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_symptom_user_time (user_id, logged_at)
) ENGINE=InnoDB;
