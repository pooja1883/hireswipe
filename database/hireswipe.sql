-- HireSwipe MySQL Database Schema & Test Seed Data
-- Database: hireswipe

CREATE DATABASE IF NOT EXISTS `hireswipe`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hireswipe`;

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Users (Authentication, Role & One-Time Onboarding State)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `country_code` VARCHAR(10) NOT NULL DEFAULT '+91',
  `mobile` VARCHAR(15) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('employer', 'job_seeker', 'admin') DEFAULT NULL,
  `onboarding_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_mobile` (`mobile`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_onboarding` (`onboarding_completed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Employer Profiles
CREATE TABLE IF NOT EXISTS `employer_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `company_name` VARCHAR(160) NOT NULL,
  `industry` VARCHAR(120) NOT NULL,
  `location` VARCHAR(160) NOT NULL,
  `website` VARCHAR(255) DEFAULT NULL,
  `logo` VARCHAR(255) DEFAULT 'assets/img/company.svg',
  `about` TEXT DEFAULT NULL,
  `position_title` VARCHAR(160) DEFAULT NULL,
  `employment_type` VARCHAR(50) DEFAULT 'Full Time',
  `salary` DECIMAL(12,2) DEFAULT NULL,
  `job_details` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_emp_profiles_user` (`user_id`),
  CONSTRAINT `fk_emp_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Seeker Profiles
CREATE TABLE IF NOT EXISTS `seeker_profiles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `dob` DATE DEFAULT NULL,
  `nationality` VARCHAR(80) DEFAULT 'Indian',
  `city` VARCHAR(120) NOT NULL,
  `qualification` VARCHAR(120) NOT NULL,
  `experience` VARCHAR(50) NOT NULL DEFAULT 'Fresher',
  `expected_ctc` DECIMAL(12,2) DEFAULT NULL,
  `employment_type` VARCHAR(50) NOT NULL DEFAULT 'Full Time',
  `industry` VARCHAR(120) DEFAULT NULL,
  `skills` TEXT DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `photo` VARCHAR(255) DEFAULT 'assets/img/user.svg',
  `resume` VARCHAR(255) DEFAULT NULL,
  `resume_size` VARCHAR(40) DEFAULT NULL,
  `resume_date` VARCHAR(40) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_skr_profiles_user` (`user_id`),
  CONSTRAINT `fk_skr_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. OTP Verifications (hashed OTPs only)
CREATE TABLE IF NOT EXISTS `otp_verifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `country_code` VARCHAR(10) NOT NULL DEFAULT '+91',
  `mobile` VARCHAR(15) NOT NULL,
  `otp_hash` VARCHAR(255) NOT NULL,
  `purpose` ENUM('login', 'password_reset') NOT NULL DEFAULT 'login',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `resend_count` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `last_sent_at` DATETIME DEFAULT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_otp_mobile_purpose` (`mobile`, `purpose`, `expires_at`),
  CONSTRAINT `fk_otp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_code` VARCHAR(40) NOT NULL,
  `employer_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `job_category` VARCHAR(80) NOT NULL DEFAULT 'Software Development',
  `company` VARCHAR(160) NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(160) NOT NULL,
  `employment` VARCHAR(50) NOT NULL DEFAULT 'Full Time',
  `workplace` VARCHAR(40) NOT NULL DEFAULT 'Hybrid',
  `type` VARCHAR(40) NOT NULL DEFAULT 'Permanent',
  `exp` VARCHAR(50) NOT NULL DEFAULT '1–3 Years',
  `min_lpa` DECIMAL(6,2) NOT NULL,
  `max_lpa` DECIMAL(6,2) NOT NULL,
  `skills_json` JSON DEFAULT NULL,
  `qualification` VARCHAR(120) NOT NULL DEFAULT 'Graduate',
  `vacancies` INT UNSIGNED NOT NULL DEFAULT 1,
  `deadline` DATE NOT NULL,
  `status` ENUM('active', 'closed', 'expired') NOT NULL DEFAULT 'active',
  `is_reported` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jobs_code` (`job_code`),
  KEY `idx_jobs_employer` (`employer_id`, `status`),
  KEY `idx_jobs_location` (`location`),
  CONSTRAINT `fk_jobs_employer` FOREIGN KEY (`employer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Applications (prevents duplicate applications per job and seeker)
CREATE TABLE IF NOT EXISTS `applications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_id` INT UNSIGNED NOT NULL,
  `seeker_id` INT UNSIGNED NOT NULL,
  `status` VARCHAR(40) NOT NULL DEFAULT 'Applied',
  `applied_label` VARCHAR(40) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_applications_job_seeker` (`job_id`, `seeker_id`),
  KEY `idx_applications_seeker` (`seeker_id`, `status`),
  CONSTRAINT `fk_app_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_app_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Saved Jobs
CREATE TABLE IF NOT EXISTS `saved_jobs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saved_seeker_job` (`seeker_id`, `job_id`),
  CONSTRAINT `fk_saved_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_saved_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Candidate Actions (Employer accept/reject/invite)
CREATE TABLE IF NOT EXISTS `candidate_actions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED DEFAULT NULL,
  `action` ENUM('accepted', 'rejected', 'invited') NOT NULL,
  `invitation_status` ENUM('Pending', 'Accepted', 'Rejected') DEFAULT NULL,
  `invitation_message` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cand_action_pair` (`employer_id`, `seeker_id`),
  KEY `idx_cand_action_seeker` (`seeker_id`, `invitation_status`),
  CONSTRAINT `fk_ca_employer` FOREIGN KEY (`employer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ca_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ca_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Job Actions (Job Seeker swipe right/apply or left/skip)
CREATE TABLE IF NOT EXISTS `job_actions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED NOT NULL,
  `action` ENUM('applied', 'skipped') NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_action_pair` (`seeker_id`, `job_id`),
  KEY `idx_ja_seeker` (`seeker_id`, `action`),
  CONSTRAINT `fk_ja_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ja_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Interviews
CREATE TABLE IF NOT EXISTS `interviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `employer_id` INT UNSIGNED NOT NULL,
  `seeker_id` INT UNSIGNED NOT NULL,
  `job_id` INT UNSIGNED DEFAULT NULL,
  `round_title` VARCHAR(120) NOT NULL DEFAULT 'Technical Round',
  `mode` VARCHAR(60) NOT NULL DEFAULT 'Video call',
  `interviewer_name` VARCHAR(120) NOT NULL DEFAULT 'Hiring Manager',
  `offset_mins` INT NOT NULL DEFAULT 120,
  `duration_mins` INT NOT NULL DEFAULT 45,
  `status` VARCHAR(40) NOT NULL DEFAULT 'Scheduled',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_int_employer` (`employer_id`),
  KEY `idx_int_seeker` (`seeker_id`),
  CONSTRAINT `fk_int_employer` FOREIGN KEY (`employer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_int_seeker` FOREIGN KEY (`seeker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_int_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `audience` ENUM('employer', 'seeker', 'admin') NOT NULL DEFAULT 'seeker',
  `notif_type` VARCHAR(40) NOT NULL DEFAULT 'job',
  `title` VARCHAR(160) NOT NULL,
  `job_category` VARCHAR(80) NOT NULL DEFAULT 'Software Development',
  `description` TEXT NOT NULL,
  `time_label` VARCHAR(40) NOT NULL DEFAULT 'Just now',
  `avatar_img` VARCHAR(255) DEFAULT 'assets/img/n-job.svg',
  `is_fresh` TINYINT(1) NOT NULL DEFAULT 1,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`, `is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Admin Users
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `admin_level` ENUM('super_admin', 'moderator') NOT NULL DEFAULT 'super_admin',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_user` (`user_id`),
  CONSTRAINT `fk_admin_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- 13. Notification Preferences (per user & role, persisted in MySQL)
CREATE TABLE IF NOT EXISTS `notification_preferences` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `role` ENUM('employer', 'job_seeker') NOT NULL,
  `prefs_json` JSON NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_notif_prefs_user_role` (`user_id`, `role`),
  CONSTRAINT `fk_notif_prefs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Seed test accounts (password: Password@123)
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `country_code`, `mobile`, `password_hash`, `role`, `onboarding_completed`, `is_active`)
VALUES
  (1, 'Pooja Yadav', 'pooja@acme.com', '+91', '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employer', 1, 1),
  (2, 'Pooja Yadav', 'pooja@example.com', '+91', '9876543211', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'job_seeker', 1, 1),
  (3, 'Priya Nair', 'priya@example.com', '+91', '9876543212', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'job_seeker', 1, 1),
  (4, 'Rohan Shah', 'rohan@example.com', '+91', '9876543213', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'job_seeker', 1, 1),
  (5, 'Neha Patel', 'neha@example.com', '+91', '9876543214', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'job_seeker', 1, 1),
  (6, 'Kabir Singh', 'kabir@example.com', '+91', '9876543215', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'job_seeker', 1, 1),
  (7, 'Admin User', 'admin@hireswipe.local', '+91', '9876543299', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, 1);

