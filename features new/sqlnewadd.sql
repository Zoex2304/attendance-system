-- Course Scheduling System for Attendance Management
-- Direct SQL execution script for MySQL Workbench

-- Create SKS (credit hour) definitions table
CREATE TABLE `credit_definitions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `program_id` int NOT NULL,
  `name` varchar(50) NOT NULL,
  `credit_hours` int NOT NULL,
  `minutes_per_credit` int NOT NULL DEFAULT 50,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `credit_definitions_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Create course schedules table for recurring timetables
CREATE TABLE `course_schedules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `course_id` int NOT NULL,
  `teacher_id` int NOT NULL,
  `academic_year` varchar(10) NOT NULL,
  `semester` enum('1','2','summer') DEFAULT '1',
  `day_of_week` enum('monday','tuesday','wednesday','thursday','friday','saturday','sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room` varchar(50) DEFAULT NULL,
  `building` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_by` int NOT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  KEY `teacher_id` (`teacher_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_day_active` (`day_of_week`, `is_active`),
  CONSTRAINT `course_schedules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_schedules_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_schedules_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Create course schedule exceptions table for handling holidays, reschedules, etc.
CREATE TABLE `schedule_exceptions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `schedule_id` int NOT NULL,
  `exception_date` date NOT NULL,
  `exception_type` enum('cancel','reschedule','special_session') NOT NULL,
  `replacement_date` date DEFAULT NULL,
  `replacement_start_time` time DEFAULT NULL,
  `replacement_end_time` time DEFAULT NULL,
  `replacement_room` varchar(50) DEFAULT NULL,
  `reason` text,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `schedule_id` (`schedule_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `schedule_exceptions_ibfk_1` FOREIGN KEY (`schedule_id`) REFERENCES `course_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `schedule_exceptions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Modify attendance_sessions table to add schedule_id and related fields
ALTER TABLE `attendance_sessions` 
ADD COLUMN `schedule_id` int DEFAULT NULL AFTER `course_id`,
ADD COLUMN `is_rescheduled` tinyint(1) DEFAULT '0' AFTER `is_active`,
ADD COLUMN `parent_session_id` int DEFAULT NULL AFTER `is_rescheduled`,
ADD INDEX `idx_schedule_id` (`schedule_id`),
ADD INDEX `idx_session_date` (`session_date`);