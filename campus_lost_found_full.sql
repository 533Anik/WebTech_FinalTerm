
-- ==========================================
-- CAMPUS LOST & FOUND PLATFORM
-- Complete Shared Database
-- Database: campus_lost_found
-- ==========================================

CREATE DATABASE IF NOT EXISTS campus_lost_found
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE campus_lost_found;


-- ==========================================
-- TABLE 1: USERS
-- Registration and Login
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,

    fullname VARCHAR(100) NOT NULL,

    studentid VARCHAR(20) NOT NULL UNIQUE,

    email VARCHAR(120) NOT NULL UNIQUE,

    phone VARCHAR(20) NOT NULL,

    usertype ENUM(
        'Student',
        'Faculty',
        'Staff',
        'Admin'
    ) NOT NULL,

    password VARCHAR(255) NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP

) ENGINE=InnoDB;


-- ==========================================
-- TABLE 2: CATEGORIES
-- ==========================================

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(50) NOT NULL UNIQUE

) ENGINE=InnoDB;


-- Insert default categories

INSERT IGNORE INTO categories (name) VALUES
('Electronics'),
('Bags'),
('Bottles'),
('Keys'),
('Books'),
('Clothing'),
('ID & Cards'),
('Other');


-- ==========================================
-- TABLE 3: ITEMS
-- Lost and Found Reports
-- ==========================================

CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,

    user_id INT NOT NULL,

    type ENUM('lost', 'found') NOT NULL,

    title VARCHAR(100) NOT NULL,

    category_id INT NOT NULL,

    location VARCHAR(100) NOT NULL,

    item_date DATE NOT NULL,

    description TEXT NOT NULL,

    image VARCHAR(255) DEFAULT NULL,

    contact_phone VARCHAR(20) DEFAULT NULL,

    status ENUM('open', 'resolved')
        NOT NULL DEFAULT 'open',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_items_user
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_items_category
        FOREIGN KEY (category_id)
        REFERENCES categories(id),

    INDEX idx_items_type_status_date
        (type, status, item_date)

) ENGINE=InnoDB;


-- ==========================================
-- DATABASE SETUP COMPLETE
-- ==========================================
