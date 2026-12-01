<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Database access layer. Complete the marked TODO methods.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */
class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        // Set these environment variables, or replace the defaults locally.
        // Never commit real credentials to a public repository.
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    /** WORKING EXAMPLE: retrieve prescriptions and medication names with a JOIN. */
    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** WORKING EXAMPLE: look up a patient safely using a prepared statement. */
    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
    if ($quantity < 1) {
            throw new Exception('Quantity must be more than 0.');
        }

        $patient = $this->findPatientByUsername($patientUserName);
        if ($patient == null) {
            throw new Exception('No patient found with that username.');
        }

        $stmt = $this->connection->prepare(
            'SELECT medicationId FROM Medications WHERE medicationId = ?'
        );
        $stmt->bind_param('i', $medicationId);
        $stmt->execute();
        $medication = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($medication == null) {
            throw new Exception('No medication found with that ID.');
        }

        $userId = $patient['userId'];
        $stmt = $this->connection->prepare(
            'INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity)
             VALUES (?, ?, NOW(), ?, ?)'
        );
        $stmt->bind_param('iisi', $userId, $medicationId, $dosageInstructions, $quantity);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();
        return $newId;
    }

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        if ($userType != 'patient' && $userType != 'pharmacist') {
            throw new Exception('User type must be patient or pharmacist.');
        }
        if ($userName == '') {
            throw new Exception('Username cannot be blank.');
        }

        $stmt = $this->connection->prepare(
            'SELECT userId FROM Users WHERE userName = ?'
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($user != null) {
            throw new Exception('That username is already taken.');
        }

        $stmt = $this->connection->prepare(
            'INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)'
        );
        $stmt->bind_param('sss', $userName, $contactInfo, $userType);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();
        return $newId;
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        $sql = 'SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable
                FROM MedicationInventoryView
                ORDER BY medicationName';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        $stmt = $this->connection->prepare(
            'SELECT p.prescriptionId, u.userName, m.medicationName, m.dosage,
                    p.prescribedDate, p.dosageInstructions, p.quantity, p.refillCount
             FROM Prescriptions AS p
             INNER JOIN Users AS u ON u.userId = p.userId
             INNER JOIN Medications AS m ON m.medicationId = p.medicationId
             WHERE p.userId = ?
             ORDER BY p.prescribedDate DESC'
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
    public function getLowStockMedications(int $threshold): array
    {
        if ($threshold < 0) {
            throw new Exception('Threshold cannot be negative.');
        }

        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, m.dosage, i.quantityAvailable
             FROM Medications AS m
             INNER JOIN Inventory AS i ON i.medicationId = m.medicationId
             WHERE i.quantityAvailable <= ?
             ORDER BY i.quantityAvailable'
        );
        $stmt->bind_param('i', $threshold);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(int $prescriptionId, int $quantitySold): void
    {
        if ($quantitySold < 1) {
            throw new Exception('Quantity sold must be more than 0.');
        }

        try {
            $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
            $stmt->bind_param('ii', $prescriptionId, $quantitySold);
            $stmt->execute();
            $stmt->close();
        } catch (Exception $e) {
            throw new Exception('Sale failed. Check the prescription ID and make sure there is enough stock.');
        }
    
    }
}
