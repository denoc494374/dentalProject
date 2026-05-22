<?php
// ─────────────────────────────────────────────
//  delete.php  —  Delete Operations
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────

header('Content-Type: application/json');
require_once 'auth.php';
requireLogin();
require_once 'config.php';

$action = $_POST['action'] ?? '';

switch ($action) {

    // ── Delete Dental Case (cascades payments) ────────────────────────────
    case 'delete_case':
        $case_id = (int)($_POST['case_id'] ?? 0);

        if (!$case_id) {
            echo json_encode(['success' => false, 'message' => 'Case ID is required.']);
            exit;
        }

        $conn = getConnection();

        // Delete payments first (no CASCADE set, manual delete)
        $stmt = $conn->prepare("DELETE FROM payments WHERE case_id = ?");
        $stmt->bind_param("i", $case_id);
        $stmt->execute();
        $stmt->close();

        // Delete audit logs for this case
        $stmt = $conn->prepare("DELETE FROM payment_audit_log WHERE case_id = ?");
        $stmt->bind_param("i", $case_id);
        $stmt->execute();
        $stmt->close();

        // Delete the case
        $stmt = $conn->prepare("DELETE FROM dental_cases WHERE case_id = ?");
        $stmt->bind_param("i", $case_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Dental case and related payments deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Delete a specific Payment ─────────────────────────────────────────
    case 'delete_payment':
        $payment_id = (int)($_POST['payment_id'] ?? 0);

        if (!$payment_id) {
            echo json_encode(['success' => false, 'message' => 'Payment ID is required.']);
            exit;
        }

        $conn = getConnection();
        $stmt = $conn->prepare("DELETE FROM payments WHERE payment_id = ?");
        $stmt->bind_param("i", $payment_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Payment record deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Delete Dentist ────────────────────────────────────────────────────
    case 'delete_dentist':
        $dentist_id = (int)($_POST['dentist_id'] ?? 0);

        if (!$dentist_id) {
            echo json_encode(['success' => false, 'message' => 'Dentist ID is required.']);
            exit;
        }

        $conn = getConnection();

        // Check if dentist has existing cases
        $check = $conn->prepare("SELECT COUNT(*) AS cnt FROM dental_cases WHERE dentist_id = ?");
        $check->bind_param("i", $dentist_id);
        $check->execute();
        $row = $check->get_result()->fetch_assoc();
        $check->close();

        if ($row['cnt'] > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Cannot delete dentist with existing dental cases. Delete the cases first.'
            ]);
            $conn->close();
            exit;
        }

        // Delete patients under this dentist first
        $stmt = $conn->prepare("DELETE FROM patients WHERE dentist_id = ?");
        $stmt->bind_param("i", $dentist_id);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM dentists WHERE dentist_id = ?");
        $stmt->bind_param("i", $dentist_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Dentist and their patients deleted.']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Delete Patient ────────────────────────────────────────────────────
    case 'delete_patient':
        $patient_id = (int)($_POST['patient_id'] ?? 0);

        if (!$patient_id) {
            echo json_encode(['success' => false, 'message' => 'Patient ID is required.']);
            exit;
        }

        $conn = getConnection();

        // Check if patient has existing cases
        $check = $conn->prepare("SELECT COUNT(*) AS cnt FROM dental_cases WHERE patient_id = ?");
        $check->bind_param("i", $patient_id);
        $check->execute();
        $row = $check->get_result()->fetch_assoc();
        $check->close();

        if ($row['cnt'] > 0) {
            echo json_encode([
                'success' => false,
                'message' => 'Cannot delete patient with existing dental cases.'
            ]);
            $conn->close();
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM patients WHERE patient_id = ?");
        $stmt->bind_param("i", $patient_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Patient deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}
?>
