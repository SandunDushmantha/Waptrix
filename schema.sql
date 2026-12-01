-- =====================================================================
-- schema.sql - Waptrix database (MySQL / MariaDB)
-- Tables: category, user (sign in + seller), services, login_otp
--   services.images   = JSON array of image paths
--   services.packages = JSON array of the 5 packages
--
-- HOW TO IMPORT (phpMyAdmin):
--   1. Create / open the database waptrix_db and select it in the left sidebar
--   2. Go to the Import tab and upload this file
--
-- NOTE: this file does NOT drop or create the database (disabled on some hosts).
-- It only drops and re-creates the 4 tables inside the selected database,
-- so re-importing will reset those tables to the structure + dummy data below.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS login_otp;
DROP TABLE IF EXISTS `user`;
DROP TABLE IF EXISTS category;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. category
-- ---------------------------------------------------------------------
CREATE TABLE category (
  id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_category_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. user  (the person who signs in with e-mail + code, and the seller of gigs)
--    A new e-mail is added automatically when its code is verified (name and mobile stay empty).
--    mobile: WhatsApp number, digits only with country code (94771234567)
-- ---------------------------------------------------------------------
CREATE TABLE `user` (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(50)  NULL,
  mobile        VARCHAR(15)  NULL,
  email         VARCHAR(100) NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_user_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. services  (a gig)
--    category_id -> category.id
--    user_id     -> user.id (deleting a seller deletes his/her gigs)
--    images      -> ["upload/services/a.jpg", "upload/services/b.jpg", ...]
--    packages    -> [{"name":"Basic","price":3000,"delivery":"2 Days",
--                     "features":["1 concept","1 revision","PNG file"]}, ...]
-- ---------------------------------------------------------------------
CREATE TABLE services (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title       VARCHAR(100) NOT NULL,
  category_id INT UNSIGNED NOT NULL,
  description TEXT NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  images      JSON NULL,
  packages    JSON NOT NULL,
  PRIMARY KEY (id),
  KEY idx_services_category (category_id),
  KEY idx_services_user (user_id),
  KEY idx_services_created (created_at),
  CONSTRAINT fk_services_category
    FOREIGN KEY (category_id) REFERENCES category (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_services_user
    FOREIGN KEY (user_id) REFERENCES `user` (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. login_otp  (the 6 digit sign in codes, valid for 10 minutes; only a hash is stored)
-- ---------------------------------------------------------------------
CREATE TABLE login_otp (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email      VARCHAR(100) NOT NULL,
  code_hash  CHAR(64) NOT NULL,
  attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ip         VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at DATETIME NOT NULL,
  used_at    DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_login_otp_email (email, id),
  KEY idx_login_otp_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Dummy data
-- ---------------------------------------------------------------------
INSERT INTO category (name) VALUES
  ('Logo Design'),
  ('Web Development'),
  ('Video Editing'),
  ('Writing'),
  ('Social Media'),
  ('Translation'),
  ('UI/UX Design');

INSERT INTO `user` (name, mobile, email) VALUES
  ('Nimal Perera', '94770000001', 'nimal.perera@example.com'),
  ('Sachini Silva', '94770000002', 'sachini.silva@example.com'),
  ('Kasun Fernando', '94770000003', 'kasun.fernando@example.com'),
  ('Dilini Jayawardena', '94770000004', 'dilini.jayawardena@example.com'),
  ('Tharindu Bandara', '94770000005', 'tharindu.bandara@example.com'),
  ('Ishara Wijesinghe', '94770000006', 'ishara.wijesinghe@example.com');

INSERT INTO services (title, category_id, description, user_id, created_at, images, packages) VALUES
  ('I will design a modern logo', 1, 'Clean, modern logo concepts made for your brand. You get a short brief call, original concepts and final files ready for print and web.', 1, '2026-10-12 10:00:00', '["upload/services/s1-1.jpg", "upload/services/s1-2.jpg", "upload/services/s1-3.jpg", "upload/services/s1-4.jpg"]', '[{"name": "Basic", "price": 3000, "delivery": "2 Days", "features": ["1 concept", "1 revision", "PNG file"]}, {"name": "Standard", "price": 4800, "delivery": "3 Days", "features": ["2 concepts", "2 revisions", "PNG + JPG"]}, {"name": "Advanced", "price": 7200, "delivery": "4 Days", "features": ["3 concepts", "3 revisions", "PNG + vector"]}, {"name": "Premier", "price": 10800, "delivery": "6 Days", "features": ["5 concepts", "Unlimited revisions", "Source files"]}, {"name": "Ultimate", "price": 15000, "delivery": "8 Days", "features": ["7 concepts", "Unlimited revisions", "Source files + brand guide"]}]'),
  ('I will build your PHP website', 2, 'Custom PHP and MySQL website built to your needs. Includes a responsive layout, a simple admin area and basic SEO setup.', 2, '2026-10-11 10:00:00', '["upload/services/s2-1.jpg", "upload/services/s2-2.jpg", "upload/services/s2-3.jpg", "upload/services/s2-4.jpg"]', '[{"name": "Basic", "price": 15000, "delivery": "2 Days", "features": ["1 page", "1 revision", "Basic support"]}, {"name": "Standard", "price": 24000, "delivery": "3 Days", "features": ["2 pages", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 36000, "delivery": "4 Days", "features": ["3 pages", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 54000, "delivery": "6 Days", "features": ["5 pages", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 75000, "delivery": "8 Days", "features": ["7 pages", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will edit your video', 3, 'Professional editing for YouTube, reels and ads. Colour correction, cuts, subtitles and sound clean-up included.', 3, '2026-10-10 10:00:00', '["upload/services/s3-1.jpg", "upload/services/s3-2.jpg", "upload/services/s3-3.jpg", "upload/services/s3-4.jpg"]', '[{"name": "Basic", "price": 5000, "delivery": "2 Days", "features": ["1 minute", "1 revision", "Basic support"]}, {"name": "Standard", "price": 8000, "delivery": "3 Days", "features": ["2 minutes", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 12000, "delivery": "4 Days", "features": ["3 minutes", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 18000, "delivery": "6 Days", "features": ["5 minutes", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 25000, "delivery": "8 Days", "features": ["7 minutes", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will write your blog posts', 4, 'SEO friendly blog posts written in clear English. Researched, original and delivered ready to publish.', 4, '2026-10-09 10:00:00', '["upload/services/s4-1.jpg", "upload/services/s4-2.jpg", "upload/services/s4-3.jpg", "upload/services/s4-4.jpg"]', '[{"name": "Basic", "price": 2000, "delivery": "2 Days", "features": ["500 words", "1 revision", "Basic support"]}, {"name": "Standard", "price": 3200, "delivery": "3 Days", "features": ["1000 words", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 4800, "delivery": "4 Days", "features": ["1500 words", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 7200, "delivery": "6 Days", "features": ["2500 words", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 10000, "delivery": "8 Days", "features": ["3500 words", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will design social media posts', 5, 'Eye catching post designs for Facebook and Instagram that match your brand colours and style.', 5, '2026-10-08 10:00:00', '["upload/services/s5-1.jpg", "upload/services/s5-2.jpg", "upload/services/s5-3.jpg", "upload/services/s5-4.jpg"]', '[{"name": "Basic", "price": 2500, "delivery": "2 Days", "features": ["1 design", "1 revision", "Basic support"]}, {"name": "Standard", "price": 4000, "delivery": "3 Days", "features": ["2 designs", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 6000, "delivery": "4 Days", "features": ["3 designs", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 9000, "delivery": "6 Days", "features": ["5 designs", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 12500, "delivery": "8 Days", "features": ["7 designs", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will build your WordPress site', 2, 'Responsive WordPress website with a clean theme, contact form and the plugins you need.', 2, '2026-10-07 10:00:00', '["upload/services/s6-1.jpg", "upload/services/s6-2.jpg", "upload/services/s6-3.jpg", "upload/services/s6-4.jpg"]', '[{"name": "Basic", "price": 12000, "delivery": "2 Days", "features": ["1 page", "1 revision", "Basic support"]}, {"name": "Standard", "price": 19200, "delivery": "3 Days", "features": ["2 pages", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 28800, "delivery": "4 Days", "features": ["3 pages", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 43200, "delivery": "6 Days", "features": ["5 pages", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 60000, "delivery": "8 Days", "features": ["7 pages", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will translate your documents', 6, 'Accurate Sinhala, Tamil and English document translation. Formatting is kept the same as the original.', 6, '2026-10-06 10:00:00', '["upload/services/s7-1.jpg", "upload/services/s7-2.jpg", "upload/services/s7-3.jpg", "upload/services/s7-4.jpg"]', '[{"name": "Basic", "price": 1500, "delivery": "2 Days", "features": ["1 page", "1 revision", "Basic support"]}, {"name": "Standard", "price": 2400, "delivery": "3 Days", "features": ["2 pages", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 3600, "delivery": "4 Days", "features": ["3 pages", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 5400, "delivery": "6 Days", "features": ["5 pages", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 7500, "delivery": "8 Days", "features": ["7 pages", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will design your app in Figma', 7, 'Mobile and web app UI designs prepared in Figma with a simple clickable prototype.', 1, '2026-10-05 10:00:00', '["upload/services/s8-1.jpg", "upload/services/s8-2.jpg", "upload/services/s8-3.jpg", "upload/services/s8-4.jpg"]', '[{"name": "Basic", "price": 8000, "delivery": "2 Days", "features": ["1 screen", "1 revision", "Basic support"]}, {"name": "Standard", "price": 12800, "delivery": "3 Days", "features": ["2 screens", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 19200, "delivery": "4 Days", "features": ["3 screens", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 28800, "delivery": "6 Days", "features": ["5 screens", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 40000, "delivery": "8 Days", "features": ["7 screens", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will create a minimalist brand logo', 1, 'Simple, timeless logo with a small brand colour palette and font suggestions.', 5, '2026-10-04 10:00:00', '["upload/services/s9-1.jpg", "upload/services/s9-2.jpg", "upload/services/s9-3.jpg", "upload/services/s9-4.jpg"]', '[{"name": "Basic", "price": 3500, "delivery": "2 Days", "features": ["1 concept", "1 revision", "PNG file"]}, {"name": "Standard", "price": 5600, "delivery": "3 Days", "features": ["2 concepts", "2 revisions", "PNG + JPG"]}, {"name": "Advanced", "price": 8400, "delivery": "4 Days", "features": ["3 concepts", "3 revisions", "PNG + vector"]}, {"name": "Premier", "price": 12600, "delivery": "6 Days", "features": ["5 concepts", "Unlimited revisions", "Source files"]}, {"name": "Ultimate", "price": 17500, "delivery": "8 Days", "features": ["7 concepts", "Unlimited revisions", "Source files + brand guide"]}]'),
  ('I will fix bugs in your PHP code', 2, 'Find and fix errors in your PHP and MySQL code, with a short note explaining what was wrong.', 2, '2026-10-03 10:00:00', '["upload/services/s10-1.jpg", "upload/services/s10-2.jpg", "upload/services/s10-3.jpg", "upload/services/s10-4.jpg"]', '[{"name": "Basic", "price": 4000, "delivery": "2 Days", "features": ["1 bug fix", "1 revision", "Basic support"]}, {"name": "Standard", "price": 6400, "delivery": "3 Days", "features": ["2 bug fixes", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 9600, "delivery": "4 Days", "features": ["3 bug fixes", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 14400, "delivery": "6 Days", "features": ["5 bug fixes", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 20000, "delivery": "8 Days", "features": ["7 bug fixes", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will make your YouTube intro', 3, 'Short animated intro for your YouTube channel with your logo and music.', 3, '2026-10-02 10:00:00', '["upload/services/s11-1.jpg", "upload/services/s11-2.jpg", "upload/services/s11-3.jpg", "upload/services/s11-4.jpg"]', '[{"name": "Basic", "price": 4500, "delivery": "2 Days", "features": ["1 intro version", "1 revision", "Basic support"]}, {"name": "Standard", "price": 7200, "delivery": "3 Days", "features": ["2 intro versions", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 10800, "delivery": "4 Days", "features": ["3 intro versions", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 16200, "delivery": "6 Days", "features": ["5 intro versions", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 22500, "delivery": "8 Days", "features": ["7 intro versions", "Unlimited revisions", "Priority support + 1 month help"]}]'),
  ('I will write your product descriptions', 4, 'Clear, persuasive product descriptions for your online shop, written to match your brand voice.', 4, '2026-10-01 10:00:00', '["upload/services/s12-1.jpg", "upload/services/s12-2.jpg", "upload/services/s12-3.jpg", "upload/services/s12-4.jpg"]', '[{"name": "Basic", "price": 1800, "delivery": "2 Days", "features": ["1 description", "1 revision", "Basic support"]}, {"name": "Standard", "price": 2900, "delivery": "3 Days", "features": ["2 descriptions", "2 revisions", "Email support"]}, {"name": "Advanced", "price": 4300, "delivery": "4 Days", "features": ["3 descriptions", "3 revisions", "Priority support"]}, {"name": "Premier", "price": 6500, "delivery": "6 Days", "features": ["5 descriptions", "Unlimited revisions", "Priority support + source files"]}, {"name": "Ultimate", "price": 9000, "delivery": "8 Days", "features": ["7 descriptions", "Unlimited revisions", "Priority support + 1 month help"]}]');