INSERT IGNORE INTO `admin_users` (`user_id`, `admin_level`) VALUES (7, 'super_admin');

INSERT IGNORE INTO `employer_profiles` (`user_id`, `company_name`, `industry`, `location`, `website`, `logo`, `about`, `position_title`, `employment_type`, `salary`, `job_details`)
VALUES (1, 'Acme Technologies Ltd.', 'Information Technology', 'Ahmedabad, Gujarat', 'https://acme.com', 'assets/img/company.svg', 'Building modern cloud and recruitment software products for fast-growing teams across India.', 'Senior Full-Stack Developer', 'Full Time', 1200000.00, 'Strong experience in Core PHP, MySQL, REST APIs, and responsive frontend engineering.');

INSERT IGNORE INTO `seeker_profiles` (`user_id`, `dob`, `nationality`, `city`, `qualification`, `experience`, `expected_ctc`, `employment_type`, `industry`, `skills`, `bio`, `photo`, `resume`, `resume_size`, `resume_date`)
VALUES
  (2, '2001-05-14', 'Indian', 'Ahmedabad, Gujarat', 'MCA', '1–3 Years', 750000.00, 'Full Time', 'Web Development', 'PHP, MySQL, JavaScript, HTML5, CSS3, React', 'Passionate Full-Stack PHP & JavaScript developer focused on clean, responsive web applications.', 'assets/img/user.svg', 'Pooja_Yadav_Resume.pdf', '248 KB', '12 Nov 2026'),
  (3, '2000-08-19', 'Indian', 'Bengaluru, Karnataka', 'B.Des', '1–3 Years', 800000.00, 'Full Time', 'Design', 'Figma, Research, Prototyping', 'UI/UX designer focused on clear user flows.', 'assets/img/p2.svg', NULL, NULL, NULL),
  (4, '2001-11-04', 'Indian', 'Pune, Maharashtra', 'B.Sc IT', '1–3 Years', 700000.00, 'Full Time', 'Analytics', 'SQL, Python, Power BI', 'Data analyst experienced in SQL and reporting.', 'assets/img/p3.svg', NULL, NULL, NULL),
  (5, '1999-03-27', 'Indian', 'Surat, Gujarat', 'MBA', '3–5 Years', 650000.00, 'Full Time', 'Marketing', 'SEO, Ads, Analytics', 'Digital marketer focused on growth campaigns.', 'assets/img/p4.svg', NULL, NULL, NULL),
  (6, '1997-07-12', 'Indian', 'Hyderabad, Telangana', 'B.Tech', '5+ Years', 2000000.00, 'Full Time', 'Information Technology', 'AWS, Docker, CI/CD', 'DevOps engineer building reliable cloud pipelines.', 'assets/img/p5.svg', NULL, NULL, NULL);

