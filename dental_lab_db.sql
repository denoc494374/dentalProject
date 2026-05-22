-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 22, 2026 at 07:49 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dental_lab_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `AddDentalCase` (IN `p_case_number` VARCHAR(20), IN `p_dentist_id` INT, IN `p_patient_id` INT, IN `p_job_desc` VARCHAR(255), IN `p_date_in` DATE, IN `p_due_date` DATE, IN `p_total_amount` DECIMAL(10,2), IN `p_notes` TEXT)   BEGIN
    INSERT INTO dental_cases (
        case_number, dentist_id, patient_id,
        job_description, date_in, due_date,
        total_amount, notes
    )
    VALUES (
        p_case_number, p_dentist_id, p_patient_id,
        p_job_desc, p_date_in, p_due_date,
        p_total_amount, p_notes
    );

    SELECT LAST_INSERT_ID() AS new_case_id,
           'Dental case added successfully.' AS message;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `RecordPayment` (IN `p_case_id` INT, IN `p_amount_paid` DECIMAL(10,2), IN `p_payment_date` DATE, IN `p_payment_method` ENUM('Cash','GCash','Bank Transfer','Other'), IN `p_remarks` VARCHAR(255))   BEGIN
    DECLARE v_total     DECIMAL(10,2);
    DECLARE v_paid      DECIMAL(10,2);
    DECLARE v_balance   DECIMAL(10,2);

    
    SELECT total_amount INTO v_total
    FROM dental_cases WHERE case_id = p_case_id;

    
    SELECT COALESCE(SUM(amount_paid), 0) INTO v_paid
    FROM payments WHERE case_id = p_case_id;

    SET v_balance = v_total - v_paid;

    
    IF p_amount_paid > v_balance THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Payment exceeds remaining balance.';
    ELSE
        INSERT INTO payments (
            case_id, amount_paid, payment_date,
            payment_method, remarks
        )
        VALUES (
            p_case_id, p_amount_paid, p_payment_date,
            p_payment_method, p_remarks
        );

        SELECT 
            p_case_id                       AS case_id,
            v_paid + p_amount_paid          AS total_paid,
            v_balance - p_amount_paid       AS remaining_balance,
            'Payment recorded successfully.' AS message;
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `case_payment_summary`
-- (See below for the actual view)
--
CREATE TABLE `case_payment_summary` (
`case_id` int(11)
,`case_number` varchar(20)
,`dentist_name` varchar(100)
,`patient_name` varchar(100)
,`job_description` varchar(255)
,`date_in` date
,`due_date` date
,`total_amount` decimal(10,2)
,`total_paid` decimal(32,2)
,`balance` decimal(33,2)
,`payment_status` varchar(7)
);

-- --------------------------------------------------------

--
-- Table structure for table `dental_cases`
--

CREATE TABLE `dental_cases` (
  `case_id` int(11) NOT NULL,
  `case_number` varchar(20) NOT NULL,
  `dentist_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `job_description` varchar(255) NOT NULL,
  `date_in` date NOT NULL,
  `due_date` date NOT NULL,
  `is_delivered` tinyint(1) NOT NULL DEFAULT 0,
  `delivered_at` date DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dental_cases`
--

INSERT INTO `dental_cases` (`case_id`, `case_number`, `dentist_id`, `patient_id`, `job_description`, `date_in`, `due_date`, `is_delivered`, `delivered_at`, `total_amount`, `notes`, `created_at`) VALUES
(8, 'CASE-202605-0001', 5, 6, '3 pontik', '2026-05-11', '2026-05-15', 1, '2026-05-12', 2000.00, '', '2026-05-11 12:11:09'),
(9, 'CASE-202605-0002', 5, 7, 'repair', '2026-05-11', '2026-05-14', 1, '2026-05-21', 1000.00, '', '2026-05-11 12:14:22'),
(10, 'CASE-202605-0003', 5, 8, '1 pontik', '2026-05-11', '2026-05-13', 1, '2026-05-11', 1000.00, '', '2026-05-11 12:14:38'),
(11, 'CASE-202605-0004', 5, 7, 'repair', '2026-05-21', '2026-05-23', 1, '2026-05-21', 2000.00, '', '2026-05-21 15:31:09');

-- --------------------------------------------------------

--
-- Table structure for table `dentists`
--

CREATE TABLE `dentists` (
  `dentist_id` int(11) NOT NULL,
  `dentist_name` varchar(100) NOT NULL,
  `clinic_name` varchar(150) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dentists`
--

INSERT INTO `dentists` (`dentist_id`, `dentist_name`, `clinic_name`, `contact_number`, `address`, `created_at`) VALUES
(5, 'laarni monday', 'rojas dental clinic', '09106278751', 'anda st. davao city', '2026-05-11 12:10:31'),
(6, 'joaquin', 'joaquin clinic', '09213655761', 'catalunan grande', '2026-05-21 08:54:57');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL,
  `patient_name` varchar(100) NOT NULL,
  `dentist_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `patient_name`, `dentist_id`, `created_at`) VALUES
(6, 'maria', 5, '2026-05-11 12:11:09'),
(7, 'castro', 5, '2026-05-11 12:14:22'),
(8, 'dave', 5, '2026-05-11 12:14:38');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_date` date NOT NULL,
  `payment_method` enum('Cash','GCash','Bank Transfer','Other') DEFAULT 'Cash',
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `case_id`, `amount_paid`, `payment_date`, `payment_method`, `remarks`, `created_at`) VALUES
(7, 8, 1000.00, '2026-05-11', 'Cash', '', '2026-05-11 12:12:46'),
(8, 10, 1000.00, '2026-05-11', 'Cash', '', '2026-05-11 12:15:39'),
(9, 8, 1000.00, '2026-05-12', 'Cash', '', '2026-05-12 04:05:26');

--
-- Triggers `payments`
--
DELIMITER $$
CREATE TRIGGER `after_payment_insert` AFTER INSERT ON `payments` FOR EACH ROW BEGIN
    DECLARE v_total         DECIMAL(10,2);
    DECLARE v_paid          DECIMAL(10,2);
    DECLARE v_case_number   VARCHAR(20);
    DECLARE v_dentist       VARCHAR(100);
    DECLARE v_patient       VARCHAR(100);

    SELECT dc.total_amount, dc.case_number, d.dentist_name, p.patient_name
    INTO v_total, v_case_number, v_dentist, v_patient
    FROM dental_cases dc
    JOIN dentists d ON dc.dentist_id = d.dentist_id
    JOIN patients p ON dc.patient_id = p.patient_id
    WHERE dc.case_id = NEW.case_id;

    SELECT COALESCE(SUM(amount_paid), 0) INTO v_paid
    FROM payments WHERE case_id = NEW.case_id;

    IF v_paid >= v_total THEN
        INSERT INTO payment_audit_log (
            case_id, case_number, dentist_name,
            patient_name, total_amount, status
        )
        VALUES (
            NEW.case_id, v_case_number, v_dentist,
            v_patient, v_total, 'Paid'
        );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `payment_audit_log`
--

CREATE TABLE `payment_audit_log` (
  `log_id` int(11) NOT NULL,
  `case_id` int(11) NOT NULL,
  `case_number` varchar(20) DEFAULT NULL,
  `dentist_name` varchar(100) DEFAULT NULL,
  `patient_name` varchar(100) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `logged_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_audit_log`
--

INSERT INTO `payment_audit_log` (`log_id`, `case_id`, `case_number`, `dentist_name`, `patient_name`, `total_amount`, `status`, `logged_at`) VALUES
(5, 10, 'CASE-202605-0003', 'laarni monday', 'dave', 1000.00, 'Paid', '2026-05-11 12:15:39'),
(6, 8, 'CASE-202605-0001', 'laarni monday', 'maria', 2000.00, 'Paid', '2026-05-12 04:05:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','dentist') NOT NULL DEFAULT 'dentist',
  `contact_number` varchar(20) DEFAULT NULL,
  `dentist_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `username`, `password_hash`, `role`, `contact_number`, `dentist_id`, `created_at`) VALUES
