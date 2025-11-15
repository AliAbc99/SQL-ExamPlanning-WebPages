
DROP DATABASE IF EXISTS `exam_system`;
CREATE DATABASE `exam_system`;
USE `exam_system`;

-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: May 29, 2024 at 11:05 PM
-- Server version: 8.0.36
-- PHP Version: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `exam_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `assistant_course`
--

CREATE TABLE `assistant_course` (
  `assistant_course_id` int NOT NULL,
  `emp_id` int NOT NULL,
  `course_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assistant_course`
--

INSERT INTO `assistant_course` (`assistant_course_id`, `emp_id`, `course_id`) VALUES
(27, 1, 25),
(30, 4, 26),
(31, 7, 27),
(32, 2, 28),
(33, 3, 29);

-- --------------------------------------------------------

--
-- Table structure for table `assistant_exam`
--

CREATE TABLE `assistant_exam` (
  `assistant_exam_id` int NOT NULL,
  `emp_id` int NOT NULL,
  `exam_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assistant_exam`
--

INSERT INTO `assistant_exam` (`assistant_exam_id`, `emp_id`, `exam_id`) VALUES
(2, 1, 16),
(3, 2, 16),
(4, 3, 17),
(5, 2, 17),
(6, 1, 18),
(7, 3, 18),
(8, 2, 18),
(9, 7, 19),
(10, 8, 19),
(11, 4, 20),
(12, 5, 20),
(13, 6, 20);

-- --------------------------------------------------------

--
-- Table structure for table `course`
--

CREATE TABLE `course` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `department_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course`
--

INSERT INTO `course` (`id`, `name`, `department_id`) VALUES
(25, 'cse 348', 1),
(26, 'es 274', 3),
(27, 'ME 244', 2),
(28, 'cse 344', 1),
(29, 'cse 354', 1),
(30, 'cse 331', 1);

-- --------------------------------------------------------

--
-- Table structure for table `course_schedule`
--

CREATE TABLE `course_schedule` (
  `id` int NOT NULL,
  `course_id` int NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') COLLATE utf8mb4_general_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_schedule`
--

INSERT INTO `course_schedule` (`id`, `course_id`, `day_of_week`, `start_time`, `end_time`) VALUES
(24, 25, 'Friday', '16:00:00', '18:00:00'),
(25, 26, 'Thursday', '09:00:00', '11:00:00'),
(26, 27, 'Monday', '09:00:00', '11:00:00'),
(27, 28, 'Wednesday', '12:00:00', '13:00:00'),
(28, 29, 'Wednesday', '14:00:00', '16:00:00'),
(29, 30, 'Tuesday', '13:00:00', '14:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `department`
--

CREATE TABLE `department` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `faculty_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department`
--

INSERT INTO `department` (`id`, `name`, `faculty_id`) VALUES
(1, 'Computer Engineering', 1),
(2, 'Mechanical Engineering', 1),
(3, 'Electrical Engineering', 1),
(4, 'Physics', 2),
(5, 'Chemistry', 2),
(6, 'Biology', 2),
(7, 'History', 3),
(8, 'Literature', 3),
(9, 'Economics', 4),
(10, 'Business Management', 4),
(11, 'Corporate Law', 5),
(12, 'Criminal Law', 5),
(13, 'General Medicine', 6),
(14, 'Surgery', 6);

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL,
  `role` enum('Assistant','Secretary','Head of Department','Head of Secretary','Dean') COLLATE utf8mb4_general_ci NOT NULL,
  `faculty_id` int DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `emp_score` int DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `username`, `password`, `name`, `role`, `faculty_id`, `department_id`, `emp_score`) VALUES
