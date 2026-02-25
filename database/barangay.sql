CREATE DATABASE IF NOT EXISTS barangay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barangay;

CREATE TABLE IF NOT EXISTS residents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    birth_date DATE NOT NULL,
    gender ENUM('Male', 'Female') NOT NULL,
    civil_status ENUM('Single', 'Married', 'Widowed', 'Separated') NOT NULL,
    address TEXT NOT NULL,
    contact_number VARCHAR(20),
    email VARCHAR(100),
    occupation VARCHAR(50),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS resident_logins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_resident_logins_resident_id FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'staff') DEFAULT 'staff',
    resident_id INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_resident_id FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS api_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL,
    CONSTRAINT fk_api_tokens_login_id FOREIGN KEY (login_id) REFERENCES resident_logins(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    document_type VARCHAR(50) NOT NULL,
    purpose TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Released') DEFAULT 'Pending',
    release_fee DECIMAL(10,2) NULL,
    release_pickup_at DATETIME NULL,
    control_no VARCHAR(50) NULL,
    or_no VARCHAR(50) NULL,
    issued_at DATETIME NULL,
    valid_until DATETIME NULL,
    verification_code CHAR(32) NULL,
    issued_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    CONSTRAINT fk_documents_resident_id FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    CONSTRAINT fk_documents_issued_by FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS blotter (
    id INT AUTO_INCREMENT PRIMARY KEY,
    complainant_id INT NULL,
    respondent_id INT NULL,
    incident_date DATE NOT NULL,
    incident_time VARCHAR(10),
    location VARCHAR(255) NOT NULL,
    nature VARCHAR(100) NOT NULL,
    details TEXT NOT NULL,
    status ENUM('Active', 'Resolved', 'Dismissed') DEFAULT 'Active',
    recorded_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_blotter_complainant_id FOREIGN KEY (complainant_id) REFERENCES residents(id) ON DELETE SET NULL,
    CONSTRAINT fk_blotter_respondent_id FOREIGN KEY (respondent_id) REFERENCES residents(id) ON DELETE SET NULL,
    CONSTRAINT fk_blotter_recorded_by FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS mediation_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    respondent_name VARCHAR(150) NOT NULL,
    respondent_alias VARCHAR(100) NULL,
    respondent_address TEXT NULL,
    respondent_contact VARCHAR(30) NULL,
    case_title VARCHAR(150) NOT NULL,
    cause TEXT NOT NULL,
    desired_settlement TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Scheduled', 'Completed', 'Rejected') DEFAULT 'Pending',
    scheduled_at DATETIME NULL,
    settlement_location VARCHAR(255) NULL,
    notes TEXT NULL,
    complainant_present TINYINT(1) NULL,
    inirereklamo_present TINYINT(1) NULL,
    hearing_result VARCHAR(50) NULL,
    no_show_count INT NOT NULL DEFAULT 0,
    is_failed TINYINT(1) NOT NULL DEFAULT 0,
    failed_reason VARCHAR(255) NULL,
    approved_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mediation_resident_id FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE,
    CONSTRAINT fk_mediation_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS resident_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resident_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_resident_id FOREIGN KEY (resident_id) REFERENCES residents(id) ON DELETE CASCADE
);
