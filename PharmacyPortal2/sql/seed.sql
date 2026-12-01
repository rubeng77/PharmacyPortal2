-- seed.sql
-- Fictional demonstration data for Pharmacy Portal 2.0.
-- Run schema.sql first, so the tables are empty and the IDs start at 1.

USE pharmacy_portal_db;

-- Users: 3 patients and 2 pharmacists (all fictional)
INSERT INTO Users (userName, contactInfo, userType) VALUES
('alex_rivera',  'alex.rivera@123.com, 555-0101',  'patient'),
('maria_santos', 'maria.santos@123.com, 555-0102', 'patient'),
('sam_okafor',   'sam.okafor@123.com, 555-0103',   'patient'),
('pharm_lee',    'lee@pharmacy.123, 555-0201',     'pharmacist'),
('pharm_ortiz',  'ortiz@pharmacy.123, 555-0202',   'pharmacist');

-- Medications: unitPrice is the price of one unit (capsule, tablet, inhaler)
INSERT INTO Medications (medicationName, dosage, manufacturer, unitPrice) VALUES
('Amoxicillin', '500 mg capsule',    'Northwind Pharma',  0.50),
('Lisinopril',  '10 mg tablet',      'Bluebay Labs',      0.30),
('Metformin',   '500 mg tablet',     'Crestline Generics', 0.25),
('Albuterol',   '90 mcg/puff inhaler', 'Northwind Pharma', 25.00);

-- Inventory: one row per medication.
-- Metformin and Albuterol are low on purpose (for the low-stock report
-- and the insufficient-stock sale demo).
INSERT INTO Inventory (medicationId, quantityAvailable) VALUES
(1, 200),
(2, 150),
(3, 8),
(4, 5);

-- Prescriptions (userId 1-3 are patients)
INSERT INTO Prescriptions
(userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES
(1, 1, '2026-11-02 09:15:00', 'Take 1 capsule 3 times daily for 10 days', 30, 0),
(2, 2, '2026-11-10 14:30:00', 'Take 1 tablet once daily',                30, 2),
(3, 3, '2026-11-15 11:00:00', 'Take 1 tablet twice daily with meals',    60, 3),
(1, 4, '2026-11-20 16:45:00', '2 puffs every 4-6 hours as needed',       10, 1),
(1, 2, '2026-11-25 10:00:00', 'Take 1 tablet once daily',                30, 1);

-- Sales: saleAmount = unitPrice x quantitySold
INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount) VALUES
(1, '2026-11-03 10:00:00', 30, 15.00),   -- 30 x 0.50
(2, '2026-11-11 09:30:00', 30,  9.00),   -- 30 x 0.30
(3, '2026-11-16 13:20:00', 20,  5.00);   -- 20 x 0.25