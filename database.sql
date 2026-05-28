-- ============================================================
-- Love Sunday Registration System
-- Database: love_sunday
-- Created for: The Household of Faith Church
-- Description: Full schema for event registration, pickup
--              locations, and admin management
-- ============================================================

-- Create and select the database
CREATE DATABASE IF NOT EXISTS love_sunday;
USE love_sunday;

-- ============================================================
-- TABLE: universities
-- Stores all pickup locations (Lusaka universities)
-- ============================================================
CREATE TABLE universities (
    id INT AUTO_INCREMENT PRIMARY KEY,          -- Unique ID for each university
    name VARCHAR(255) NOT NULL,                 -- Full name of the university
    address VARCHAR(255),                       -- Physical address of the university
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP  -- When the record was added
);

-- ============================================================
-- TABLE: events
-- Stores the event details (only one event for now)
-- cutoff_datetime: registration closes at this time
-- ============================================================
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,          -- Unique ID for each event
    name VARCHAR(255) NOT NULL,                 -- Event name e.g. "Love Sunday 2026"
    venue VARCHAR(255) NOT NULL,                -- Where the event is held
    venue_address VARCHAR(255),                 -- Full address of the venue
    event_date DATE NOT NULL,                   -- Date of the event
    start_time TIME NOT NULL,                   -- Event start time
    end_time TIME NOT NULL,                     -- Event end time
    pickup_time TIME NOT NULL,                  -- Fixed pickup time from universities
    cutoff_datetime DATETIME NOT NULL,          -- Registration closes at this datetime
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLE: registrations
-- Stores all attendee registrations
-- Business rule: same email allowed if name differs AND
--                same pickup point (university_id)
-- ============================================================
CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,          -- Unique registration ID
    full_name VARCHAR(255) NOT NULL,            -- Registrant's full name
    email VARCHAR(255) NOT NULL,                -- Registrant's email address
    phone VARCHAR(20) NOT NULL,                 -- Registrant's phone number
    gender ENUM('Male', 'Female') NOT NULL,     -- Gender: Male or Female only
    age INT NOT NULL CHECK (age > 0),           -- Age as a number, must be positive
    university_id INT NOT NULL,                 -- Pickup location (foreign key)
    event_id INT NOT NULL,                      -- Which event they registered for
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- When they registered

    -- Link to universities table
    FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE RESTRICT,

    -- Link to events table
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT,

    -- Business rule: same email is allowed ONLY if name is different
    -- AND they are at the same pickup point
    -- This unique constraint blocks the same name+email+university combo
    UNIQUE KEY unique_registration (full_name, email, university_id)
);

-- ============================================================
-- TABLE: admins
-- Stores admin accounts for the dashboard
-- role: 'super' = full access, 'location' = one university only
-- ============================================================
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,          -- Unique admin ID
    username VARCHAR(100) NOT NULL UNIQUE,      -- Login username (must be unique)
    password VARCHAR(255) NOT NULL,             -- Hashed password (bcrypt)
    full_name VARCHAR(255) NOT NULL,            -- Admin's real name
    role ENUM('super', 'location') NOT NULL DEFAULT 'location', -- Access level
    university_id INT DEFAULT NULL,             -- If location admin, which university
    is_active TINYINT(1) DEFAULT 1,             -- 1 = active, 0 = disabled
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,                  -- Track last login time

    -- Location admins must be linked to a university
    FOREIGN KEY (university_id) REFERENCES universities(id) ON DELETE SET NULL
);

-- ============================================================
-- SEED DATA: universities
-- All accredited universities in Lusaka, Zambia
-- ============================================================
INSERT INTO universities (name, address) VALUES
('University of Zambia (UNZA)', 'Great East Road, Lusaka'),
('University of Lusaka (UNILUS)', 'plot 37413, Lusaka'),
('Cavendish University Zambia', 'Stand 770, Los Angeles Boulevard, Lusaka'),
('Information and Communications University (ICU)', 'Plot 16777, Alick Nkhata Road, Lusaka'),
('Lusaka Apex Medical University', 'Los Angeles Boulevard, Lusaka'),
('Levy Mwanawasa Medical University', 'Lusaka'),
('Gideon Robert University', 'Lusaka'),
('Eden University', 'Lusaka'),
('Chreso University', 'Lusaka'),
('Kenneth Kaunda Metropolitan University', 'Lusaka'),
('Evangelical University', 'Lusaka'),
('DMI St. Eugene University', 'Lusaka'),
('City University of Science and Technology', 'Lusaka'),
('Alliance International University', 'Lusaka'),
('Zambian Open University (ZAOU)', 'Lusaka'),
('Kesmonds International University', 'Lusaka'),
('Texila American University Zambia', 'Lusaka'),
('Livingstone International University', 'Lusaka');

-- ============================================================
-- SEED DATA: events
-- Love Sunday 2026 event details
-- cutoff: 5PM on the eve of the event (15 May 2026)
-- pickup_time: 06:00 AM
-- ============================================================
INSERT INTO events (name, venue, venue_address, event_date, start_time, end_time, pickup_time, cutoff_datetime) VALUES (
    'Love Sunday 2026',
    'Blessing Center',
    'Corner of Vubu Road & Lumumba Road, Emmasdale, Lusaka, Zambia',
    '2026-05-16',       -- Saturday, 16 May 2026
    '08:00:00',         -- Starts at 08:00 HRS
    '16:00:00',         -- Ends at 16:00 HRS
    '06:00:00',         -- Pickup from universities at 06:00 AM
    '2026-05-15 17:00:00'  -- Registration closes 5PM on 15 May 2026
);

-- ============================================================
-- SEED DATA: admins
-- Default super admin account
-- Username: admin
-- Password: Admin@2026 (bcrypt hashed below)
-- IMPORTANT: Change this password immediately after setup!
-- ============================================================
INSERT INTO admins (username, password, full_name, role, university_id) VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- bcrypt of "Admin@2026"
    'Super Administrator',
    'super',
    NULL  -- Super admin is not tied to any specific university
);
