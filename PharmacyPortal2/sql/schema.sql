-- schema.sql
-- Pharmacy Portal 2.0 - creates the database and its 5 tables.
-- Run this first, then seed.sql, procedures.sql, and triggers.sql.

CREATE DATABASE IF NOT EXISTS pharmacy_portal_db;
USE pharmacy_portal_db;

-- Drop old tables so this script can be run again.
-- Child tables (the ones with foreign keys) are dropped first.
DROP TABLE IF EXISTS Sales;
DROP TABLE IF EXISTS Prescriptions;
DROP TABLE IF EXISTS Inventory;
DROP TABLE IF EXISTS Medications;
DROP TABLE IF EXISTS Users;

-- Users: patients and pharmacists
CREATE TABLE Users (
    userId      INT          NOT NULL AUTO_INCREMENT,
    userName    VARCHAR(45)  NOT NULL,
    contactInfo VARCHAR(200),
    userType    ENUM('patient', 'pharmacist') NOT NULL,
    PRIMARY KEY (userId),
    UNIQUE (userName)
) ENGINE = InnoDB;

-- Medications: unitPrice is used to calculate saleAmount
CREATE TABLE Medications (
    medicationId   INT           NOT NULL AUTO_INCREMENT,
    medicationName VARCHAR(45)   NOT NULL,
    dosage         VARCHAR(45)   NOT NULL,
    manufacturer   VARCHAR(100),
    unitPrice      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    PRIMARY KEY (medicationId),
    CHECK (unitPrice >= 0)
) ENGINE = InnoDB;

-- Prescriptions: which patient gets which medication
CREATE TABLE Prescriptions (
    prescriptionId     INT          NOT NULL AUTO_INCREMENT,
    userId             INT          NOT NULL,
    medicationId       INT          NOT NULL,
    prescribedDate     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dosageInstructions VARCHAR(200),
    quantity           INT          NOT NULL,
    refillCount        INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (prescriptionId),
    FOREIGN KEY (userId) REFERENCES Users (userId),
    FOREIGN KEY (medicationId) REFERENCES Medications (medicationId),
    CHECK (quantity > 0),
    CHECK (refillCount >= 0)
) ENGINE = InnoDB;

-- Inventory: one stock row per medication
CREATE TABLE Inventory (
    inventoryId       INT      NOT NULL AUTO_INCREMENT,
    medicationId      INT      NOT NULL,
    quantityAvailable INT      NOT NULL DEFAULT 0,
    lastUpdated       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (inventoryId),
    UNIQUE (medicationId),
    FOREIGN KEY (medicationId) REFERENCES Medications (medicationId),
    CHECK (quantityAvailable >= 0)
) ENGINE = InnoDB;

-- Sales: each time a prescription is sold
CREATE TABLE Sales (
    saleId         INT           NOT NULL AUTO_INCREMENT,
    prescriptionId INT           NOT NULL,
    saleDate       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    quantitySold   INT           NOT NULL,
    saleAmount     DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (saleId),
    FOREIGN KEY (prescriptionId) REFERENCES Prescriptions (prescriptionId),
    CHECK (quantitySold > 0),
    CHECK (saleAmount >= 0)
) ENGINE = InnoDB;