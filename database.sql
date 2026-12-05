CREATE DATABASE IF NOT EXISTS foundly_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foundly_db;

CREATE TABLE IF NOT EXISTS reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  report_id VARCHAR(24) NOT NULL UNIQUE,
  kind VARCHAR(30) NOT NULL,
  item_name VARCHAR(150) NOT NULL,
  category VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  location VARCHAR(150) NOT NULL,
  item_date DATE NOT NULL,
  student_name VARCHAR(120) NOT NULL,
  roll_number VARCHAR(60) NOT NULL,
  email VARCHAR(190) NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'Under review',
  notification TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reports_email (email),
  INDEX idx_reports_kind_category (kind, category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sos_reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(100) NOT NULL,
  location VARCHAR(150) NOT NULL,
  details TEXT NOT NULL,
  student_name VARCHAR(120) NOT NULL,
  roll_number VARCHAR(60) NOT NULL,
  email VARCHAR(190) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  title VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_email (email)
) ENGINE=InnoDB;
