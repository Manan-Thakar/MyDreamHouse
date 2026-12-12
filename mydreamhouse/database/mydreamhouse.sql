-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Nov 14, 2026 at 05:44 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mydreamhouse`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `ad_id` int(11) NOT NULL,
  `ad_name` varchar(100) DEFAULT NULL,
  `ad_email` varchar(255) NOT NULL,
  `ad_password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `agency`
--

CREATE TABLE `agency` (
  `ag_id` int(11) NOT NULL,
  `ag_name` varchar(100) DEFAULT NULL,
  `ag_address` varchar(255) DEFAULT NULL,
  `ag_email` varchar(255) DEFAULT NULL,
  `ag_password` varchar(255) DEFAULT NULL,
  `ag_employee_no` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `builder`
--

CREATE TABLE `builder` (
  `b_id` int(11) NOT NULL,
  `b_name` varchar(100) DEFAULT NULL,
  `b_description` text DEFAULT NULL,
  `b_email` varchar(255) DEFAULT NULL,
  `b_address` varchar(255) DEFAULT NULL,
  `b_contactno` varchar(15) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `constructs`
--

CREATE TABLE `constructs` (
  `b_id` int(11) NOT NULL,
  `p_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `c_id` int(11) NOT NULL,
  `c_name` varchar(30) NOT NULL,
  `c_address` varchar(255) DEFAULT NULL,
  `c_contact_no` varchar(10) DEFAULT NULL,
  `c_email` varchar(255) NOT NULL,
  `c_password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `deals_with`
--

CREATE TABLE `deals_with` (
  `ag_id` int(11) NOT NULL,
  `p_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `individual_property`
--

CREATE TABLE `individual_property` (
  `indi_property_id` int(11) NOT NULL,
  `house_number` varchar(20) DEFAULT NULL,
  `price` decimal(15,2) DEFAULT NULL,
  `bedroom` int(11) DEFAULT NULL,
  `hall` int(11) DEFAULT NULL,
  `bathrooms` int(11) DEFAULT NULL,
  `kitchens` int(11) DEFAULT NULL,
  `status` varchar(30) DEFAULT NULL,
  `area_sqft` decimal(10,2) DEFAULT NULL,
  `furnished` varchar(30) DEFAULT NULL,
  `p_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inquiries_about`
--

CREATE TABLE `inquiries_about` (
  `i_id` int(11) NOT NULL,
  `p_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `inquiry`
--

CREATE TABLE `inquiry` (
  `i_id` int(11) NOT NULL,
  `i_status` varchar(30) DEFAULT NULL,
  `i_date` date DEFAULT NULL,
  `c_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `property`
--

CREATE TABLE `property` (
  `p_id` int(11) NOT NULL,
  `p_name` varchar(100) DEFAULT NULL,
  `p_type` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `area_sqft` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `property_documents`
--

CREATE TABLE `property_documents` (
  `document_id` int(11) NOT NULL,
  `document_name` varchar(100) DEFAULT NULL,
  `document_type` varchar(50) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `upload_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `indi_property_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`ad_id`),
  ADD UNIQUE KEY `ad_email` (`ad_email`);

--
-- Indexes for table `agency`
--
ALTER TABLE `agency`
  ADD PRIMARY KEY (`ag_id`),
  ADD UNIQUE KEY `ag_email` (`ag_email`);

--
-- Indexes for table `builder`
--
ALTER TABLE `builder`
  ADD PRIMARY KEY (`b_id`),
  ADD UNIQUE KEY `b_email` (`b_email`);

--
-- Indexes for table `constructs`
--
ALTER TABLE `constructs`
  ADD PRIMARY KEY (`b_id`,`p_id`),
  ADD KEY `p_id` (`p_id`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`c_id`),
  ADD UNIQUE KEY `c_email` (`c_email`),
  ADD UNIQUE KEY `c_contact_no` (`c_contact_no`);

--
-- Indexes for table `deals_with`
--
ALTER TABLE `deals_with`
  ADD PRIMARY KEY (`ag_id`,`p_id`),
  ADD KEY `p_id` (`p_id`);

--
-- Indexes for table `individual_property`
--
ALTER TABLE `individual_property`
  ADD PRIMARY KEY (`indi_property_id`),
  ADD KEY `p_id` (`p_id`);

--
-- Indexes for table `inquiries_about`
--
ALTER TABLE `inquiries_about`
  ADD PRIMARY KEY (`i_id`,`p_id`),
  ADD KEY `p_id` (`p_id`);

--
-- Indexes for table `inquiry`
--
ALTER TABLE `inquiry`
  ADD PRIMARY KEY (`i_id`),
  ADD KEY `c_id` (`c_id`);

--
-- Indexes for table `property`
--
ALTER TABLE `property`
  ADD PRIMARY KEY (`p_id`);

--
-- Indexes for table `property_documents`
--
ALTER TABLE `property_documents`
  ADD PRIMARY KEY (`document_id`),
  ADD KEY `indi_property_id` (`indi_property_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `ad_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `agency`
--
ALTER TABLE `agency`
  MODIFY `ag_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `builder`
--
ALTER TABLE `builder`
  MODIFY `b_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `c_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `individual_property`
--
ALTER TABLE `individual_property`
  MODIFY `indi_property_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `inquiry`
--
ALTER TABLE `inquiry`
  MODIFY `i_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `property`
--
ALTER TABLE `property`
  MODIFY `p_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `property_documents`
--
ALTER TABLE `property_documents`
  MODIFY `document_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `constructs`
--
ALTER TABLE `constructs`
  ADD CONSTRAINT `constructs_ibfk_1` FOREIGN KEY (`b_id`) REFERENCES `builder` (`b_id`),
  ADD CONSTRAINT `constructs_ibfk_2` FOREIGN KEY (`p_id`) REFERENCES `property` (`p_id`);

--
-- Constraints for table `deals_with`
--
ALTER TABLE `deals_with`
  ADD CONSTRAINT `deals_with_ibfk_1` FOREIGN KEY (`ag_id`) REFERENCES `agency` (`ag_id`),
  ADD CONSTRAINT `deals_with_ibfk_2` FOREIGN KEY (`p_id`) REFERENCES `property` (`p_id`);

--
-- Constraints for table `individual_property`
--
ALTER TABLE `individual_property`
  ADD CONSTRAINT `individual_property_ibfk_1` FOREIGN KEY (`p_id`) REFERENCES `property` (`p_id`);

--
-- Constraints for table `inquiries_about`
--
ALTER TABLE `inquiries_about`
  ADD CONSTRAINT `inquiries_about_ibfk_1` FOREIGN KEY (`i_id`) REFERENCES `inquiry` (`i_id`),
  ADD CONSTRAINT `inquiries_about_ibfk_2` FOREIGN KEY (`p_id`) REFERENCES `property` (`p_id`);

--
-- Constraints for table `inquiry`
--
ALTER TABLE `inquiry`
  ADD CONSTRAINT `inquiry_ibfk_1` FOREIGN KEY (`c_id`) REFERENCES `customer` (`c_id`);

--
-- Constraints for table `property_documents`
--
ALTER TABLE `property_documents`
  ADD CONSTRAINT `property_documents_ibfk_1` FOREIGN KEY (`indi_property_id`) REFERENCES `individual_property` (`indi_property_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
