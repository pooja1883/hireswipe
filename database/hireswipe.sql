-- HireSwipe MySQL Database Schema & Test Seed Data
-- Database: hireswipe_demo

CREATE DATABASE IF NOT EXISTS `hireswipe_demo`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hireswipe_demo`;
SET time_zone = '+05:30';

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
  `scheduled_at` DATETIME NOT NULL,
  `meeting_link` VARCHAR(500) DEFAULT NULL,
  `venue` VARCHAR(255) DEFAULT NULL,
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

CREATE TABLE IF NOT EXISTS password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS invitations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employer_id INT UNSIGNED NOT NULL,
  seeker_id INT UNSIGNED NOT NULL,
  job_id INT UNSIGNED NOT NULL,
  invitation_status ENUM('Pending','Accepted','Rejected') NOT NULL DEFAULT 'Pending',
  invitation_message TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invitation (job_id,seeker_id),
  FOREIGN KEY (employer_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (seeker_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SET FOREIGN_KEY_CHECKS = 1;

-- Seed test accounts (password: Password@123)
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `country_code`, `mobile`, `password_hash`, `role`, `onboarding_completed`, `is_active`)
VALUES
  (1, 'Pooja Yadav', 'pooja@acme.com', '+91', '9876543210', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'employer', 1, 1),
  (2, 'Pooja Yadav', 'pooja@example.com', '+91', '9876543211', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (3, 'Priya Nair', 'priya@example.com', '+91', '9876543212', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (4, 'Rohan Shah', 'rohan@example.com', '+91', '9876543213', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (5, 'Neha Patel', 'neha@example.com', '+91', '9876543214', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (6, 'Kabir Singh', 'kabir@example.com', '+91', '9876543215', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (7, 'Admin User', 'admin@hireswipe.local', '+91', '9876543299', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'admin', 1, 1);

INSERT IGNORE INTO `admin_users` (`user_id`, `admin_level`) VALUES (7, 'super_admin');

INSERT IGNORE INTO `employer_profiles` (`user_id`, `company_name`, `industry`, `location`, `website`, `logo`, `about`, `position_title`, `employment_type`, `salary`, `job_details`)
VALUES (1, 'Acme Technologies Ltd.', 'Information Technology', 'Ahmedabad, Gujarat', 'https://acme.com', 'assets/img/company.svg', 'Building modern cloud and recruitment software products for fast-growing teams across India.', 'Senior Full-Stack Developer', 'Full Time', 1200000.00, 'Strong experience in Core PHP, MySQL, REST APIs, and responsive frontend engineering.');

INSERT IGNORE INTO `seeker_profiles` (`user_id`, `dob`, `nationality`, `city`, `qualification`, `experience`, `expected_ctc`, `employment_type`, `industry`, `skills`, `bio`, `photo`, `resume`, `resume_size`, `resume_date`)
VALUES
  (2, '2001-05-14', 'Indian', 'Ahmedabad, Gujarat', 'MCA', '1–3 Years', 750000.00, 'Full Time', 'Web Development', 'PHP, MySQL, JavaScript, HTML5, CSS3, React', 'Passionate Full-Stack PHP & JavaScript developer focused on clean, responsive web applications.', 'assets/img/user.svg', NULL, NULL, NULL),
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

INSERT IGNORE INTO invitations (employer_id,seeker_id,job_id,invitation_status,invitation_message) SELECT employer_id,seeker_id,job_id,invitation_status,invitation_message FROM candidate_actions WHERE action='invited' AND job_id IS NOT NULL;

INSERT IGNORE INTO `interviews` (`id`, `employer_id`, `seeker_id`, `job_id`, `round_title`, `mode`, `interviewer_name`, `scheduled_at`, `duration_mins`, `status`)
VALUES
  (1, 1, 3, 2, 'Technical Round', 'Video call', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL -15 MINUTE), 45, 'Completed'),
  (2, 1, 4, 1, 'Culture & Hiring Fit', 'Phone', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL 180 MINUTE), 30, 'Scheduled'),
  (3, 1, 2, 3, 'Technical Screen', 'Video call', 'Rohan Verma', DATE_ADD(NOW(), INTERVAL -20 MINUTE), 45, 'Completed'),
  (4, 1, 2, 1, 'Final Panel', 'Video call', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL 240 MINUTE), 45, 'Scheduled');

INSERT IGNORE INTO `notifications` (`id`, `user_id`, `audience`, `notif_type`, `title`, `description`, `time_label`, `avatar_img`, `is_fresh`, `is_read`)
VALUES
  (1, 1, 'employer', 'match', 'New candidate match', 'Aarav Mehta matched your Senior Full-Stack Developer role.', '10m ago', 'assets/img/n-star.svg', 1, 0),
  (2, 1, 'employer', 'interview', 'Upcoming interview reminder', 'Interview with Rohan Shah scheduled today.', '1h ago', 'assets/img/n-cal.svg', 1, 0),
  (3, 2, 'seeker', 'job', 'New role matching your skills', 'Backend Developer (Node.js & PHP) at TechNova Solutions matches your profile.', '12m ago', 'assets/img/n-job.svg', 1, 0),
  (4, 2, 'seeker', 'app', 'Application status update', 'Your application at TechNova Solutions is Under Review.', '2h ago', 'assets/img/n-star.svg', 1, 0),
  (5, 2, 'seeker', 'interview', 'Interview scheduled', 'Technical interview scheduled with Acme Technologies Ltd.', 'Yesterday', 'assets/img/n-cal.svg', 0, 1);

-- Expanded fictional classroom demo dataset (no active OTP or reset tokens).
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `country_code`, `mobile`, `password_hash`, `role`, `onboarding_completed`, `is_active`) VALUES
  (8, 'Anjali Desai', 'anjali@novacrest.example', '+91', '9876543308', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'employer', 1, 1),
  (9, 'Vikram Rao', 'vikram@bluepeak.example', '+91', '9876543309', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'employer', 1, 1),
  (10, 'Meera Iyer', 'meera@pixelgrove.example', '+91', '9876543310', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'employer', 1, 1),
  (11, 'Aarav Mehta', 'aarav@example.com', '+91', '9876543311', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (12, 'Ishita Sharma', 'ishita@example.com', '+91', '9876543312', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (13, 'Dhruv Patel', 'dhruv@example.com', '+91', '9876543313', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (14, 'Sneha Kulkarni', 'sneha@example.com', '+91', '9876543314', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (15, 'Arjun Verma', 'arjun@example.com', '+91', '9876543315', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (16, 'Riya Joshi', 'riya@example.com', '+91', '9876543316', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (17, 'Yash Shah', 'yash@example.com', '+91', '9876543317', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (18, 'Ananya Singh', 'ananya@example.com', '+91', '9876543318', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (19, 'Kunal Nair', 'kunal@example.com', '+91', '9876543319', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1),
  (20, 'Tara Menon', 'tara@example.com', '+91', '9876543320', '$2y$12$4dIsFSaKJvChTIQz4l3kbusd6UGX6GCXXjwKr2RMW9/1kE9qifVza', 'job_seeker', 1, 1);

INSERT IGNORE INTO `employer_profiles` (`user_id`, `company_name`, `industry`, `location`, `website`, `logo`, `about`, `position_title`, `employment_type`, `salary`, `job_details`) VALUES
  (8, 'NovaCrest Digital', 'Information Technology', 'Ahmedabad, Gujarat', 'https://novacrest.example', 'assets/img/company.svg', 'Build accessible web applications and internal tools.', 'PHP Developer', 'Full Time', 850000, 'Build accessible web applications and internal tools.'),
  (9, 'BluePeak Analytics', 'Analytics', 'Pune, Maharashtra', 'https://bluepeak.example', 'assets/img/company.svg', 'Deliver clear dashboards and actionable data insights.', 'Data Analyst', 'Full Time', 950000, 'Deliver clear dashboards and actionable data insights.'),
  (10, 'PixelGrove Creative', 'Design', 'Bengaluru, Karnataka', 'https://pixelgrove.example', 'assets/img/company.svg', 'Craft intuitive product experiences for growing teams.', 'UI/UX Designer', 'Full Time', 850000, 'Craft intuitive product experiences for growing teams.');

INSERT IGNORE INTO `seeker_profiles` (`user_id`, `dob`, `nationality`, `city`, `qualification`, `experience`, `expected_ctc`, `employment_type`, `industry`, `skills`, `bio`, `photo`, `resume`, `resume_size`, `resume_date`) VALUES
  (11, '2001-03-12', 'Indian', 'Ahmedabad, Gujarat', 'MCA', '1–3 Years', 800000, 'Full Time', 'Web Development', 'PHP, MySQL, JavaScript, React', 'Full-stack developer building reliable web apps.', 'assets/img/p4.svg', 'uploads/resumes/demo_resume_11.pdf', '2.1 KB', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 0 DAY), '%d %b %Y')),
  (12, '2002-05-19', 'Indian', 'Bengaluru, Karnataka', 'B.Des', '1–3 Years', 700000, 'Full Time', 'Design', 'Figma, Prototyping, User Research, Accessibility', 'Product designer focused on accessible interfaces.', 'assets/img/p5.svg', 'uploads/resumes/demo_resume_12.pdf', '2.2 KB', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 0 DAY), '%d %b %Y')),
  (13, '2003-08-24', 'Indian', 'Surat, Gujarat', 'BCA', 'Fresher', 420000, 'Internship', 'Quality Assurance', 'Testing, SQL, Git, Python', 'Entry-level QA candidate with software testing projects.', 'assets/img/p6.svg', NULL, NULL, NULL),
  (14, '2000-09-10', 'Indian', 'Pune, Maharashtra', 'B.Sc IT', '1–3 Years', 780000, 'Full Time', 'Analytics', 'SQL, Python, Power BI, Excel', 'Data analyst interested in business intelligence.', 'assets/img/p7.svg', 'uploads/resumes/demo_resume_14.pdf', '2.1 KB', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 0 DAY), '%d %b %Y')),
  (15, '1998-02-21', 'Indian', 'Hyderabad, Telangana', 'B.Tech', '3–5 Years', 1550000, 'Full Time', 'Information Technology', 'AWS, Docker, CI/CD, Linux', 'Cloud engineer supporting reliable deployments.', 'assets/img/p8.svg', NULL, NULL, NULL),
  (16, '2001-07-14', 'Indian', 'Mumbai, Maharashtra', 'B.Tech', '1–3 Years', 900000, 'Full Time', 'Web Development', 'React, TypeScript, HTML5, CSS3', 'Frontend developer with responsive UI experience.', 'assets/img/p1.svg', 'uploads/resumes/demo_resume_16.pdf', '2.1 KB', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 0 DAY), '%d %b %Y')),
  (17, '2003-12-04', 'Indian', 'Vadodara, Gujarat', 'BCA', 'Fresher', 360000, 'Internship', 'Web Development', 'HTML5, CSS3, JavaScript, PHP', 'Recent graduate seeking a web development internship.', 'assets/img/p2.svg', NULL, NULL, NULL),
  (18, '1999-11-06', 'Indian', 'Delhi NCR', 'MBA', '3–5 Years', 980000, 'Full Time', 'Marketing', 'SEO, Analytics, Content, Campaigns', 'Marketing specialist with campaign reporting experience.', 'assets/img/p3.svg', NULL, NULL, NULL),
  (19, '2000-04-17', 'Indian', 'Kochi, Kerala', 'B.Tech', '1–3 Years', 850000, 'Full Time', 'Information Technology', 'Node.js, REST API, SQL, Git', 'Backend developer interested in APIs and databases.', 'assets/img/p4.svg', NULL, NULL, NULL),
  (20, '2002-06-25', 'Indian', 'Chennai, Tamil Nadu', 'B.Com', 'Fresher', 450000, 'Full Time', 'Finance', 'Excel, SQL, Accounting, Reporting', 'Finance graduate interested in reporting and analysis.', 'assets/img/p5.svg', NULL, NULL, NULL);

UPDATE seeker_profiles SET resume='uploads/resumes/demo_resume_2.pdf', resume_size='2.1 KB', resume_date=DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 0 DAY), '%d %b %Y') WHERE user_id=2 AND resume IS NULL;

INSERT IGNORE INTO `jobs` (`id`, `job_code`, `employer_id`, `title`, `job_category`, `company`, `description`, `location`, `employment`, `workplace`, `type`, `exp`, `min_lpa`, `max_lpa`, `skills_json`, `qualification`, `vacancies`, `deadline`, `status`) VALUES
  (8, 'demo_8', 1, 'PHP Developer', 'Backend Engineering', 'Acme Technologies Ltd.', 'Join our team as a PHP Developer. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: PHP, MySQL, JavaScript.', 'Ahmedabad, Gujarat', 'Full Time', 'Hybrid', 'Permanent', '1–3 Years', 6, 10, '["PHP", "MySQL", "JavaScript"]', 'Graduate', 3, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active'),
  (9, 'demo_9', 1, 'Software Testing Intern', 'QA & Testing', 'Acme Technologies Ltd.', 'Join our team as a Software Testing Intern. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: Testing, SQL, Git.', 'Ahmedabad, Gujarat', 'Internship', 'On-site', 'Temporary', 'Fresher', 2.4, 3.6, '["Testing", "SQL", "Git"]', 'Graduate', 4, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'active'),
  (10, 'demo_10', 1, 'Project Coordinator', 'Operations', 'Acme Technologies Ltd.', 'Join our team as a Project Coordinator. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: Excel, Communication, Analytics.', 'Surat, Gujarat', 'Full Time', 'On-site', 'Permanent', '1–3 Years', 4, 6, '["Excel", "Communication", "Analytics"]', 'Graduate', 1, DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'closed'),
  (11, 'demo_11', 8, 'Junior Web Developer', 'Frontend Engineering', 'NovaCrest Digital', 'Join our team as a Junior Web Developer. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: HTML5, CSS3, JavaScript, PHP.', 'Ahmedabad, Gujarat', 'Full Time', 'Hybrid', 'Permanent', 'Fresher', 4, 7, '["HTML5", "CSS3", "JavaScript", "PHP"]', 'BCA', 3, DATE_ADD(CURDATE(), INTERVAL 35 DAY), 'active'),
  (12, 'demo_12', 8, 'Cloud Engineer', 'DevOps & Cloud', 'NovaCrest Digital', 'Join our team as a Cloud Engineer. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: AWS, Docker, CI/CD, Linux.', 'Hyderabad, Telangana', 'Full Time', 'Remote', 'Permanent', '3–5 Years', 12, 18, '["AWS", "Docker", "CI/CD", "Linux"]', 'B.Tech', 2, DATE_ADD(CURDATE(), INTERVAL 28 DAY), 'active'),
  (13, 'demo_13', 8, 'Backend API Engineer', 'Backend Engineering', 'NovaCrest Digital', 'Join our team as a Backend API Engineer. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: Node.js, REST API, SQL.', 'Vadodara, Gujarat', 'Full Time', 'Hybrid', 'Permanent', '1–3 Years', 7, 11, '["Node.js", "REST API", "SQL"]', 'Graduate', 2, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'active'),
  (14, 'demo_14', 8, 'Junior Developer Intern', 'Software Development', 'NovaCrest Digital', 'Join our team as a Junior Developer Intern. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: PHP, MySQL, Git.', 'Ahmedabad, Gujarat', 'Internship', 'On-site', 'Temporary', 'Fresher', 2, 3, '["PHP", "MySQL", "Git"]', 'BCA', 3, DATE_ADD(CURDATE(), INTERVAL -5 DAY), 'expired'),
  (15, 'demo_15', 9, 'Business Intelligence Analyst', 'Data & Analytics', 'BluePeak Analytics', 'Join our team as a Business Intelligence Analyst. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: SQL, Power BI, Excel.', 'Pune, Maharashtra', 'Full Time', 'Hybrid', 'Permanent', '1–3 Years', 7, 11, '["SQL", "Power BI", "Excel"]', 'Graduate', 3, DATE_ADD(CURDATE(), INTERVAL 31 DAY), 'active'),
  (16, 'demo_16', 9, 'Junior Financial Analyst', 'Finance & Accounting', 'BluePeak Analytics', 'Join our team as a Junior Financial Analyst. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: Excel, Accounting, Reporting.', 'Chennai, Tamil Nadu', 'Full Time', 'On-site', 'Permanent', 'Fresher', 4, 6, '["Excel", "Accounting", "Reporting"]', 'B.Com', 2, DATE_ADD(CURDATE(), INTERVAL 26 DAY), 'active'),
  (17, 'demo_17', 9, 'Data Science Intern', 'Data & Analytics', 'BluePeak Analytics', 'Join our team as a Data Science Intern. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: Python, SQL, Analytics.', 'Pune, Maharashtra', 'Internship', 'Hybrid', 'Temporary', 'Fresher', 3, 4.5, '["Python", "SQL", "Analytics"]', 'Graduate', 2, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active'),
  (18, 'demo_18', 9, 'Analytics Lead', 'Data & Analytics', 'BluePeak Analytics', 'Join our team as a Analytics Lead. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: SQL, Python, Analytics.', 'Mumbai, Maharashtra', 'Full Time', 'Remote', 'Permanent', '5+ Years', 18, 24, '["SQL", "Python", "Analytics"]', 'Graduate', 1, DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'closed'),
  (19, 'demo_19', 10, 'Product Designer', 'UI/UX Design', 'PixelGrove Creative', 'Join our team as a Product Designer. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: Figma, Prototyping, User Research.', 'Bengaluru, Karnataka', 'Full Time', 'Hybrid', 'Permanent', '1–3 Years', 7, 11, '["Figma", "Prototyping", "User Research"]', 'B.Des', 2, DATE_ADD(CURDATE(), INTERVAL 32 DAY), 'active'),
  (20, 'demo_20', 10, 'React UI Developer', 'Frontend Engineering', 'PixelGrove Creative', 'Join our team as a React UI Developer. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: React, TypeScript, CSS3.', 'Mumbai, Maharashtra', 'Full Time', 'Remote', 'Permanent', '1–3 Years', 8, 13, '["React", "TypeScript", "CSS3"]', 'Graduate', 2, DATE_ADD(CURDATE(), INTERVAL 23 DAY), 'active'),
  (21, 'demo_21', 10, 'Digital Marketing Executive', 'Digital Marketing', 'PixelGrove Creative', 'Join our team as a Digital Marketing Executive. Work on practical projects, collaborate with mentors and deliver reliable results. Skills: SEO, Analytics, Campaigns.', 'Delhi NCR', 'Full Time', 'Hybrid', 'Permanent', '3–5 Years', 7, 10, '["SEO", "Analytics", "Campaigns"]', 'MBA', 2, DATE_ADD(CURDATE(), INTERVAL 21 DAY), 'active');

INSERT IGNORE INTO `applications` (`id`, `job_id`, `seeker_id`, `status`, `applied_label`, `created_at`) VALUES
  (2, 1, 11, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -1440 MINUTE)),
  (3, 2, 12, 'Interview Scheduled', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -2880 MINUTE)),
  (4, 4, 14, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -3 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -4320 MINUTE)),
  (5, 5, 16, 'Accepted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -4 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -5760 MINUTE)),
  (6, 6, 18, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -5 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -7200 MINUTE)),
  (7, 7, 13, 'Rejected', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -6 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -8640 MINUTE)),
  (8, 8, 2, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -7 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -10080 MINUTE)),
  (9, 8, 11, 'Interview Scheduled', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -8 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -11520 MINUTE)),
  (10, 8, 17, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -12960 MINUTE)),
  (11, 9, 13, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -1440 MINUTE)),
  (12, 9, 17, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -2880 MINUTE)),
  (13, 10, 18, 'Rejected', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -3 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -4320 MINUTE)),
  (14, 11, 2, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -4 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -5760 MINUTE)),
  (15, 11, 11, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -5 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -7200 MINUTE)),
  (16, 11, 17, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -6 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -8640 MINUTE)),
  (17, 12, 6, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -7 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -10080 MINUTE)),
  (18, 12, 15, 'Interview Scheduled', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -8 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -11520 MINUTE)),
  (19, 13, 19, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -12960 MINUTE)),
  (20, 13, 11, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -1440 MINUTE)),
  (21, 14, 17, 'Rejected', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -2880 MINUTE)),
  (22, 15, 4, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -3 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -4320 MINUTE)),
  (23, 15, 14, 'Interview Scheduled', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -4 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -5760 MINUTE)),
  (24, 15, 20, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -5 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -7200 MINUTE)),
  (25, 16, 20, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -6 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -8640 MINUTE)),
  (26, 17, 13, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -7 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -10080 MINUTE)),
  (27, 17, 14, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -8 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -11520 MINUTE)),
  (28, 18, 4, 'Rejected', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -9 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -12960 MINUTE)),
  (29, 19, 3, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -1 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -1440 MINUTE)),
  (30, 19, 12, 'Interview Scheduled', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -2 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -2880 MINUTE)),
  (31, 20, 16, 'Applied', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -3 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -4320 MINUTE)),
  (32, 20, 2, 'Shortlisted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -4 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -5760 MINUTE)),
  (33, 21, 5, 'Under Review', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -5 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -7200 MINUTE)),
  (34, 21, 18, 'Accepted', DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL -6 DAY), '%d %b %Y'), DATE_ADD(NOW(), INTERVAL -8640 MINUTE));

INSERT IGNORE INTO `job_actions` (`seeker_id`, `job_id`, `action`) VALUES
  (2, 3, 'applied'),
  (11, 1, 'applied'),
  (12, 2, 'applied'),
  (14, 4, 'applied'),
  (16, 5, 'applied'),
  (18, 6, 'applied'),
  (13, 7, 'applied'),
  (2, 8, 'applied'),
  (11, 8, 'applied'),
  (17, 8, 'applied'),
  (13, 9, 'applied'),
  (17, 9, 'applied'),
  (18, 10, 'applied'),
  (2, 11, 'applied'),
  (11, 11, 'applied'),
  (17, 11, 'applied'),
  (6, 12, 'applied'),
  (15, 12, 'applied'),
  (19, 13, 'applied'),
  (11, 13, 'applied'),
  (17, 14, 'applied'),
  (4, 15, 'applied'),
  (14, 15, 'applied'),
  (20, 15, 'applied'),
  (20, 16, 'applied'),
  (13, 17, 'applied'),
  (14, 17, 'applied'),
  (4, 18, 'applied'),
  (3, 19, 'applied'),
  (12, 19, 'applied'),
  (16, 20, 'applied'),
  (2, 20, 'applied'),
  (5, 21, 'applied'),
  (18, 21, 'applied'),
  (2, 10, 'skipped'),
  (11, 6, 'skipped'),
  (12, 9, 'skipped'),
  (17, 18, 'skipped');

INSERT IGNORE INTO `saved_jobs` (`seeker_id`, `job_id`) VALUES
  (2, 8),
  (2, 11),
  (2, 20),
  (11, 8),
  (11, 13),
  (12, 2),
  (12, 19),
  (13, 9),
  (14, 15),
  (15, 12),
  (16, 20),
  (17, 11),
  (18, 21),
  (19, 13),
  (20, 16);

INSERT IGNORE INTO `invitations` (`employer_id`, `seeker_id`, `job_id`, `invitation_status`, `invitation_message`) VALUES
  (1, 11, 8, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (1, 12, 2, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (1, 13, 9, 'Pending', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (1, 16, 5, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (8, 2, 11, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (8, 15, 12, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (8, 19, 13, 'Pending', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (8, 17, 11, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (9, 14, 15, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (9, 20, 16, 'Pending', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (9, 13, 17, 'Rejected', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (10, 12, 19, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (10, 16, 20, 'Pending', 'Your profile matches this role. We would like to invite you to discuss the opportunity.'),
  (10, 18, 21, 'Accepted', 'Your profile matches this role. We would like to invite you to discuss the opportunity.');

INSERT IGNORE INTO `candidate_actions` (`employer_id`, `seeker_id`, `job_id`, `action`) VALUES
  (1, 11, 8, 'accepted'),
  (1, 12, 2, 'accepted'),
  (1, 13, 9, 'accepted'),
  (1, 15, NULL, 'rejected'),
  (8, 15, 12, 'accepted'),
  (8, 19, 13, 'accepted'),
  (9, 14, 15, 'accepted'),
  (9, 20, 16, 'accepted'),
  (10, 12, 19, 'accepted'),
  (10, 16, 20, 'accepted');

INSERT IGNORE INTO `interviews` (`id`, `employer_id`, `seeker_id`, `job_id`, `round_title`, `mode`, `interviewer_name`, `scheduled_at`, `venue`, `duration_mins`, `status`) VALUES
  (5, 1, 2, 8, 'Technical discussion', 'Phone', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL 1440 MINUTE), 'Practice interview; no real call or venue.', 30, 'Scheduled'),
  (6, 1, 11, 8, 'Technical assessment', 'Technical Assessment', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL 2880 MINUTE), 'Practice interview; no real call or venue.', 60, 'Scheduled'),
  (7, 1, 12, 2, 'Portfolio review', 'In-person', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL 4320 MINUTE), 'Demo office reception (simulation only)', 45, 'Scheduled'),
  (8, 1, 13, 7, 'QA assessment', 'Technical Assessment', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL -2880 MINUTE), 'Practice interview; no real call or venue.', 45, 'Completed'),
  (9, 8, 15, 12, 'Cloud architecture', 'Phone', 'Anjali Desai', DATE_ADD(NOW(), INTERVAL 120 MINUTE), 'Practice interview; no real call or venue.', 45, 'Scheduled'),
  (10, 8, 17, 11, 'Introduction', 'Phone', 'Anjali Desai', DATE_ADD(NOW(), INTERVAL -1440 MINUTE), 'Practice interview; no real call or venue.', 30, 'Cancelled'),
  (11, 9, 14, 15, 'Dashboard case study', 'In-person', 'Vikram Rao', DATE_ADD(NOW(), INTERVAL 1440 MINUTE), 'Demo office reception (simulation only)', 45, 'Scheduled'),
  (12, 9, 4, 15, 'SQL assessment', 'Technical Assessment', 'Vikram Rao', DATE_ADD(NOW(), INTERVAL -2880 MINUTE), 'Practice interview; no real call or venue.', 60, 'Completed'),
  (13, 10, 12, 19, 'Design presentation', 'In-person', 'Meera Iyer', DATE_ADD(NOW(), INTERVAL 2880 MINUTE), 'Demo office reception (simulation only)', 45, 'Rescheduled'),
  (14, 10, 16, 20, 'Frontend discussion', 'Phone', 'Meera Iyer', DATE_ADD(NOW(), INTERVAL 4320 MINUTE), 'Practice interview; no real call or venue.', 30, 'Scheduled'),
  (15, 10, 18, 21, 'Campaign review', 'Phone', 'Meera Iyer', DATE_ADD(NOW(), INTERVAL -4320 MINUTE), 'Practice interview; no real call or venue.', 30, 'Completed'),
  (16, 1, 16, 5, 'Final panel', 'Phone', 'Pooja Yadav', DATE_ADD(NOW(), INTERVAL -5760 MINUTE), 'Practice interview; no real call or venue.', 30, 'Completed');

INSERT IGNORE INTO `notifications` (`id`, `user_id`, `audience`, `notif_type`, `title`, `description`, `time_label`, `avatar_img`, `is_fresh`, `is_read`, `created_at`) VALUES
  (6, 11, 'seeker', 'app', 'Application update', 'Your application for Senior Full-Stack Developer is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -30 MINUTE)),
  (7, 12, 'seeker', 'app', 'Application update', 'Your application for UI/UX Designer is Interview Scheduled.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -60 MINUTE)),
  (8, 14, 'seeker', 'app', 'Application update', 'Your application for Data Analyst is Under Review.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -90 MINUTE)),
  (9, 16, 'seeker', 'app', 'Application update', 'Your application for Frontend Engineer is Accepted.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -120 MINUTE)),
  (10, 18, 'seeker', 'app', 'Application update', 'Your application for Product Marketing Specialist is Applied.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -150 MINUTE)),
  (11, 13, 'seeker', 'app', 'Application update', 'Your application for QA & Automation Intern is Rejected.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -180 MINUTE)),
  (12, 2, 'seeker', 'app', 'Application update', 'Your application for PHP Developer is Applied.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -210 MINUTE)),
  (13, 11, 'seeker', 'app', 'Application update', 'Your application for PHP Developer is Interview Scheduled.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -240 MINUTE)),
  (14, 17, 'seeker', 'app', 'Application update', 'Your application for PHP Developer is Under Review.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -270 MINUTE)),
  (15, 13, 'seeker', 'app', 'Application update', 'Your application for Software Testing Intern is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -300 MINUTE)),
  (16, 17, 'seeker', 'app', 'Application update', 'Your application for Software Testing Intern is Applied.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -330 MINUTE)),
  (17, 18, 'seeker', 'app', 'Application update', 'Your application for Project Coordinator is Rejected.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -360 MINUTE)),
  (18, 2, 'seeker', 'app', 'Application update', 'Your application for Junior Web Developer is Under Review.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -390 MINUTE)),
  (19, 11, 'seeker', 'app', 'Application update', 'Your application for Junior Web Developer is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -420 MINUTE)),
  (20, 17, 'seeker', 'app', 'Application update', 'Your application for Junior Web Developer is Applied.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -450 MINUTE)),
  (21, 6, 'seeker', 'app', 'Application update', 'Your application for Cloud Engineer is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -480 MINUTE)),
  (22, 15, 'seeker', 'app', 'Application update', 'Your application for Cloud Engineer is Interview Scheduled.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -510 MINUTE)),
  (23, 19, 'seeker', 'app', 'Application update', 'Your application for Backend API Engineer is Under Review.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -540 MINUTE)),
  (24, 11, 'seeker', 'app', 'Application update', 'Your application for Backend API Engineer is Applied.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -570 MINUTE)),
  (25, 17, 'seeker', 'app', 'Application update', 'Your application for Junior Developer Intern is Rejected.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -600 MINUTE)),
  (26, 4, 'seeker', 'app', 'Application update', 'Your application for Business Intelligence Analyst is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -30 MINUTE)),
  (27, 14, 'seeker', 'app', 'Application update', 'Your application for Business Intelligence Analyst is Interview Scheduled.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -60 MINUTE)),
  (28, 20, 'seeker', 'app', 'Application update', 'Your application for Business Intelligence Analyst is Applied.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -90 MINUTE)),
  (29, 20, 'seeker', 'app', 'Application update', 'Your application for Junior Financial Analyst is Under Review.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -120 MINUTE)),
  (30, 13, 'seeker', 'app', 'Application update', 'Your application for Data Science Intern is Applied.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -150 MINUTE)),
  (31, 14, 'seeker', 'app', 'Application update', 'Your application for Data Science Intern is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -180 MINUTE)),
  (32, 4, 'seeker', 'app', 'Application update', 'Your application for Analytics Lead is Rejected.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -210 MINUTE)),
  (33, 3, 'seeker', 'app', 'Application update', 'Your application for Product Designer is Under Review.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -240 MINUTE)),
  (34, 12, 'seeker', 'app', 'Application update', 'Your application for Product Designer is Interview Scheduled.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -270 MINUTE)),
  (35, 16, 'seeker', 'app', 'Application update', 'Your application for React UI Developer is Applied.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -300 MINUTE)),
  (36, 2, 'seeker', 'app', 'Application update', 'Your application for React UI Developer is Shortlisted.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -330 MINUTE)),
  (37, 5, 'seeker', 'app', 'Application update', 'Your application for Digital Marketing Executive is Under Review.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -360 MINUTE)),
  (38, 18, 'seeker', 'app', 'Application update', 'Your application for Digital Marketing Executive is Accepted.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -390 MINUTE)),
  (39, 1, 'employer', 'match', 'Candidate application', 'Aarav Mehta applied for Senior Full-Stack Developer.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -420 MINUTE)),
  (40, 1, 'employer', 'match', 'Candidate application', 'Ishita Sharma applied for UI/UX Designer.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -450 MINUTE)),
  (41, 1, 'employer', 'match', 'Candidate application', 'Sneha Kulkarni applied for Data Analyst.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -480 MINUTE)),
  (42, 1, 'employer', 'match', 'Candidate application', 'Riya Joshi applied for Frontend Engineer.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -510 MINUTE)),
  (43, 1, 'employer', 'match', 'Candidate application', 'Ananya Singh applied for Product Marketing Specialist.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -540 MINUTE)),
  (44, 1, 'employer', 'match', 'Candidate application', 'Dhruv Patel applied for QA & Automation Intern.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -570 MINUTE)),
  (45, 1, 'employer', 'match', 'Candidate application', 'Pooja Yadav applied for PHP Developer.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -600 MINUTE)),
  (46, 1, 'employer', 'match', 'Candidate application', 'Aarav Mehta applied for PHP Developer.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -30 MINUTE)),
  (47, 1, 'employer', 'match', 'Candidate application', 'Yash Shah applied for PHP Developer.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -60 MINUTE)),
  (48, 1, 'employer', 'match', 'Candidate application', 'Dhruv Patel applied for Software Testing Intern.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -90 MINUTE)),
  (49, 1, 'employer', 'match', 'Candidate application', 'Yash Shah applied for Software Testing Intern.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -120 MINUTE)),
  (50, 1, 'employer', 'match', 'Candidate application', 'Ananya Singh applied for Project Coordinator.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -150 MINUTE)),
  (51, 8, 'employer', 'match', 'Candidate application', 'Pooja Yadav applied for Junior Web Developer.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -180 MINUTE)),
  (52, 8, 'employer', 'match', 'Candidate application', 'Aarav Mehta applied for Junior Web Developer.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -210 MINUTE)),
  (53, 8, 'employer', 'match', 'Candidate application', 'Yash Shah applied for Junior Web Developer.', 'Demo update', 'assets/img/n-star.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -240 MINUTE)),
  (54, 8, 'employer', 'match', 'Candidate application', 'Kabir Singh applied for Cloud Engineer.', 'Demo update', 'assets/img/n-star.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -270 MINUTE)),
  (55, 2, 'seeker', 'interview', 'Interview update', 'Technical discussion for PHP Developer: Scheduled.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -300 MINUTE)),
  (56, 11, 'seeker', 'interview', 'Interview update', 'Technical assessment for PHP Developer: Scheduled.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -330 MINUTE)),
  (57, 12, 'seeker', 'interview', 'Interview update', 'Portfolio review for UI/UX Designer: Scheduled.', 'Demo update', 'assets/img/n-cal.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -360 MINUTE)),
  (58, 13, 'seeker', 'interview', 'Interview update', 'QA assessment for QA & Automation Intern: Completed.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -390 MINUTE)),
  (59, 15, 'seeker', 'interview', 'Interview update', 'Cloud architecture for Cloud Engineer: Scheduled.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -420 MINUTE)),
  (60, 17, 'seeker', 'interview', 'Interview update', 'Introduction for Junior Web Developer: Cancelled.', 'Demo update', 'assets/img/n-cal.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -450 MINUTE)),
  (61, 14, 'seeker', 'interview', 'Interview update', 'Dashboard case study for Business Intelligence Analyst: Scheduled.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -480 MINUTE)),
  (62, 4, 'seeker', 'interview', 'Interview update', 'SQL assessment for Business Intelligence Analyst: Completed.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -510 MINUTE)),
  (63, 12, 'seeker', 'interview', 'Interview update', 'Design presentation for Product Designer: Rescheduled.', 'Demo update', 'assets/img/n-cal.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -540 MINUTE)),
  (64, 16, 'seeker', 'interview', 'Interview update', 'Frontend discussion for React UI Developer: Scheduled.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -570 MINUTE)),
  (65, 18, 'seeker', 'interview', 'Interview update', 'Campaign review for Digital Marketing Executive: Completed.', 'Demo update', 'assets/img/n-cal.svg', 1, 0, DATE_ADD(NOW(), INTERVAL -600 MINUTE)),
  (66, 16, 'seeker', 'interview', 'Interview update', 'Final panel for Frontend Engineer: Completed.', 'Demo update', 'assets/img/n-cal.svg', 0, 1, DATE_ADD(NOW(), INTERVAL -30 MINUTE));

-- No password-reset or OTP verification rows are seeded: these are generated on demand.

-- ============================================================================
-- Phase 1 Client Requirements Schema Extensions
-- ============================================================================

-- Reference table: Industries (Section 9.1)
CREATE TABLE IF NOT EXISTS `industries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_industries_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `industries` (`name`, `description`) VALUES
  ('Consulting & Strategy', 'Business consulting, management advisory and corporate strategy'),
  ('Design & Architecture', 'Graphic design, UI/UX, architecture and creative studios'),
  ('Education & Training', 'Schools, universities, EdTech and corporate training'),
  ('Engineering', 'Civil, mechanical, electrical and software engineering'),
  ('Farming, Animal & Conservation', 'Agriculture, veterinary, wildlife and environmental conservation'),
  ('Government & Defence', 'Public sector, civil services and defence'),
  ('Healthcare & Medical', 'Hospitals, clinics, pharmaceuticals and allied health'),
  ('Hospitality & Tourism', 'Hotels, restaurants, travel and event management'),
  ('Human Resources & Recruitment', 'Talent acquisition, people operations and HR services'),
  ('Information & Communication Technology', 'Software, IT infrastructure, cloud and telecommunications'),
  ('Insurance & Superannuation', 'Insurance underwriting, claims and retirement funds'),
  ('Legal', 'Law firms, corporate legal and compliance'),
  ('Manufacturing, Transport & Logistics', 'Production, supply chain, warehousing and freight'),
  ('Marketing & Communications', 'Digital marketing, PR, brand and communications'),
  ('Mining, Resources & Energy', 'Oil, gas, renewables and natural resources'),
  ('Real Estate & Property', 'Property management, sales, leasing and development'),
  ('Retail & Consumer Products', 'E-commerce, brick-and-mortar retail and FMCG'),
  ('Sales', 'B2B, B2C, enterprise sales and business development');

