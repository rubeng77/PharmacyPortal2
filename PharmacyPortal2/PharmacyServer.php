<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Controller / routing layer. Complete the marked TODO actions.
 * The original project's templates are NOT included in these two PHP files.
 * Keep or create the referenced templates as part of your implementation.
 */
require_once __DIR__ . '/PharmacyDatabase.php';

class PharmacyPortal
{
    private PharmacyDatabase $db;

    public function __construct()
    {
        $this->db = new PharmacyDatabase();
    }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription':
                    $this->addPrescription();
                    break;
                case 'viewPrescription':
                    $this->viewPrescriptions();
                    break;
                case 'viewInventory':
                    $this->viewInventory();
                    break;
                case 'addUser':
                    $this->addUser();
                    break;
                case 'patientHistory':
                    $this->patientHistory();
                    break;
                case 'lowStock':
                    $this->lowStock();
                    break;
                case 'processSale':
                    $this->processSale();
                    break;
                default:
                    $this->home();
            }
        } catch (Throwable $error) {
            // Starter-only error handler. Students should avoid displaying
            // sensitive DB details in production and implement user-friendly errors.
            http_response_code(500);
            error_log($error->getMessage());
            echo 'Unable to complete the request. Check the application log.';
        }
    }

    /** WORKING EXAMPLE: include the homepage template. */
    private function home(): void
    {
        include __DIR__ . '/templates/home.php';
    }

    /** WORKING EXAMPLE: call a DB method and pass rows to a template. */
    private function viewPrescriptions(): void
    {
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    /** PARTIAL EXAMPLE: validation + routing provided; DB insert is student work. */
    private function addPrescription(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }

        $patientUserName = trim((string) ($_POST['patient_username'] ?? ''));
        $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $instructions = trim((string) ($_POST['dosage_instructions'] ?? ''));

        if ($patientUserName === '' || $medicationId === false || $medicationId < 1
            || $quantity === false || $quantity < 1) {
            http_response_code(400);
            echo 'Provide a patient username, valid medication ID, and positive quantity.';
            return;
        }

        // TODO: Complete PharmacyDatabase::addPrescription() so this works.
       try {
            $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
        } catch (Exception $e) {
            $error = $e->getMessage();
            include __DIR__ . '/templates/addPrescription.php';
            return;
        }
        header('Location: index.php?action=viewPrescription');
        exit;
    }

    /** STUDENT TASK: finish each route and create the corresponding template. */
    private function viewInventory(): void
    {
        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/viewInventory.php';
    }

    private function addUser(): void
    {
        // TODO: Handle GET form + POST validation + addUser() + redirect.
        // Shows the form
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if (isset($_GET['newId'])) {
                $message = 'User added. New user ID: ' . $_GET['newId'];
            }
            include __DIR__ . '/templates/addUser.php';
            return;
            }

        // The form was submitted
        $userName = trim($_POST['user_name'] ?? '');
        $contactInfo = trim($_POST['contact_info'] ?? '');
        $userType = $_POST['user_type'] ?? '';

        try {
            $newId = $this->db->addUser($userName, $contactInfo, $userType);
        } catch (Exception $e) {
            $error = $e->getMessage();
            include __DIR__ . '/templates/addUser.php';
            return;
        }
        header('Location: index.php?action=addUser&newId=' . $newId);
        exit;
    }

    private function patientHistory(): void
    {
         if (isset($_GET['patient_id'])) {
            $patientId = (int) $_GET['patient_id'];
            if ($patientId < 1) {
                $error = 'Patient ID must be a number greater than 0.';
            } else {
                $history = $this->db->getPatientPrescriptionHistory($patientId);
            }
        }
        include __DIR__ . '/templates/patientHistory.php';
    }

    private function lowStock(): void
    {
       if (isset($_GET['threshold'])) {
            $threshold = (int) $_GET['threshold'];
            try {
                $lowStock = $this->db->getLowStockMedications($threshold);
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
        include __DIR__ . '/templates/lowStock.php';
    }

    private function processSale(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $prescriptionId = (int) ($_POST['prescription_id'] ?? 0);
            $quantitySold = (int) ($_POST['quantity_sold'] ?? 0);

            try {
                $this->db->processSale($prescriptionId, $quantitySold);
                $message = 'Sale completed. Inventory was updated.';
            } catch (Exception $e) {
                $error = $e->getMessage() . ' No changes were made.';
            }
        }

        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/processSale.php';
    }
}

$portal = new PharmacyPortal();
$portal->handleRequest();