(1, 'tata enoc', 'tata', '$2y$10$AVy5KDLJv1/3q84jDQbIX.Xz0Td1W6lXnqwltPIS7ckb8Sjk7.rI2', 'admin', '09102626010', NULL, '2026-05-11 12:08:15'),
(2, 'laarni monday', 'laarni', '$2y$10$NluRH6tcBOOL/IL.S/ZzouJ0wspneOyNrokotukFKzDL9ivU60Fdy', 'dentist', '09106278751', 5, '2026-05-11 12:10:31');

-- --------------------------------------------------------

--
-- Structure for view `case_payment_summary`
--
DROP TABLE IF EXISTS `case_payment_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `case_payment_summary`  AS SELECT `dc`.`case_id` AS `case_id`, `dc`.`case_number` AS `case_number`, `d`.`dentist_name` AS `dentist_name`, `p`.`patient_name` AS `patient_name`, `dc`.`job_description` AS `job_description`, `dc`.`date_in` AS `date_in`, `dc`.`due_date` AS `due_date`, `dc`.`total_amount` AS `total_amount`, coalesce(sum(`py`.`amount_paid`),0.00) AS `total_paid`, `dc`.`total_amount`- coalesce(sum(`py`.`amount_paid`),0.00) AS `balance`, CASE WHEN coalesce(sum(`py`.`amount_paid`),0.00) = 0 THEN 'Unpaid' WHEN coalesce(sum(`py`.`amount_paid`),0.00) >= `dc`.`total_amount` THEN 'Paid' ELSE 'Partial' END AS `payment_status` FROM (((`dental_cases` `dc` join `dentists` `d` on(`dc`.`dentist_id` = `d`.`dentist_id`)) join `patients` `p` on(`dc`.`patient_id` = `p`.`patient_id`)) left join `payments` `py` on(`dc`.`case_id` = `py`.`case_id`)) GROUP BY `dc`.`case_id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `dental_cases`
--
ALTER TABLE `dental_cases`
  ADD PRIMARY KEY (`case_id`),
  ADD UNIQUE KEY `case_number` (`case_number`),
  ADD KEY `dentist_id` (`dentist_id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Indexes for table `dentists`
--
ALTER TABLE `dentists`
  ADD PRIMARY KEY (`dentist_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`),
  ADD KEY `dentist_id` (`dentist_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `case_id` (`case_id`);

--
-- Indexes for table `payment_audit_log`
--
ALTER TABLE `payment_audit_log`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `dentist_id` (`dentist_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `dental_cases`
--
ALTER TABLE `dental_cases`
  MODIFY `case_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `dentists`
--
ALTER TABLE `dentists`
  MODIFY `dentist_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `payment_audit_log`
--
ALTER TABLE `payment_audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dental_cases`
--
ALTER TABLE `dental_cases`
  ADD CONSTRAINT `dental_cases_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`dentist_id`),
  ADD CONSTRAINT `dental_cases_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`);

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`dentist_id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`case_id`) REFERENCES `dental_cases` (`case_id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`dentist_id`) REFERENCES `dentists` (`dentist_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
