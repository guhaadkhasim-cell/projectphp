-- JUST Campus Hub
-- Web Application Development (PHP and MySQL), class CA23s
-- Import this file in phpMyAdmin, or run:
--   mysql -u root -p < database/just_campus_hub.sql
--
-- Demo accounts:
--   admin  / Admin@123
--   editor / Editor@123
--   member / Member@123

CREATE DATABASE IF NOT EXISTS just_campus_hub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE just_campus_hub;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS notices;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS pages;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(60) NOT NULL,
    last_name VARCHAR(60) NOT NULL,
    sex ENUM('Male', 'Female') NOT NULL,
    username VARCHAR(30) NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(120) NOT NULL,
    profile_picture VARCHAR(255) NOT NULL DEFAULT 'uploads/profiles/default.svg',
    user_type ENUM('Admin', 'Editor', 'Member') NOT NULL DEFAULT 'Member',
    user_status ENUM('Active', 'Not Active') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE categories (
    category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(80) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_categories_name (category_name)
) ENGINE=InnoDB;

CREATE TABLE posts (
    post_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    summary VARCHAR(300) NOT NULL,
    body TEXT NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT '',
    post_status ENUM('Published', 'Draft') NOT NULL DEFAULT 'Published',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (post_id),
    KEY idx_posts_category (category_id),
    KEY idx_posts_author (author_id),
    CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories (category_id),
    CONSTRAINT fk_posts_author FOREIGN KEY (author_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE events (
    event_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    location VARCHAR(150) NOT NULL,
    event_date DATETIME NOT NULL,
    description TEXT NOT NULL,
    event_status ENUM('Upcoming', 'Cancelled') NOT NULL DEFAULT 'Upcoming',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (event_id)
) ENGINE=InnoDB;

CREATE TABLE notices (
    notice_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    author_id INT UNSIGNED NOT NULL,
    notice_status ENUM('Active', 'Hidden') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notice_id),
    KEY idx_notices_author (author_id),
    CONSTRAINT fk_notices_author FOREIGN KEY (author_id) REFERENCES users (user_id)
) ENGINE=InnoDB;

CREATE TABLE pages (
    page_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(60) NOT NULL,
    title VARCHAR(150) NOT NULL,
    content TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (page_id),
    UNIQUE KEY uq_pages_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE settings (
    setting_key VARCHAR(60) NOT NULL,
    setting_value TEXT NOT NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

CREATE TABLE messages (
    message_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sender_name VARCHAR(120) NOT NULL,
    sender_email VARCHAR(120) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (message_id)
) ENGINE=InnoDB;

CREATE TABLE password_resets (
    reset_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    PRIMARY KEY (reset_id),
    KEY idx_resets_token (token_hash),
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users
    (user_id, first_name, last_name, sex, username, password, phone, email, profile_picture, user_type, user_status, created_at)
VALUES
    (1, 'Ayaan', 'Hassan', 'Male', 'admin', '$2y$10$/1ZLrTWynvsHtTJnfBWMEuSFk6/33oRPmaRs067TmFP/iQ/5UE6c6', '+252611000001', 'admin@campus.test', 'uploads/profiles/default.svg', 'Admin', 'Active', '2026-09-01 08:00:00'),
    (2, 'Hodan', 'Ali', 'Female', 'editor', '$2y$10$EfwcQRcEcFIM5BY7lUxuBOVPGHiZIwC0GBwqk.IomC1KUJsGZ34E2', '+252611000002', 'editor@campus.test', 'uploads/profiles/default.svg', 'Editor', 'Active', '2026-09-02 09:30:00'),
    (3, 'Yusuf', 'Omar', 'Male', 'member', '$2y$10$Ym3xT5Vc3j9mSn16qCQk0u9W.wohqTsHtSladpHoAAj.we8Gh1QYy', '+252611000003', 'member@campus.test', 'uploads/profiles/default.svg', 'Member', 'Active', '2026-09-03 11:15:00');

INSERT INTO categories (category_id, category_name, description) VALUES
    (1, 'News', 'General campus news'),
    (2, 'Academics', 'Classes, labs, and registration'),
    (3, 'Campus Life', 'Sports, clubs, and student events'),
    (4, 'Announcements', 'Short official updates');

INSERT INTO posts
    (post_id, title, summary, body, category_id, author_id, image, post_status, created_at)
VALUES
    (1,
     'Faculty of Computing opens the new lab',
     'A 40-seat lab is now open for programming, database, and web classes.',
     'The Faculty of Computing opened a new teaching lab this week. The room has 40 machines, a shared screen, and space for group work.\n\nWeb Application Development will use the lab for PHP and MySQL practicals. Students can book an evening seat through the faculty office from Sunday to Thursday.',
     2, 2, '', 'Published', '2026-12-12 09:00:00'),
    (2,
     'Semester registration window is open',
     'Students can confirm courses until 15 January 2027.',
     'Registration for the new semester is open. Check the course list, confirm your advisor, and pay any outstanding balance before the window closes.\n\nThe registry desk in the main administration block is open from 8:00 to 15:00. Bring your student card.',
     1, 1, '', 'Published', '2026-12-18 10:30:00'),
    (3,
     'Campus sports day set for February',
     'Football, athletics, and a staff relay will share the main field.',
     'The student union will hold sports day on the main field. Teams should send one captain name to the union office by 25 January.\n\nWater stations will be placed along the track. The day starts at 8:30.',
     3, 2, '', 'Published', '2026-12-20 14:00:00'),
    (4,
     'Library hours extended during revision week',
     'The library will stay open until 21:00 from 18 January.',
     'During revision week the library reading room closes at 21:00 instead of 17:00. Group rooms still need a booking.\n\nQuiet hours begin at 18:00. Food stays outside the reading room.',
     4, 1, '', 'Draft', '2026-12-22 08:40:00');

INSERT INTO events (event_id, title, location, event_date, description, event_status) VALUES
    (1, 'Faculty orientation', 'Main hall', '2027-01-08 09:00:00', 'New and returning students meet advisors, collect timetables, and tour the computing lab.', 'Upcoming'),
    (2, 'Career conversation with alumni', 'Lecture room B2', '2027-01-20 14:00:00', 'Three graduates talk about internships, first jobs, and how they prepared final-year projects.', 'Upcoming'),
    (3, 'Sports day', 'Main field', '2027-02-04 08:30:00', 'Inter-class football, a 5 kilometre walk, and the staff relay. Spectators are welcome.', 'Upcoming');

INSERT INTO notices (notice_id, title, body, author_id, notice_status, created_at) VALUES
    (1, 'Student cards ready for collection', 'Cards printed in December are at the registry window. Bring a photo ID. Uncollected cards return to the printer after 20 January.', 1, 'Active', '2026-12-15 08:00:00'),
    (2, 'Lab maintenance on Friday evening', 'The new computing lab is closed this Friday from 16:00 for network work. Saturday classes are unchanged.', 2, 'Active', '2026-12-21 12:00:00'),
    (3, 'Old draft notice', 'This notice is hidden so it does not appear on the public board.', 1, 'Hidden', '2026-11-02 09:00:00');

INSERT INTO pages (page_id, slug, title, content) VALUES
    (1, 'about', 'About the hub',
     'JUST Campus Hub is the public notice board for Jamhuriya University of Science and Technology.\n\nNews, events, notices, and these pages are stored in MySQL. Staff with an editor or administrator account maintain them from the control panel. Visitors can read everything without an account.\n\nThe project was built for Web Application Development with PHP and MySQL, class CA23s.'),
    (2, 'contact', 'Contact the campus desk',
     'Send a note to the desk that looks after this site. Messages are saved in the database and read from the dashboard.\n\nFor registration questions, visit the administration block instead of waiting on a reply here.');

INSERT INTO settings (setting_key, setting_value) VALUES
    ('site_name', 'JUST Campus Hub'),
    ('tagline', 'News, events, and notices from Jamhuriya University of Science and Technology'),
    ('welcome_title', 'What is happening on campus'),
    ('welcome_text', 'The hub gathers stories, dates, and notices for students and staff. Every article, event, and page is read from the database, and the control panel is where they are added, edited, or removed.'),
    ('footer_text', 'A coursework project for Web Application Development, PHP and MySQL. Class CA23s.'),
    ('contact_email', 'desk@campus.test'),
    ('contact_phone', '+252 61 100 0000'),
    ('address', 'Jamhuriya University of Science and Technology, Mogadishu');

INSERT INTO messages (sender_name, sender_email, subject, body, is_read) VALUES
    ('Sahra Noor', 'sahra@campus.test', 'Question about lab booking', 'Can an evening class book the new computing lab for a database practical next week?', 0);

SET FOREIGN_KEY_CHECKS = 1;
