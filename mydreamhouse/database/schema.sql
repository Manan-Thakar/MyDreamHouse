CREATE DATABASE IF NOT EXISTS mydreamhouse CHARACTER SET utf8mb4;
USE mydreamhouse;

-- 1. CUSTOMER
CREATE TABLE customer (
    c_id INT AUTO_INCREMENT PRIMARY KEY,
    c_name VARCHAR(100) NULL,
    c_address VARCHAR(255) NULL,
    c_contact_no VARCHAR(15) NULL UNIQUE,
    c_email VARCHAR(255) NULL UNIQUE,
    c_password VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 2. AGENCY
CREATE TABLE agency (
    ag_id INT AUTO_INCREMENT PRIMARY KEY,
    ag_name VARCHAR(100) NULL,
    ag_address VARCHAR(255) NULL,
    ag_email VARCHAR(255) NULL UNIQUE,
    ag_password VARCHAR(255) NULL,
    ag_employee_no INT NULL
) ENGINE=InnoDB;

-- 3. BUILDER
CREATE TABLE builder (
    b_id INT AUTO_INCREMENT PRIMARY KEY,
    b_name VARCHAR(100) NULL,
    b_description TEXT NULL,
    b_email VARCHAR(255) NULL UNIQUE,
    b_address VARCHAR(255) NULL,
    b_contactno VARCHAR(15) NULL
) ENGINE=InnoDB;

-- 4. PROPERTY
CREATE TABLE property (
    p_id INT AUTO_INCREMENT PRIMARY KEY,
    p_name VARCHAR(100) NULL,
    p_type VARCHAR(50) NULL,
    address VARCHAR(255) NULL,
    area_sqft DECIMAL(10,2) NULL
) ENGINE=InnoDB;

-- 5. INDIVIDUAL PROPERTY
CREATE TABLE individual_property (
    indi_property_id INT AUTO_INCREMENT PRIMARY KEY,
    house_number VARCHAR(20) NULL,
    price DECIMAL(15,2) NULL,
    bedroom INT NULL,
    hall INT NULL,
    bathrooms INT NULL,
    kitchens INT NULL,
    status VARCHAR(30) NULL,
    area_sqft DECIMAL(10,2) NULL,
    furnished VARCHAR(30) NULL,
    p_id INT NULL,
    FOREIGN KEY (p_id) REFERENCES property(p_id)
) ENGINE=InnoDB;

-- 6. PROPERTY DOCUMENTS
CREATE TABLE property_documents (
    document_id INT AUTO_INCREMENT PRIMARY KEY,
    document_name VARCHAR(100) NULL,
    document_type VARCHAR(50) NULL,
    file_path VARCHAR(255) NULL,
    upload_date DATE NULL,
    description TEXT NULL,
    indi_property_id INT NULL,
    FOREIGN KEY (indi_property_id) REFERENCES individual_property(indi_property_id)
) ENGINE=InnoDB;

-- 7. INQUIRY
CREATE TABLE inquiry (
    i_id INT AUTO_INCREMENT PRIMARY KEY,
    i_status VARCHAR(30) NULL,
    i_date DATE NULL,
    c_id INT NULL,
    FOREIGN KEY (c_id) REFERENCES customer(c_id)
) ENGINE=InnoDB;

-- 8. INQUIRIES ABOUT
CREATE TABLE inquiries_about (
    i_id INT,
    p_id INT,
    PRIMARY KEY (i_id, p_id),
    FOREIGN KEY (i_id) REFERENCES inquiry(i_id),
    FOREIGN KEY (p_id) REFERENCES property(p_id)
) ENGINE=InnoDB;

-- 9. DEALS WITH
CREATE TABLE deals_with (
    ag_id INT,
    p_id INT,
    PRIMARY KEY (ag_id, p_id),
    FOREIGN KEY (ag_id) REFERENCES agency(ag_id),
    FOREIGN KEY (p_id) REFERENCES property(p_id)
) ENGINE=InnoDB;

-- 10. CONSTRUCTS
CREATE TABLE constructs (
    b_id INT,
    p_id INT,
    PRIMARY KEY (b_id, p_id),
    FOREIGN KEY (b_id) REFERENCES builder(b_id),
    FOREIGN KEY (p_id) REFERENCES property(p_id)
) ENGINE=InnoDB;

-- 11. ADMIN
CREATE TABLE admin (
    ad_id INT AUTO_INCREMENT PRIMARY KEY,
    ad_name VARCHAR(100) NULL,
    ad_email VARCHAR(255) NULL UNIQUE,
    ad_password VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ===== Two small additions the website needs =====
-- Your DFD says builders log in, but the builder table had no password column.
ALTER TABLE builder ADD COLUMN b_password VARCHAR(255) NULL;
-- Lets customers write a message with their inquiry.
ALTER TABLE inquiry ADD COLUMN i_message TEXT NULL;