INSERT IGNORE INTO `jobs` (`id`, `job_code`, `employer_id`, `title`, `company`, `description`, `location`, `employment`, `workplace`, `type`, `exp`, `min_lpa`, `max_lpa`, `skills_json`, `qualification`, `vacancies`, `deadline`, `status`)
VALUES
  (1, 'emp_1', 1, 'Senior Full-Stack Developer', 'Acme Technologies Ltd.', 'Build and scale core web recruitment workflows using PHP, MySQL, and modern JavaScript.', 'Ahmedabad, Gujarat', 'Full Time', 'Hybrid', 'Permanent', '3–5 Years', 12.00, 18.00, '["PHP","MySQL","React","REST API"]', 'B.Tech / MCA', 2, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active'),
  (2, 'emp_2', 1, 'UI/UX Designer', 'Acme Technologies Ltd.', 'Craft responsive web and mobile interfaces for candidates and hiring teams.', 'Bengaluru, Karnataka', 'Full Time', 'Remote', 'Permanent', '1–3 Years', 6.00, 10.00, '["Figma","Design Systems","Prototyping"]', 'B.Des / Graduate', 1, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'active'),
  (3, 'job_1', 1, 'Backend Developer (Node.js & PHP)', 'TechNova Solutions', 'Design high-throughput APIs and backend services powering enterprise hiring tools.', 'Bengaluru, Karnataka', 'Full Time', 'Hybrid', 'Permanent', '1–3 Years', 10.00, 16.00, '["PHP","Node.js","MySQL","REST API"]', 'B.Tech / MCA', 3, DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'active'),
  (4, 'job_2', 1, 'Data Analyst', 'Brightpath Finance', 'Turn financial and customer usage datasets into actionable product insights.', 'Pune, Maharashtra', 'Full Time', 'On-site', 'Permanent', '1–3 Years', 6.00, 9.00, '["SQL","Python","Power BI"]', 'MBA / B.Com / B.Tech', 2, DATE_ADD(CURDATE(), INTERVAL 24 DAY), 'active'),
  (5, 'job_3', 1, 'Frontend Engineer (React & TypeScript)', 'Lumen Studio', 'Build interactive product surfaces, design systems, and smooth web experiences.', 'Mumbai, Maharashtra', 'Full Time', 'Remote', 'Permanent', '1–3 Years', 8.00, 14.00, '["React","TypeScript","HTML5","CSS3"]', 'B.Tech / BCA', 2, DATE_ADD(CURDATE(), INTERVAL 26 DAY), 'active'),
  (6, 'job_4', 1, 'Product Marketing Specialist', 'GreenLeaf Retail', 'Drive go-to-market campaigns, onboarding messaging, and user retention growth.', 'Surat, Gujarat', 'Full Time', 'Hybrid', 'Permanent', '3–5 Years', 7.00, 11.00, '["Growth","Campaigns","Analytics","Content"]', 'MBA / Graduate', 1, DATE_ADD(CURDATE(), INTERVAL 22 DAY), 'active'),
  (7, 'job_5', 1, 'QA & Automation Intern', 'Orbit Media', 'Write automated test scenarios, verify releases, and ensure high product quality.', 'Ahmedabad, Gujarat', 'Internship', 'On-site', 'Temporary', 'Fresher', 2.40, 3.60, '["Testing","QA","Git","SQL"]', 'BCA / B.Sc IT', 4, DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'active');

INSERT IGNORE INTO `saved_jobs` (`seeker_id`, `job_id`) VALUES (2, 3);

INSERT IGNORE INTO `applications` (`id`, `job_id`, `seeker_id`, `status`, `applied_label`)
VALUES (1, 3, 2, 'Under Review', '14 Nov 2026');

INSERT IGNORE INTO `candidate_actions` (`id`, `employer_id`, `seeker_id`, `job_id`, `action`, `invitation_status`, `invitation_message`)
VALUES (1, 1, 2, 1, 'invited', 'Pending', 'Acme Technologies Ltd. would love to invite you to interview for the Senior Full-Stack Developer role.');

INSERT IGNORE INTO `interviews` (`id`, `employer_id`, `seeker_id`, `job_id`, `round_title`, `mode`, `interviewer_name`, `offset_mins`, `duration_mins`, `status`)
VALUES
  (1, 1, 3, 2, 'Technical Round', 'Video call', 'Pooja Yadav', -15, 45, 'Completed'),
  (2, 1, 4, 1, 'Culture & Hiring Fit', 'Phone', 'Pooja Yadav', 180, 30, 'Scheduled'),
  (3, 1, 2, 3, 'Technical Screen', 'Video call', 'Rohan Verma', -20, 45, 'Completed'),
  (4, 1, 2, 1, 'Final Panel', 'Video call', 'Pooja Yadav', 240, 45, 'Scheduled');

INSERT IGNORE INTO `notifications` (`id`, `user_id`, `audience`, `notif_type`, `title`, `description`, `time_label`, `avatar_img`, `is_fresh`, `is_read`)
VALUES
  (1, 1, 'employer', 'match', 'New candidate match', 'Aarav Mehta matched your Senior Full-Stack Developer role.', '10m ago', 'assets/img/n-star.svg', 1, 0),
  (2, 1, 'employer', 'interview', 'Upcoming interview reminder', 'Interview with Rohan Shah scheduled today.', '1h ago', 'assets/img/n-cal.svg', 1, 0),
  (3, 2, 'seeker', 'job', 'New role matching your skills', 'Backend Developer (Node.js & PHP) at TechNova Solutions matches your profile.', '12m ago', 'assets/img/n-job.svg', 1, 0),
  (4, 2, 'seeker', 'app', 'Application status update', 'Your application at TechNova Solutions is Under Review.', '2h ago', 'assets/img/n-star.svg', 1, 0),
  (5, 2, 'seeker', 'interview', 'Interview scheduled', 'Technical interview scheduled with Acme Technologies Ltd.', 'Yesterday', 'assets/img/n-cal.svg', 0, 1);
