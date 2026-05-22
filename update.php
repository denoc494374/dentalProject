<?php
// ─────────────────────────────────────────────
//  update.php  —  Update Operations
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────

header('Content-Type: application/json');
require_once 'auth.php';
requireLogin();
require_once 'config.php';

$action = $_POST['action'] ?? '';

switch ($action) {

    // ── Toggle Delivered Status ───────────────────────────────────────────
    case 'toggle_delivered':
        $case_id = (int)($_POST['case_id'] ?? 0);
        if (!$case_id) { echo json_encode(['success' => false, 'message' => 'Case ID required.']); exit; }

        $conn = getConnection();

        // Get current status
        $chk  = $conn->prepare("SELECT is_delivered FROM dental_cases WHERE case_id = ?");
        $chk->bind_param("i", $case_id);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();
        $chk->close();

        $new_status   = $row['is_delivered'] ? 0 : 1;
        $delivered_at = $new_status ? date('Y-m-d') : null;

        $stmt = $conn->prepare("UPDATE dental_cases SET is_delivered = ?, delivered_at = ? WHERE case_id = ?");
        $stmt->bind_param("isi", $new_status, $delivered_at, $case_id);

        if ($stmt->execute()) {
            echo json_encode([
                'success'      => true,
                'is_delivered' => $new_status,
                'message'      => $new_status ? 'Case marked as delivered.' : 'Case marked as not yet delivered.',
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }
        $stmt->close();
        $conn->close();
        break;

    // ── Update Dental Case ────────────────────────────────────────────────
    case 'update_case':
        $case_id      = (int)($_POST['case_id']      ?? 0);
        $job_desc     = trim($_POST['job_desc']       ?? '');
        $due_date     = $_POST['due_date']             ?? '';
        $total_amount = (float)($_POST['total_amount'] ?? 0);
        $notes        = trim($_POST['notes']           ?? '');

        if (!$case_id || !$job_desc || !$due_date || $total_amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
            exit;
        }

        $conn = getConnection();
        $stmt = $conn->prepare(
            "UPDATE dental_cases SET job_description = ?, due_date = ?, total_amount = ?, notes = ? WHERE case_id = ?"
        );
        $stmt->bind_param("ssdsi", $job_desc, $due_date, $total_amount, $notes, $case_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Dental case updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Update Dentist ────────────────────────────────────────────────────
    case 'update_dentist':
        $dentist_id   = (int)($_POST['dentist_id']   ?? 0);
        $dentist_name = trim($_POST['dentist_name']   ?? '');
        $clinic_name  = trim($_POST['clinic_name']    ?? '');
        $contact      = trim($_POST['contact']         ?? '');
        $address      = trim($_POST['address']         ?? '');

        if (!$dentist_id || !$dentist_name) {
            echo json_encode(['success' => false, 'message' => 'Dentist ID and name are required.']);
            exit;
        }

        $conn = getConnection();
        $stmt = $conn->prepare(
            "UPDATE dentists SET dentist_name = ?, clinic_name = ?, contact_number = ?, address = ? WHERE dentist_id = ?"
        );
        $stmt->bind_param("ssssi", $dentist_name, $clinic_name, $contact, $address, $dentist_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Dentist updated successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => $conn->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Update Patient ────────────────────────────────────────────────────
    case 'update_patient':
        $patient_id   = (int)($_POST['patient_id']   ?? 0);
        $patient_name = trim($_POST['patient_name']   ?? '');
        $dentist_id   = (int)($_POST['dentist_id']   ?? 0);

        if (!$patient_id || !$patient_name || !$dentist_id) {
            echo json_encode(['success' => false, 'message' => 'All fields required.']);
            exit;
        }

        $conn = getConnection();
        $stmt = $conn->prepare(
            "UPDATE patients SET patient_name = ?, dentist_id = ? WHERE patient_id = ?"
        );
        $stmt->bind_param("sii", $patient_name, $dentist_id, $patient_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Patient updated successfully.']);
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
