-- triggers.sql (also creates the two views)
-- Views and the inventory trigger for Pharmacy Portal 2.0.
-- Run after schema.sql.

USE pharmacy_portal_db;

-- ---------------------------------------------------------------
-- View 1: every medication with its current stock.
-- PharmacyDatabase::medicationInventory() reads this view.
-- LEFT JOIN keeps a medication that has no inventory row yet (shown as 0).
-- ---------------------------------------------------------------
CREATE OR REPLACE VIEW MedicationInventoryView AS
SELECT m.medicationId,
       m.medicationName,
       m.dosage,
       m.manufacturer,
       IFNULL(i.quantityAvailable, 0) AS quantityAvailable
FROM Medications AS m
LEFT JOIN Inventory AS i ON i.medicationId = m.medicationId;

-- ---------------------------------------------------------------
-- View 2: each patient's prescriptions with the medication name.
-- Joins three tables: Prescriptions, Users, Medications.
-- ---------------------------------------------------------------
CREATE OR REPLACE VIEW PatientPrescriptionSummaryView AS
SELECT u.userName,
       m.medicationName,
       p.prescribedDate,
       p.quantity,
       p.refillCount
FROM Prescriptions AS p
INNER JOIN Users       AS u ON u.userId = p.userId
INNER JOIN Medications AS m ON m.medicationId = p.medicationId
WHERE u.userType = 'patient';

-- ---------------------------------------------------------------
-- Trigger: inventory can never be set below zero.
-- Rule: quantityAvailable must stay >= 0. Stock only goes down when a
-- sale is processed (ProcessSale), never when a prescription is created.
-- ---------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_inventory_no_negative_update;
DROP TRIGGER IF EXISTS trg_inventory_no_negative_insert;

DELIMITER //

CREATE TRIGGER trg_inventory_no_negative_update
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory cannot be negative.';
    END IF;
END //

CREATE TRIGGER trg_inventory_no_negative_insert
BEFORE INSERT ON Inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Inventory cannot be negative.';
    END IF;
END //

DELIMITER ;