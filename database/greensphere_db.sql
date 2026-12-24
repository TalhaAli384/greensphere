-- GreenSphere schema. Import this file first, then (optionally) sample-data.sql.
-- Works on MySQL 5.7+/8 and MariaDB 10.4+ (XAMPP).
SET NAMES utf8mb4;
SET time_zone = '+05:00';

CREATE DATABASE IF NOT EXISTS greensphere_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE greensphere_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS locations, settings, newsletter_subscribers, rate_limits, password_resets, volunteers,
  recycling_contributions, point_transactions, user_points, contact_messages, notifications, comments,
  articles, recycling_center_materials, recycling_materials, recycling_centers, campaign_participants,
  campaigns, report_status_history, report_images, environmental_reports, environmental_categories, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','moderator','user','organization') NOT NULL DEFAULT 'user',
  status ENUM('active','pending','suspended') NOT NULL DEFAULT 'active',
  organization_name VARCHAR(150) NULL,
  phone VARCHAR(30) NULL,
  country VARCHAR(80) NULL,
  province VARCHAR(80) NULL COMMENT 'Used for Pakistan',
  city VARCHAR(80) NULL,
  bio VARCHAR(500) NULL,
  avatar VARCHAR(255) NULL,
  show_on_leaderboard TINYINT(1) NOT NULL DEFAULT 1,
  notify_reports TINYINT(1) NOT NULL DEFAULT 1,
  notify_campaigns TINYINT(1) NOT NULL DEFAULT 1,
  session_version INT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Bumped on password change to end other sessions',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  KEY ix_users_role_status (role, status),
  KEY ix_users_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE environmental_categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  icon VARCHAR(50) NOT NULL DEFAULT 'bi-exclamation-triangle',
  description VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

