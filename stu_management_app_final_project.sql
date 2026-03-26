-- phpMyAdmin SQL Dump
-- version 5.2.1deb3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Mar 22, 2026 at 06:05 PM
-- Server version: 8.0.45-0ubuntu0.24.04.1
-- PHP Version: 8.3.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `stu_management_app_final_project`
--

-- --------------------------------------------------------

--
-- Table structure for table `batches`
--

CREATE TABLE `batches` (
  `id` int UNSIGNED NOT NULL,
  `degree_program_id` int UNSIGNED NOT NULL,
  `batch_name` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `batches`
--

INSERT INTO `batches` (`id`, `degree_program_id`, `batch_name`, `created_at`, `updated_at`) VALUES
(3, 8, '2021/2022', '2026-03-22 14:19:38', '2026-03-22 14:19:38');

-- --------------------------------------------------------

--
-- Table structure for table `degree_programs`
--

CREATE TABLE `degree_programs` (
  `id` int UNSIGNED NOT NULL,
  `department_id` int UNSIGNED NOT NULL,
  `degree_program_name` varchar(150) NOT NULL,
  `degree_program_code` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `degree_programs`
--

INSERT INTO `degree_programs` (`id`, `department_id`, `degree_program_name`, `degree_program_code`, `created_at`, `updated_at`) VALUES
(8, 8, 'Multimedia and Web Technology', 'MMW001', '2026-03-22 14:19:25', '2026-03-22 14:19:25');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int UNSIGNED NOT NULL,
  `department_name` varchar(150) NOT NULL,
  `department_code` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `department_name`, `department_code`, `created_at`, `updated_at`) VALUES
(8, 'Department of Computing and Technology', '00022', '2026-03-22 14:19:11', '2026-03-22 14:19:11');

-- --------------------------------------------------------

--
-- Table structure for table `exam_applications`
--

CREATE TABLE `exam_applications` (
  `id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `degree_program_id` int UNSIGNED NOT NULL,
  `batch_id` int UNSIGNED NOT NULL,
  `semester_id` int UNSIGNED NOT NULL,
  `application_type` enum('first_time','medical','repeat') NOT NULL DEFAULT 'first_time',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `submit_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_application_medical_details`
--

CREATE TABLE `exam_application_medical_details` (
  `id` int UNSIGNED NOT NULL,
  `exam_application_id` int UNSIGNED NOT NULL,
  `medical_valid_from` date NOT NULL,
  `medical_valid_to` date NOT NULL,
  `medical_report_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_application_subjects`
--

CREATE TABLE `exam_application_subjects` (
  `id` int UNSIGNED NOT NULL,
  `exam_application_id` int UNSIGNED NOT NULL,
  `subject_id` int UNSIGNED NOT NULL,
  `eligibility` varchar(255) DEFAULT NULL,
  `examination_date` date DEFAULT NULL,
  `is_ca` tinyint(1) NOT NULL DEFAULT '0',
  `is_end_exam` tinyint(1) NOT NULL DEFAULT '0',
  `is_medical` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `semesters`
--

CREATE TABLE `semesters` (
  `id` int UNSIGNED NOT NULL,
  `batch_id` int UNSIGNED NOT NULL,
  `semester_name` varchar(150) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `semesters`
--

INSERT INTO `semesters` (`id`, `batch_id`, `semester_name`, `created_at`, `updated_at`) VALUES
(3, 3, 'Semester 06', '2026-03-22 14:19:46', '2026-03-22 14:19:46');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int UNSIGNED NOT NULL,
  `student_name` varchar(150) NOT NULL,
  `index_no` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `address` text NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `id` int UNSIGNED NOT NULL,
  `semester_id` int UNSIGNED NOT NULL,
  `subject_code` varchar(100) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`id`, `semester_id`, `subject_code`, `subject_name`, `created_at`, `updated_at`) VALUES
(5, 3, '1', 'Multimedia Data Processing', '2026-03-22 14:20:08', '2026-03-22 14:20:08');

-- --------------------------------------------------------

--
-- Table structure for table `subject_marks`
--

CREATE TABLE `subject_marks` (
  `id` int UNSIGNED NOT NULL,
  `subject_id` int UNSIGNED NOT NULL,
  `student_index_number` varchar(50) NOT NULL,
  `grade` varchar(10) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `nic` varchar(50) DEFAULT NULL,
  `index_no` varchar(100) DEFAULT NULL,
  `student_id_no` varchar(100) DEFAULT NULL,
  `address` text,
  `telephone_no` varchar(30) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin') NOT NULL DEFAULT 'student',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `nic`, `index_no`, `student_id_no`, `address`, `telephone_no`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Admin', NULL, NULL, NULL, NULL, NULL, 'admin@gmail.com', '$2y$10$ScMrUWo0.ejQZ8KHA2k8U.AM6cNWaBdSjl0qa9UKXczt.kZyIH/mG', 'admin', 'active', '2026-03-20 18:05:17'),
(3, 'Test Student', '961790450V', 'MMW/23/B2/17', 'MMW/23/B2/17', 'Test Address', '0769920993', 'test@gmail.com', '$2y$10$MtdDeSakQb3XAVbWsBnSy.muStQP0oRCoz6m7ylfWMJZ.CKFWAieG', 'student', 'active', '2026-03-20 21:35:02'),
(5, 'Hiruni Weerarathne', NULL, 'MMW/21/B2/18', NULL, 'ttw', NULL, 'hiruni@gmail.com', '$2y$10$eDjOms9/NKL0bGDZSKiCEOLQjaid9JfwtdtsDF/Vy5CX8bngc43i.', 'student', 'active', '2026-03-21 08:09:10'),
(6, 'Nimal', NULL, '1234344', NULL, 'dsdsd', NULL, 'nimal@gmail.com', '$2y$10$vFN.tYocMySfm3QZjXfjR.vJ41KN0k7D63HrkM1nF8ko16SvhZ2pW', 'student', 'active', '2026-03-22 17:13:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `batches`
--
ALTER TABLE `batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_batch_per_degree` (`degree_program_id`,`batch_name`);

--
-- Indexes for table `degree_programs`
--
ALTER TABLE `degree_programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_degree_per_department` (`department_id`,`degree_program_name`),
  ADD UNIQUE KEY `unique_degree_program_code` (`degree_program_code`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `department_name` (`department_name`),
  ADD UNIQUE KEY `unique_department_code` (`department_code`);

--
-- Indexes for table `exam_applications`
--
ALTER TABLE `exam_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_applications_user_id` (`user_id`),
  ADD KEY `idx_exam_applications_degree_program_id` (`degree_program_id`),
  ADD KEY `idx_exam_applications_batch_id` (`batch_id`),
  ADD KEY `idx_exam_applications_semester_id` (`semester_id`);

--
-- Indexes for table `exam_application_medical_details`
--
ALTER TABLE `exam_application_medical_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_exam_application_medical_details_exam_application_id` (`exam_application_id`);

--
-- Indexes for table `exam_application_subjects`
--
ALTER TABLE `exam_application_subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_exam_application_subject` (`exam_application_id`,`subject_id`),
  ADD KEY `idx_exam_application_subjects_subject_id` (`subject_id`);

--
-- Indexes for table `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_semester_per_batch` (`batch_id`,`semester_name`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `index_no` (`index_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_subject_per_semester` (`semester_id`,`subject_name`),
  ADD UNIQUE KEY `unique_subject_code` (`subject_code`);

--
-- Indexes for table `subject_marks`
--
ALTER TABLE `subject_marks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_subject_student` (`subject_id`,`student_index_number`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `unique_index_no` (`index_no`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `batches`
--
ALTER TABLE `batches`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `degree_programs`
--
ALTER TABLE `degree_programs`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `exam_applications`
--
ALTER TABLE `exam_applications`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `exam_application_medical_details`
--
ALTER TABLE `exam_application_medical_details`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `exam_application_subjects`
--
ALTER TABLE `exam_application_subjects`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subject_marks`
--
ALTER TABLE `subject_marks`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `batches`
--
ALTER TABLE `batches`
  ADD CONSTRAINT `fk_batch_degree_program` FOREIGN KEY (`degree_program_id`) REFERENCES `degree_programs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `degree_programs`
--
ALTER TABLE `degree_programs`
  ADD CONSTRAINT `fk_degree_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_applications`
--
ALTER TABLE `exam_applications`
  ADD CONSTRAINT `fk_exam_applications_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_applications_degree_program` FOREIGN KEY (`degree_program_id`) REFERENCES `degree_programs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_applications_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_applications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_application_medical_details`
--
ALTER TABLE `exam_application_medical_details`
  ADD CONSTRAINT `fk_exam_application_medical_details_application` FOREIGN KEY (`exam_application_id`) REFERENCES `exam_applications` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_application_subjects`
--
ALTER TABLE `exam_application_subjects`
  ADD CONSTRAINT `fk_exam_application_subjects_application` FOREIGN KEY (`exam_application_id`) REFERENCES `exam_applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_application_subjects_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `semesters`
--
ALTER TABLE `semesters`
  ADD CONSTRAINT `fk_semester_batch` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `fk_subject_semester` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subject_marks`
--
ALTER TABLE `subject_marks`
  ADD CONSTRAINT `fk_subject_marks_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
