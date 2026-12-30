CREATE DATABASE IF NOT EXISTS hsf_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hsf_db;

DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS gallery_images;
DROP TABLE IF EXISTS partners;
DROP TABLE IF EXISTS testimonials;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS admins;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NULL DEFAULT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    session_version INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    excerpt TEXT,
    content LONGTEXT NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    author VARCHAR(120) DEFAULT NULL,
    status ENUM('draft','published') DEFAULT 'published',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    role VARCHAR(120) NOT NULL,
    quote TEXT NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('draft','published') DEFAULT 'published',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    image VARCHAR(255) NOT NULL,
    website VARCHAR(255) DEFAULT NULL,
    status ENUM('draft','published') DEFAULT 'published',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE gallery_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image VARCHAR(255) NOT NULL,
    alt VARCHAR(180) DEFAULT NULL,
    status ENUM('draft','published') DEFAULT 'published',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO admins (username, email, password) VALUES
('hsf@gmail.com', 'ngo.hsfoundation@gmail.com', '$2y$10$g0S3q10dZXgb7B6uW/wc3.CVn7NI6lJ1tdbvRrSXvX83I4ZxWufhW');

INSERT INTO testimonials (name, role, quote, image, status, sort_order) VALUES
('Meera Devi', 'Parent', 'Because of the extra classes, my daughter now reads with confidence. Humara Shikshalya treated us like family.', 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=200&q=80', 'published', 1),
('Arjun Mehta', 'Volunteer', 'Volunteering here showed me how small, consistent care can rewrite a child’s future. The team is deeply committed.', 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=200&q=80', 'published', 2),
('Ananya Sharma', 'Student', 'The library and mentoring sessions helped me dream of college. I want to come back and teach here one day.', 'https://images.unsplash.com/photo-1544717297-fa95b6ee9643?auto=format&fit=crop&w=200&q=80', 'published', 3);