CREATE TABLE environmental_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_id VARCHAR(20) NOT NULL,
  user_id INT UNSIGNED NULL,
  category_id INT UNSIGNED NOT NULL,
  title VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  country VARCHAR(80) NOT NULL,
  province VARCHAR(80) NULL COMMENT 'Used for Pakistan',
  city VARCHAR(80) NOT NULL,
  address VARCHAR(255) NULL COMMENT 'Private: reporter, assignee and staff only',
  latitude DECIMAL(9,6) NULL COMMENT 'Exact value is private; public output is rounded',
  longitude DECIMAL(9,6) NULL,
  priority ENUM('Low','Medium','High','Critical') NOT NULL DEFAULT 'Medium',
  status ENUM('Pending','Under Review','Assigned','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Pending',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  assigned_to INT UNSIGNED NULL,
  resolved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reports_tracking (tracking_id),
  KEY ix_reports_status_created (status, created_at),
  KEY ix_reports_created (created_at),
  KEY ix_reports_city (city),
  KEY ix_reports_area (country, province),
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_reports_category FOREIGN KEY (category_id) REFERENCES environmental_categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_reports_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE report_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id INT UNSIGNED NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_images_report FOREIGN KEY (report_id) REFERENCES environmental_reports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE report_status_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id INT UNSIGNED NOT NULL,
  old_status VARCHAR(20) NULL,
  new_status VARCHAR(20) NOT NULL,
  note VARCHAR(500) NULL,
  changed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_history_report (report_id, created_at),
  CONSTRAINT fk_history_report FOREIGN KEY (report_id) REFERENCES environmental_reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_history_user FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE campaigns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  type ENUM('Tree Plantation','Cleanup','Plastic-Free','Water Conservation','Awareness') NOT NULL,
  description TEXT NOT NULL,
  image VARCHAR(255) NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  country VARCHAR(80) NOT NULL,
  province VARCHAR(80) NULL COMMENT 'Used for Pakistan',
  city VARCHAR(80) NOT NULL,
  venue VARCHAR(255) NOT NULL,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  participant_limit INT UNSIGNED NOT NULL,
  goal_label VARCHAR(80) NOT NULL DEFAULT 'activities completed',
  goal_target INT UNSIGNED NOT NULL DEFAULT 1,
  goal_current INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('Pending','Active','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  completion_summary VARCHAR(1000) NULL,
  completed_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_campaigns_status_dates (status, start_date, end_date),
  CONSTRAINT fk_campaigns_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE campaign_participants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  campaign_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  status ENUM('Registered','Cancelled') NOT NULL DEFAULT 'Registered',
  attendance ENUM('Pending','Attended','Absent') NOT NULL DEFAULT 'Pending',
  marked_by INT UNSIGNED NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_participant (campaign_id, user_id),
  KEY ix_participants_joined (joined_at),
  CONSTRAINT fk_participants_campaign FOREIGN KEY (campaign_id) REFERENCES campaigns(id) ON DELETE CASCADE,
  CONSTRAINT fk_participants_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_participants_marker FOREIGN KEY (marked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE recycling_centers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(500) NULL,
  address VARCHAR(255) NOT NULL,
  country VARCHAR(80) NOT NULL,
  province VARCHAR(80) NULL COMMENT 'Used for Pakistan',
  city VARCHAR(80) NOT NULL,
  phone VARCHAR(30) NULL,
  email VARCHAR(190) NULL,
  opening_hours VARCHAR(150) NOT NULL,
  latitude DECIMAL(9,6) NULL,
  longitude DECIMAL(9,6) NULL,
  status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  submitted_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_centers_status_city (status, city),
  CONSTRAINT fk_centers_user FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE recycling_materials (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  icon VARCHAR(50) NOT NULL DEFAULT 'bi-recycle',
  description VARCHAR(255) NULL,
  UNIQUE KEY uq_materials_name (name)
) ENGINE=InnoDB;

CREATE TABLE recycling_center_materials (
  center_id INT UNSIGNED NOT NULL,
  material_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (center_id, material_id),
  CONSTRAINT fk_cm_center FOREIGN KEY (center_id) REFERENCES recycling_centers(id) ON DELETE CASCADE,
  CONSTRAINT fk_cm_material FOREIGN KEY (material_id) REFERENCES recycling_materials(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recycling_contributions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  center_id INT UNSIGNED NOT NULL,
  material_id INT UNSIGNED NOT NULL,
  weight_kg DECIMAL(7,2) NOT NULL,
  contributed_on DATE NOT NULL,
  status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  reviewed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_contribution (user_id, center_id, material_id, contributed_on),
  KEY ix_contributions_status (status),
  CONSTRAINT fk_contrib_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_contrib_center FOREIGN KEY (center_id) REFERENCES recycling_centers(id) ON DELETE CASCADE,
  CONSTRAINT fk_contrib_material FOREIGN KEY (material_id) REFERENCES recycling_materials(id) ON DELETE CASCADE,
  CONSTRAINT fk_contrib_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE articles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(180) NOT NULL,
  category VARCHAR(60) NOT NULL,
  excerpt VARCHAR(300) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  image VARCHAR(255) NULL,
  video_id VARCHAR(20) NULL COMMENT 'YouTube video ID',
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('Draft','Published') NOT NULL DEFAULT 'Draft',
  author_id INT UNSIGNED NULL,
  published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_articles_status (status, published_at),
  KEY ix_articles_category (category),
  CONSTRAINT fk_articles_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE comments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  article_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  body VARCHAR(1000) NOT NULL,
  status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_comments_article (article_id, status),
  CONSTRAINT fk_comments_article FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE,
  CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  icon VARCHAR(50) NOT NULL DEFAULT 'bi-bell',
  title VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  link VARCHAR(255) NULL COMMENT 'Path relative to the site root',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_notifications_user (user_id, is_read, created_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('New','Read','Replied') NOT NULL DEFAULT 'New',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_messages_status (status, created_at)
) ENGINE=InnoDB;

CREATE TABLE user_points (
  user_id INT UNSIGNED PRIMARY KEY,
  total_points INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY ix_points_total (total_points),
  CONSTRAINT fk_points_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- The unique key is what stops the same activity earning points twice.
CREATE TABLE point_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  activity ENUM('report_verified','campaign_joined','cleanup_completed','recycling_verified') NOT NULL,
  reference_id INT UNSIGNED NOT NULL,
  points INT NOT NULL,
  description VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_point_activity (user_id, activity, reference_id),
  CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE volunteers (
  user_id INT UNSIGNED PRIMARY KEY,
  phone VARCHAR(30) NOT NULL,
  interest VARCHAR(60) NOT NULL,
  availability VARCHAR(40) NOT NULL,
  skills VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_volunteers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reset_token (token_hash),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bucket CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ix_rate_bucket (bucket, created_at)
) ENGINE=InnoDB;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_newsletter_email (email)
) ENGINE=InnoDB;

CREATE TABLE settings (
  name VARCHAR(60) PRIMARY KEY,
  value VARCHAR(500) NOT NULL
) ENGINE=InnoDB;

-- Provinces, regions and cities of Pakistan. Positions are approximate city centers.
CREATE TABLE locations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  province VARCHAR(80) NOT NULL,
  city VARCHAR(80) NOT NULL,
  latitude DECIMAL(9,6) NOT NULL,
  longitude DECIMAL(9,6) NOT NULL,
  UNIQUE KEY uq_locations_city (province, city)
) ENGINE=InnoDB;
INSERT INTO locations (province, city, latitude, longitude) VALUES
('Punjab','Lahore',31.55,74.34),
('Punjab','Faisalabad',31.42,73.08),
('Punjab','Rawalpindi',33.60,73.05),
('Punjab','Multan',30.20,71.47),
('Punjab','Gujranwala',32.16,74.19),
('Punjab','Sialkot',32.49,74.53),
('Punjab','Bahawalpur',29.40,71.68),
('Punjab','Sargodha',32.08,72.67),
('Punjab','Sheikhupura',31.71,73.98),
('Punjab','Jhang',31.27,72.32),
('Punjab','Rahim Yar Khan',28.42,70.30),
('Punjab','Gujrat',32.57,74.08),
('Punjab','Kasur',31.12,74.45),
('Punjab','Sahiwal',30.67,73.11),
('Punjab','Okara',30.81,73.45),
('Punjab','Wah Cantonment',33.77,72.75),
('Punjab','Dera Ghazi Khan',30.05,70.64),
('Punjab','Mianwali',32.58,71.53),
('Punjab','Chiniot',31.72,72.98),
('Punjab','Hafizabad',32.07,73.69),
('Punjab','Mandi Bahauddin',32.58,73.49),
('Punjab','Jhelum',32.93,73.73),
('Punjab','Khanewal',30.30,71.93),
('Punjab','Muzaffargarh',30.07,71.19),
('Punjab','Vehari',30.04,72.35),
('Punjab','Pakpattan',30.34,73.39),
('Punjab','Toba Tek Singh',30.97,72.48),
('Punjab','Bahawalnagar',29.99,73.25),
('Punjab','Attock',33.77,72.36),
('Punjab','Chakwal',32.93,72.86),
('Punjab','Layyah',30.96,70.94),
('Punjab','Bhakkar',31.63,71.06),
('Punjab','Khushab',32.30,72.35),
('Punjab','Narowal',32.10,74.87),
('Punjab','Nankana Sahib',31.45,73.71),
('Punjab','Lodhran',29.54,71.63),
('Punjab','Rajanpur',29.10,70.33),
('Punjab','Murree',33.91,73.39),
('Punjab','Taxila',33.74,72.80),
('Punjab','Kamoke',31.97,74.22),
('Punjab','Daska',32.32,74.35),
('Punjab','Wazirabad',32.44,74.12),
('Punjab','Burewala',30.17,72.65),
('Punjab','Muridke',31.80,74.26),
('Punjab','Sadiqabad',28.31,70.13),
('Punjab','Talagang',32.93,72.42),
('Punjab','Chichawatni',30.53,72.69),
('Punjab','Jaranwala',31.33,73.42),
('Punjab','Raiwind',31.25,74.22),
('Punjab','Gojra',31.15,72.68),
('Punjab','Mian Channu',30.44,72.36),
('Punjab','Kot Addu',30.47,70.97),
('Punjab','Ahmedpur East',29.14,71.26),
('Punjab','Pattoki',31.02,73.85),
('Punjab','Kharian',32.81,73.87),
('Sindh','Karachi',24.86,67.01),
('Sindh','Hyderabad',25.39,68.37),
('Sindh','Sukkur',27.71,68.85),
('Sindh','Larkana',27.56,68.21),
('Sindh','Nawabshah',26.24,68.41),
('Sindh','Mirpur Khas',25.53,69.01),
('Sindh','Jacobabad',28.28,68.44),
('Sindh','Shikarpur',27.96,68.64),
('Sindh','Khairpur',27.53,68.76),
('Sindh','Dadu',26.73,67.78),
('Sindh','Thatta',24.75,67.92),
('Sindh','Badin',24.66,68.84),
('Sindh','Tando Adam',25.77,68.66),
('Sindh','Tando Allahyar',25.46,68.72),
('Sindh','Umerkot',25.36,69.74),
('Sindh','Ghotki',28.01,69.32),
('Sindh','Kashmore',28.43,69.58),
('Sindh','Sanghar',26.05,68.95),
('Sindh','Mithi',24.74,69.80),
('Sindh','Jamshoro',25.43,68.28),
('Sindh','Kotri',25.37,68.31),
('Sindh','Matiari',25.60,68.45),
('Sindh','Sehwan',26.42,67.86),
('Sindh','Rohri',27.69,68.90),
('Sindh','Keti Bandar',24.14,67.45),
('Sindh','Naushahro Feroze',26.84,68.12),
('Sindh','Tando Muhammad Khan',25.12,68.54),
('Sindh','Sujawal',24.60,68.08),
('Khyber Pakhtunkhwa','Peshawar',34.01,71.58),
('Khyber Pakhtunkhwa','Mardan',34.20,72.05),
('Khyber Pakhtunkhwa','Mingora',34.77,72.36),
('Khyber Pakhtunkhwa','Abbottabad',34.15,73.21),
('Khyber Pakhtunkhwa','Kohat',33.59,71.44),
('Khyber Pakhtunkhwa','Bannu',32.99,70.60),
('Khyber Pakhtunkhwa','Dera Ismail Khan',31.83,70.90),
('Khyber Pakhtunkhwa','Swabi',34.12,72.47),
('Khyber Pakhtunkhwa','Nowshera',34.02,71.98),
('Khyber Pakhtunkhwa','Charsadda',34.15,71.74),
('Khyber Pakhtunkhwa','Mansehra',34.33,73.20),
('Khyber Pakhtunkhwa','Haripur',33.99,72.93),
('Khyber Pakhtunkhwa','Karak',33.12,71.09),
('Khyber Pakhtunkhwa','Hangu',33.53,71.06),
('Khyber Pakhtunkhwa','Lakki Marwat',32.61,70.91),
('Khyber Pakhtunkhwa','Tank',32.22,70.38),
('Khyber Pakhtunkhwa','Chitral',35.85,71.79),
('Khyber Pakhtunkhwa','Timergara',34.83,71.84),
('Khyber Pakhtunkhwa','Batkhela',34.62,71.97),
('Khyber Pakhtunkhwa','Parachinar',33.90,70.10),
('Khyber Pakhtunkhwa','Landi Kotal',34.10,71.14),
('Khyber Pakhtunkhwa','Balakot',34.55,73.35),
('Khyber Pakhtunkhwa','Naran',34.91,73.65),
('Khyber Pakhtunkhwa','Kalam',35.48,72.59),
('Khyber Pakhtunkhwa','Malam Jabba',34.80,72.57),
('Khyber Pakhtunkhwa','Dir',35.21,71.88),
('Khyber Pakhtunkhwa','Miranshah',33.00,70.07),
('Khyber Pakhtunkhwa','Wana',32.30,69.57),
('Khyber Pakhtunkhwa','Besham',34.93,72.88),
('Khyber Pakhtunkhwa','Daggar',34.51,72.48),
('Khyber Pakhtunkhwa','Khar',34.73,71.53),
('Balochistan','Quetta',30.18,67.00),
('Balochistan','Gwadar',25.12,62.33),
('Balochistan','Turbat',26.00,63.05),
('Balochistan','Khuzdar',27.81,66.61),
('Balochistan','Chaman',30.92,66.45),
('Balochistan','Hub',25.03,66.88),
('Balochistan','Sibi',29.54,67.88),
('Balochistan','Zhob',31.34,69.45),
('Balochistan','Loralai',30.37,68.60),
('Balochistan','Dera Murad Jamali',28.55,68.22),
('Balochistan','Dera Allah Yar',28.37,68.35),
('Balochistan','Usta Muhammad',28.18,68.04),
('Balochistan','Kalat',29.03,66.59),
('Balochistan','Mastung',29.80,66.85),
('Balochistan','Nushki',29.55,66.02),
('Balochistan','Panjgur',26.97,64.09),
('Balochistan','Pasni',25.26,63.47),
('Balochistan','Ormara',25.21,64.64),
('Balochistan','Ziarat',30.38,67.73),
('Balochistan','Pishin',30.58,66.99),
('Balochistan','Dalbandin',28.89,64.41),
('Balochistan','Kharan',28.58,65.42),
('Balochistan','Uthal',25.81,66.62),
('Balochistan','Awaran',26.46,65.23),
('Balochistan','Muslim Bagh',30.83,67.74),
('Balochistan','Dera Bugti',29.03,69.16),
('Balochistan','Kohlu',29.90,69.25),
('Balochistan','Barkhan',29.90,69.53),
('Balochistan','Taftan',28.97,61.57),
('Balochistan','Jiwani',25.05,61.75),
('Balochistan','Qila Saifullah',30.70,68.36),
('Islamabad Capital Territory','Islamabad',33.68,73.05),
('Gilgit-Baltistan','Gilgit',35.92,74.31),
('Gilgit-Baltistan','Skardu',35.30,75.63),
('Gilgit-Baltistan','Karimabad (Hunza)',36.32,74.65),
('Gilgit-Baltistan','Chilas',35.42,74.10),
('Gilgit-Baltistan','Astore',35.37,74.86),
('Gilgit-Baltistan','Khaplu',35.16,76.33),
('Gilgit-Baltistan','Gahkuch',36.17,73.77),
('Gilgit-Baltistan','Shigar',35.42,75.74),
('Gilgit-Baltistan','Nagar',36.27,74.73),
('Azad Jammu and Kashmir','Muzaffarabad',34.37,73.47),
('Azad Jammu and Kashmir','Mirpur',33.15,73.75),
('Azad Jammu and Kashmir','Rawalakot',33.86,73.76),
('Azad Jammu and Kashmir','Kotli',33.52,73.90),
('Azad Jammu and Kashmir','Bagh',33.98,73.78),
('Azad Jammu and Kashmir','Bhimber',32.98,74.07),
('Azad Jammu and Kashmir','Athmuqam',34.57,73.90),
('Azad Jammu and Kashmir','Pallandri',33.72,73.69),
('Azad Jammu and Kashmir','Hattian Bala',34.17,73.74),
('Azad Jammu and Kashmir','Forward Kahuta',33.89,74.10);

-- Reference data required by the application
INSERT INTO environmental_categories (id, name, icon, description) VALUES
 (1,'Air Pollution','bi-cloud-haze2','Smoke, fumes, dust and burning waste'),
 (2,'Water Pollution','bi-droplet-half','Contaminated rivers, lakes, drains and coastlines'),
 (3,'Land Pollution','bi-layers','Chemicals, spills and degraded soil'),
 (4,'Plastic Waste','bi-cup-straw','Litter, packaging and single-use plastic'),
 (5,'Deforestation','bi-tree','Illegal felling and loss of green cover'),
 (6,'Illegal Dumping','bi-trash3','Household, construction or industrial waste left in the open'),
 (7,'Noise Pollution','bi-volume-up','Harmful or persistent noise');

INSERT INTO recycling_materials (id, name, icon, description) VALUES
 (1,'Plastic','bi-cup-straw','Bottles, containers and film. Rinse and remove caps.'),
 (2,'Paper','bi-newspaper','Newspaper, office paper and flattened cardboard. Keep it dry.'),
 (3,'Glass','bi-cup','Bottles and jars. No mirrors or window glass.'),
 (4,'Metal','bi-nut','Cans, foil and scrap metal.'),
 (5,'Electronics','bi-phone','Phones, cables and small appliances. Erase your data first.'),
 (6,'Batteries','bi-battery-half','Household batteries. Tape the terminals of lithium cells.'),
 (7,'Textiles','bi-bag','Clean, dry clothing and fabric.');

INSERT INTO settings (name, value) VALUES
 ('contact_email','hello@greensphere.example'),
 ('contact_phone',''),
 ('contact_address','Online community platform'),
 ('registration_open','1'),
 ('demo_notice','0');