-- Employer profile extensions: contact_number, company_email, latitude, longitude
ALTER TABLE `employer_profiles`
  ADD COLUMN `contact_number` VARCHAR(30) DEFAULT NULL AFTER `location`,
  ADD COLUMN `company_email` VARCHAR(160) DEFAULT NULL AFTER `contact_number`,
  ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `company_email`,
  ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`;

-- Job seeker profile extensions: age, latitude, longitude, multi-select industries, company prefs, work_type, cv_name
ALTER TABLE `seeker_profiles`
  ADD COLUMN `age` TINYINT UNSIGNED DEFAULT NULL AFTER `dob`,
  ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `city`,
  ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`,
  ADD COLUMN `industries_json` JSON DEFAULT NULL AFTER `industry`,
  ADD COLUMN `company_prefs_json` JSON DEFAULT NULL AFTER `industries_json`,
  ADD COLUMN `work_type` VARCHAR(40) DEFAULT NULL AFTER `company_prefs_json`,
  ADD COLUMN `cv_name` VARCHAR(255) DEFAULT NULL AFTER `resume`;

-- Backfill seeker ages from dob where missing
UPDATE `seeker_profiles`
SET `age` = TIMESTAMPDIFF(YEAR, `dob`, CURDATE())
WHERE `dob` IS NOT NULL AND `age` IS NULL;

