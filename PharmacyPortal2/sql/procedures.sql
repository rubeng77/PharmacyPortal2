-- procedures.sql
-- Stored procedures for Pharmacy Portal 2.0: ProcessSale and AddOrUpdateUser.
-- Run after schema.sql and seed.sql.
-- In phpMyAdmin, paste into the SQL tab: the DELIMITER lines are needed
-- because the procedure bodies contain semicolons.

USE pharmacy_portal_db;

DROP PROCEDURE IF EXISTS ProcessSale;
DROP PROCEDURE IF EXISTS AddOrUpdateUser;

DELIMITER //

-- ---------------------------------------------------------------
-- ProcessSale(prescriptionId, quantitySold)
-- Records one sale and lowers the medication's inventory, all in one
-- transaction. If anything fails, everything is rolled back.
-- saleAmount = Medications.unitPrice x quantitySold
-- ---------------------------------------------------------------
CREATE PROCEDURE ProcessSale(
    IN p_prescriptionId INT,
    IN p_quantitySold   INT
)
BEGIN
    DECLARE v_medicationId INT;
    DECLARE v_unitPrice    DECIMAL(10,2);
    DECLARE v_available    INT;
    DECLARE v_message      VARCHAR(200);

    -- If any error happens after the transaction starts,
    -- undo everything and pass the error back to the caller.
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    -- 1. The quantity must be positive
    IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Quantity sold must be a positive number.';
    END IF;

    -- 2. The prescription must exist
    IF NOT EXISTS (SELECT 1 FROM Prescriptions
                   WHERE prescriptionId = p_prescriptionId) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Prescription not found.';
    END IF;

    START TRANSACTION;

    -- Find the medication and its price for this prescription
    SELECT p.medicationId, m.unitPrice
      INTO v_medicationId, v_unitPrice
      FROM Prescriptions AS p
      INNER JOIN Medications AS m ON m.medicationId = p.medicationId
     WHERE p.prescriptionId = p_prescriptionId;

    -- Read the current stock and lock the row until COMMIT/ROLLBACK
    SELECT quantityAvailable
      INTO v_available
      FROM Inventory
     WHERE medicationId = v_medicationId
       FOR UPDATE;

    -- 3. There must be enough stock
    IF v_available IS NULL OR v_available < p_quantitySold THEN
        SET v_message = CONCAT('Insufficient stock: requested ',
                               p_quantitySold, ', available ',
                               IFNULL(v_available, 0), '.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_message;
    END IF;

    -- 4. Record the sale
    INSERT INTO Sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, NOW(), p_quantitySold,
            v_unitPrice * p_quantitySold);

    -- 5. Lower the inventory exactly once
    UPDATE Inventory
       SET quantityAvailable = quantityAvailable - p_quantitySold
     WHERE medicationId = v_medicationId;

    COMMIT;
END //

-- ---------------------------------------------------------------
-- AddOrUpdateUser(userId, userName, contactInfo, userType)
--   userId NULL      -> insert a new user
--   userId a number  -> update that user
-- Validates the user type and that the username is not taken.
-- ---------------------------------------------------------------
CREATE PROCEDURE AddOrUpdateUser(
    IN p_userId      INT,
    IN p_userName    VARCHAR(45),
    IN p_contactInfo VARCHAR(200),
    IN p_userType    VARCHAR(20)
)
BEGIN
    -- The user type must be patient or pharmacist
    IF p_userType NOT IN ('patient', 'pharmacist') OR p_userType IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'User type must be patient or pharmacist.';
    END IF;

    -- The username cannot be blank
    IF p_userName IS NULL OR TRIM(p_userName) = '' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Username cannot be blank.';
    END IF;

    IF p_userId IS NULL THEN
        -- INSERT: the username must not already exist
        IF EXISTS (SELECT 1 FROM Users WHERE userName = p_userName) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Username already exists.';
        END IF;

        INSERT INTO Users (userName, contactInfo, userType)
        VALUES (TRIM(p_userName), p_contactInfo, p_userType);
    ELSE
        -- UPDATE: the user must exist
        IF NOT EXISTS (SELECT 1 FROM Users WHERE userId = p_userId) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'User not found.';
        END IF;

        -- No OTHER user may already have the new username
        IF EXISTS (SELECT 1 FROM Users
                   WHERE userName = p_userName AND userId <> p_userId) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Username already exists.';
        END IF;

        UPDATE Users
           SET userName    = TRIM(p_userName),
               contactInfo = p_contactInfo,
               userType    = p_userType
         WHERE userId = p_userId;
    END IF;
END //

DELIMITER ;