(1, 'computer_assistant1', '123', 'computer assistant1', 'Assistant', 1, 1, 2),
(2, 'computer_assistant2', '123', 'computer assistant2', 'Assistant', 1, 1, 3),
(3, 'computer_assistant3', '123', 'computer assistant3', 'Assistant', 1, 1, 2),
(4, 'electrical_assistant1', '123', 'electrical assistant1', 'Assistant', 1, 3, 1),
(5, 'electrical_assistant2', '123', 'electrical assistant2', 'Assistant', 1, 3, 1),
(6, 'electrical_assistant3', '123', 'electrical assistant3', 'Assistant', 1, 3, 1),
(7, 'mechanical_assistant1', '123', 'mechanical assistant1', 'Assistant', 1, 2, 1),
(8, 'mechanical_assistant2', '123', 'mechanical assistant2', 'Assistant', 1, 2, 1),
(9, 'mechanical_assistant3', '123', 'mechanical assistant3', 'Assistant', 1, 2, 0),
(10, 'computer_secretary', '123', 'computer secretary', 'Secretary', 1, 1, NULL),
(11, 'electrical_secretary', '123', 'electrical secretary', 'Secretary', 1, 3, NULL),
(12, 'mechanical_secretary', '123', 'mechanical secretary', 'Secretary', 1, 2, NULL),
(13, 'engineering_h_secretary', '123', 'engineering head of secretary', 'Head of Secretary', 1, NULL, NULL),
(14, 'computer_head', '123', 'computer head', 'Head of Department', 1, 1, NULL),
(15, 'engineering_dean', '123', 'engineering dean', 'Dean', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `exam`
--

CREATE TABLE `exam` (
  `id` int NOT NULL,
  `date` date DEFAULT NULL,
  `number_of_assistants` int DEFAULT NULL,
  `course_id` int DEFAULT NULL,
  `exam_start_time` time DEFAULT NULL,
  `exam_end_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam`
--

INSERT INTO `exam` (`id`, `date`, `number_of_assistants`, `course_id`, `exam_start_time`, `exam_end_time`) VALUES
(16, '2024-06-05', 2, 25, '13:30:00', '15:30:00'),
(17, '2024-06-07', 2, 28, '16:00:00', '17:00:00'),
(18, '2024-06-10', 3, 30, '09:00:00', '11:00:00'),
(19, '2024-06-05', 2, 27, '14:00:00', '16:00:00'),
(20, '2024-06-04', 3, 26, '09:00:00', '11:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `faculty`
--

CREATE TABLE `faculty` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `faculty`
--

INSERT INTO `faculty` (`id`, `name`) VALUES
(1, 'Faculty of Engineering'),
(2, 'Faculty of Science'),
(3, 'Faculty of Arts'),
(4, 'Faculty of Business Administration'),
(5, 'Faculty of Law'),
(6, 'Faculty of Medicine');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assistant_course`
--
ALTER TABLE `assistant_course`
  ADD PRIMARY KEY (`assistant_course_id`),
  ADD KEY `emp_id` (`emp_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `assistant_exam`
--
ALTER TABLE `assistant_exam`
  ADD PRIMARY KEY (`assistant_exam_id`),
  ADD KEY `emp_id` (`emp_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `course`
--
ALTER TABLE `course`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `course_schedule`
--
ALTER TABLE `course_schedule`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `faculty_id` (`faculty_id`);

--
-- Indexes for table `exam`
--
ALTER TABLE `exam`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `faculty`
--
ALTER TABLE `faculty`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assistant_course`
--
ALTER TABLE `assistant_course`
  MODIFY `assistant_course_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `assistant_exam`
--
ALTER TABLE `assistant_exam`
  MODIFY `assistant_exam_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `course`
--
ALTER TABLE `course`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `course_schedule`
--
ALTER TABLE `course_schedule`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `department`
--
ALTER TABLE `department`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `exam`
--
ALTER TABLE `exam`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `faculty`
--
ALTER TABLE `faculty`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assistant_course`
--
ALTER TABLE `assistant_course`
  ADD CONSTRAINT `assistant_course_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `assistant_course_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `course` (`id`);

--
-- Constraints for table `assistant_exam`
--
ALTER TABLE `assistant_exam`
  ADD CONSTRAINT `assistant_exam_ibfk_1` FOREIGN KEY (`emp_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `assistant_exam_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exam` (`id`);

--
-- Constraints for table `course_schedule`
--
ALTER TABLE `course_schedule`
  ADD CONSTRAINT `course_schedule_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `course` (`id`);

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `department_id` FOREIGN KEY (`department_id`) REFERENCES `department` (`id`),
  ADD CONSTRAINT `faculty_id` FOREIGN KEY (`faculty_id`) REFERENCES `faculty` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