-- Seeker Tickets (up to 5 work licences/certificates + optional PDF each)
CREATE TABLE IF NOT EXISTS `seeker_tickets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `ticket_name` VARCHAR(255) NOT NULL,
  `pdf_path` VARCHAR(255) DEFAULT NULL,
  `pdf_name` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_seeker_tickets_user` (`user_id`),
  CONSTRAINT `fk_seeker_tickets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed 1 default ticket for existing seeded job seekers so their profiles remain complete
INSERT IGNORE INTO `seeker_tickets` (`id`, `user_id`, `ticket_name`)
SELECT sp.`id`, sp.`user_id`, 'General Work Readiness Certificate'
FROM `seeker_profiles` sp
WHERE NOT EXISTS (SELECT 1 FROM `seeker_tickets` st WHERE st.`user_id` = sp.`user_id`);

-- Jobs extensions: latitude, longitude, soft delete flag
ALTER TABLE `jobs`
  ADD COLUMN `latitude` DECIMAL(10,7) DEFAULT NULL AFTER `location`,
  ADD COLUMN `longitude` DECIMAL(10,7) DEFAULT NULL AFTER `latitude`,
  ADD COLUMN `is_deleted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

-- Applications extensions: mutual interest flags & video call link
ALTER TABLE `applications`
  ADD COLUMN `seeker_interested` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`,
  ADD COLUMN `employer_interested` TINYINT(1) NOT NULL DEFAULT 0 AFTER `seeker_interested`,
  ADD COLUMN `video_call_link` VARCHAR(500) DEFAULT NULL AFTER `employer_interested`;

-- Subscriptions table (Section 6.12 & Section 8)
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `plan` ENUM('trial', 'monthly', 'quarterly', 'yearly') NOT NULL DEFAULT 'trial',
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_subscriptions_user` (`user_id`),
  CONSTRAINT `fk_subscriptions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed 14-day free trial for all existing non-admin users
INSERT INTO `subscriptions` (`user_id`, `plan`, `start_date`, `end_date`)
SELECT u.`id`, 'trial', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 14 DAY)
FROM `users` u
WHERE u.`role` != 'admin'
  AND NOT EXISTS (SELECT 1 FROM `subscriptions` s WHERE s.`user_id` = u.`id`);
