-- Modern School (smart_school_lite) MySQL Schema
-- Compatible with MySQL 8.0+ / MariaDB 10.6+ (including Aiven, TiDB Cloud, Railway, Clever Cloud)

CREATE TABLE IF NOT EXISTS `staff` (
  `st_id` INT NOT NULL AUTO_INCREMENT,
  `st_name` VARCHAR(120) NOT NULL,
  `st_email` VARCHAR(190) NOT NULL,
  `st_address` VARCHAR(255) NOT NULL DEFAULT '',
  `st_contact_no` VARCHAR(30) NOT NULL DEFAULT '',
  `st_password` VARCHAR(255) NOT NULL DEFAULT '',
  `st_designation` ENUM('Teacher','Principal','Admin','Management') NOT NULL DEFAULT 'Teacher',
  PRIMARY KEY (`st_id`),
  UNIQUE KEY `uq_staff_email` (`st_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `class` (
  `class_id` INT NOT NULL AUTO_INCREMENT,
  `class_standard` VARCHAR(50) NOT NULL,
  `class_year` INT NOT NULL DEFAULT 2026,
  `st_id` INT NULL,
  PRIMARY KEY (`class_id`),
  UNIQUE KEY `uq_class_standard_year` (`class_standard`, `class_year`),
  KEY `idx_class_st_id` (`st_id`),
  CONSTRAINT `fk_class_staff` FOREIGN KEY (`st_id`) REFERENCES `staff` (`st_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `student` (
  `s_id` INT NOT NULL AUTO_INCREMENT,
  `s_name` VARCHAR(120) NOT NULL,
  `s_email` VARCHAR(190) NOT NULL,
  `s_address` VARCHAR(255) NOT NULL DEFAULT '',
  `s_contact_no` VARCHAR(30) NOT NULL DEFAULT '',
  `s_blood_group` VARCHAR(5) NULL,
  `s_password` VARCHAR(255) NOT NULL DEFAULT '',
  `class_id` INT NULL,
  PRIMARY KEY (`s_id`),
  UNIQUE KEY `uq_student_email` (`s_email`),
  KEY `idx_student_class_id` (`class_id`),
  CONSTRAINT `fk_student_class` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subjects` (
  `sub_id` INT NOT NULL AUTO_INCREMENT,
  `sub_code` VARCHAR(30) NOT NULL,
  `sub_name` VARCHAR(120) NOT NULL,
  `class_id` INT NOT NULL,
  `st_id` INT NULL,
  PRIMARY KEY (`sub_id`),
  UNIQUE KEY `uq_subjects_code` (`sub_code`),
  KEY `idx_subjects_class_id` (`class_id`),
  KEY `idx_subjects_st_id` (`st_id`),
  CONSTRAINT `fk_subjects_class` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_subjects_staff` FOREIGN KEY (`st_id`) REFERENCES `staff` (`st_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `learns` (
  `sub_id` INT NOT NULL,
  `s_id` INT NOT NULL,
  PRIMARY KEY (`sub_id`, `s_id`),
  KEY `idx_learns_s_id` (`s_id`),
  CONSTRAINT `fk_learns_subject` FOREIGN KEY (`sub_id`) REFERENCES `subjects` (`sub_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_learns_student` FOREIGN KEY (`s_id`) REFERENCES `student` (`s_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance` (
  `a_id` INT NOT NULL AUTO_INCREMENT,
  `s_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `st_id` INT NULL,
  `a_status` ENUM('Present','Absent') NOT NULL DEFAULT 'Present',
  `a_date` DATE NOT NULL,
  PRIMARY KEY (`a_id`),
  KEY `idx_attendance_student_date` (`s_id`, `a_date`),
  KEY `idx_attendance_class_date` (`class_id`, `a_date`),
  KEY `idx_attendance_st_id` (`st_id`),
  CONSTRAINT `fk_attendance_student` FOREIGN KEY (`s_id`) REFERENCES `student` (`s_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_class` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attendance_staff` FOREIGN KEY (`st_id`) REFERENCES `staff` (`st_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `result` (
  `r_id` INT NOT NULL AUTO_INCREMENT,
  `r_marks` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `s_id` INT NOT NULL,
  `sub_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  `r_exam` VARCHAR(10) NOT NULL,
  PRIMARY KEY (`r_id`),
  UNIQUE KEY `uq_result_student_sub_exam` (`s_id`, `sub_id`, `r_exam`),
  KEY `idx_result_sub_id` (`sub_id`),
  KEY `idx_result_class_id` (`class_id`),
  CONSTRAINT `fk_result_student` FOREIGN KEY (`s_id`) REFERENCES `student` (`s_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_result_subject` FOREIGN KEY (`sub_id`) REFERENCES `subjects` (`sub_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_result_class` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teacher_classes` (
  `st_id` INT NOT NULL,
  `class_id` INT NOT NULL,
  PRIMARY KEY (`st_id`, `class_id`),
  KEY `idx_teacher_classes_class_id` (`class_id`),
  CONSTRAINT `fk_tc_staff` FOREIGN KEY (`st_id`) REFERENCES `staff` (`st_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tc_class` FOREIGN KEY (`class_id`) REFERENCES `class` (`class_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `teacher_subjects` (
  `st_id` INT NOT NULL,
  `sub_id` INT NOT NULL,
  PRIMARY KEY (`st_id`, `sub_id`),
  KEY `idx_teacher_subjects_sub_id` (`sub_id`),
  CONSTRAINT `fk_ts_staff` FOREIGN KEY (`st_id`) REFERENCES `staff` (`st_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ts_subject` FOREIGN KEY (`sub_id`) REFERENCES `subjects` (`sub_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
