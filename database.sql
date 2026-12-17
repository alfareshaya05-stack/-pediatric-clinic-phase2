-- ============================================================
-- Pediatric Clinic Appointment Management System
-- Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS pediatric_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pediatric_clinic;

-- ============================================================
-- DEPARTMENTS
-- ============================================================
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'stethoscope',
    color VARCHAR(20) DEFAULT '#4ECDC4',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO departments (name, description, icon, color) VALUES
('Pediatrics',    'General child healthcare and wellness',         'baby',          '#4ECDC4'),
('ENT',           'Ear, Nose, and Throat specialist care',         'ear',           '#45B7D1'),
('Dental',        'Children dental care and oral hygiene',         'tooth',         '#96CEB4'),
('Orthopedic',    'Bone, joint, and muscle care for children',     'bone',          '#FECA57'),
('Dermatology',   'Skin care and dermatological conditions',       'hand-sparkles', '#FF9FF3');

-- ============================================================
-- PARENTS
-- ============================================================
CREATE TABLE parents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    is_verified TINYINT(1) DEFAULT 1,
    reset_token VARCHAR(255) DEFAULT NULL,
    reset_token_expiry DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- DOCTORS
-- ============================================================
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    department_id INT NOT NULL,
    specialization VARCHAR(150),
    qualifications TEXT,
    experience_years INT DEFAULT 0,
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT NULL,
    consultation_fee DECIMAL(10,2) DEFAULT 50.00,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT
);

-- ============================================================
-- ADMIN / RECEPTIONISTS
-- ============================================================
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','receptionist') DEFAULT 'receptionist',
    phone VARCHAR(20),
    profile_image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- CHILDREN (Patient profiles)
-- ============================================================
CREATE TABLE children (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    date_of_birth DATE NOT NULL,
    gender ENUM('male','female','other') NOT NULL,
    blood_type VARCHAR(5) DEFAULT NULL,
    allergies TEXT DEFAULT NULL,
    medical_history TEXT DEFAULT NULL,
    current_medications TEXT DEFAULT NULL,
    medical_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE
);

-- ============================================================
-- DOCTOR SCHEDULES
-- ============================================================
CREATE TABLE doctor_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_duration INT DEFAULT 30 COMMENT 'in minutes',
    max_appointments INT DEFAULT 10,
    is_active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    UNIQUE KEY unique_schedule (doctor_id, day_of_week)
);

-- ============================================================
-- APPOINTMENTS
-- ============================================================
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    child_id INT NOT NULL,
    doctor_id INT NOT NULL,
    department_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending','confirmed','completed','cancelled','no_show') DEFAULT 'pending',
    is_urgent TINYINT(1) DEFAULT 0,
    urgent_reason TEXT DEFAULT NULL,
    reason_for_visit TEXT,
    doctor_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES parents(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE RESTRICT,
    UNIQUE KEY prevent_double_booking (doctor_id, appointment_date, appointment_time)
);

-- ============================================================
-- NOTIFICATIONS
-- ============================================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    user_type ENUM('parent','doctor','admin') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('confirmation','reminder','cancellation','update','general') DEFAULT 'general',
    is_read TINYINT(1) DEFAULT 0,
    appointment_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- ============================================================
-- SEED DATA: Doctors
-- ============================================================
-- Passwords are 'password123' hashed with bcrypt
INSERT INTO doctors (full_name, email, password, phone, department_id, specialization, qualifications, experience_years, bio, consultation_fee) VALUES
('Dr. Sarah Mitchell',   'sarah@clinic.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0101', 1, 'General Pediatrician',    'MD, FAAP', 12, 'Dedicated to providing comprehensive care for children from birth through adolescence.', 80.00),
('Dr. James Okonkwo',    'james@clinic.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0102', 1, 'Neonatologist',           'MD, PhD',  15, 'Specialist in newborn care and neonatal intensive care.', 100.00),
('Dr. Priya Patel',      'priya@clinic.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0103', 2, 'Pediatric ENT',           'MD, FACS', 10, 'Expert in ear, nose, and throat conditions in children.', 90.00),
('Dr. Carlos Rivera',    'carlos@clinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0104', 3, 'Pediatric Dentist',       'DDS, MS',  8,  'Making dental visits fun and stress-free for children.', 70.00),
('Dr. Amanda Chen',      'amanda@clinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0105', 4, 'Pediatric Orthopedist',   'MD, FAAOS',13, 'Specializing in bone and joint health for growing children.', 95.00),
('Dr. Yusuf Al-Hassan',  'yusuf@clinic.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-0106', 5, 'Pediatric Dermatologist', 'MD, FAAD', 9,  'Treating skin conditions unique to infants, children, and teens.', 85.00);

-- ============================================================
-- SEED DATA: Doctor Schedules
-- ============================================================
INSERT INTO doctor_schedules (doctor_id, day_of_week, start_time, end_time, slot_duration, max_appointments) VALUES
(1, 'Monday',    '09:00:00', '17:00:00', 30, 16),
(1, 'Wednesday', '09:00:00', '17:00:00', 30, 16),
(1, 'Friday',    '09:00:00', '13:00:00', 30, 8),
(2, 'Tuesday',   '10:00:00', '18:00:00', 30, 16),
(2, 'Thursday',  '10:00:00', '18:00:00', 30, 16),
(3, 'Monday',    '08:00:00', '16:00:00', 30, 16),
(3, 'Wednesday', '08:00:00', '16:00:00', 30, 16),
(3, 'Saturday',  '09:00:00', '13:00:00', 30, 8),
(4, 'Tuesday',   '09:00:00', '17:00:00', 30, 16),
(4, 'Thursday',  '09:00:00', '17:00:00', 30, 16),
(4, 'Saturday',  '10:00:00', '14:00:00', 30, 8),
(5, 'Monday',    '11:00:00', '19:00:00', 30, 16),
(5, 'Wednesday', '11:00:00', '19:00:00', 30, 16),
(5, 'Friday',    '11:00:00', '15:00:00', 30, 8),
(6, 'Tuesday',   '08:00:00', '16:00:00', 30, 16),
(6, 'Thursday',  '08:00:00', '16:00:00', 30, 16);

-- ============================================================
-- SEED DATA: Admin
-- ============================================================
INSERT INTO admins (full_name, email, password, role) VALUES
('Admin User',        'admin@clinic.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Reception Desk',    'reception@clinic.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'receptionist');

-- ============================================================
-- SAMPLE PARENT (password: password123)
-- ============================================================
INSERT INTO parents (full_name, email, password, phone) VALUES
('Jane Cooper', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-555-9999');

INSERT INTO children (parent_id, full_name, date_of_birth, gender, blood_type, allergies) VALUES
(1, 'Liam Cooper', '2018-03-15', 'male', 'A+', 'Penicillin');
