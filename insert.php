<?php
// ─────────────────────────────────────────────
//  insert.php  —  Create / Insert Operations
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────

header('Content-Type: application/json');
require_once 'auth.php';
requireLogin();
require_once 'config.php';

$action = $_POST['action'] ?? '';

switch ($action) {

    // ── Dentist Bulk Payment (distributes across unpaid cases oldest-first) ──
    case 'dentist_bulk_payment':
        $dentist_id     = (int)($_POST['dentist_id']     ?? 0);
        $amount         = (float)($_POST['amount']        ?? 0);
        $payment_date   = $_POST['payment_date']           ?? '';
        $payment_method = $_POST['payment_method']         ?? 'Cash';
        $remarks        = trim($_POST['remarks']           ?? '');

        if (!$dentist_id || $amount <= 0 || !$payment_date) {
            echo json_encode(['success' => false, 'message' => 'Dentist, amount, and date are required.']);
            exit;
        }

        $conn = getConnection();

        // Fetch all unpaid/partial cases for this dentist, oldest first
        $stmt = $conn->prepare("
            SELECT
                dc.case_id,
                dc.total_amount,
                COALESCE(SUM(py.amount_paid), 0) AS paid
            FROM dental_cases dc
            LEFT JOIN payments py ON dc.case_id = py.case_id
            WHERE dc.dentist_id = ?
            GROUP BY dc.case_id, dc.total_amount
            HAVING paid < dc.total_amount
            ORDER BY dc.date_in ASC, dc.case_id ASC
        ");
        $stmt->bind_param("i", $dentist_id);
        $stmt->execute();
        $cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (!$cases) {
            echo json_encode(['success' => false, 'message' => 'No unpaid cases found for this dentist.']);
            $conn->close();
            exit;
        }

        $conn->begin_transaction();
        try {
            $remaining     = $amount;
            $cases_settled = 0;

            foreach ($cases as $case) {
                if ($remaining <= 0) break;

                $case_balance = $case['total_amount'] - $case['paid'];
                $apply        = min($remaining, $case_balance);

                $ins = $conn->prepare(
                    "INSERT INTO payments (case_id, amount_paid, payment_date, payment_method, remarks)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $ins->bind_param("idsss", $case['case_id'], $apply, $payment_date, $payment_method, $remarks);
                $ins->execute();
                $ins->close();

                $remaining -= $apply;
                if ($apply >= $case_balance) $cases_settled++;
            }

            $conn->commit();

            // Calculate new total balance for this dentist
            $chk = $conn->prepare("
                SELECT COALESCE(SUM(dc.total_amount - COALESCE(p2.paid,0)),0) AS total_balance
                FROM dental_cases dc
                LEFT JOIN (
                    SELECT case_id, SUM(amount_paid) AS paid FROM payments GROUP BY case_id
                ) p2 ON dc.case_id = p2.case_id
                WHERE dc.dentist_id = ?
            ");
            $chk->bind_param("i", $dentist_id);
            $chk->execute();
            $bal = $chk->get_result()->fetch_assoc();
            $chk->close();

            echo json_encode([
                'success'       => true,
                'message'       => 'Payment distributed successfully.',
                'cases_settled' => $cases_settled,
                'remaining'     => $bal['total_balance'],
            ]);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    // ── Add Dentist only ──────────────────────────────────────────────────
    case 'add_dentist':
        $dentist_name = trim($_POST['dentist_name'] ?? '');
        $clinic_name  = trim($_POST['clinic_name']  ?? '');
        $contact      = trim($_POST['contact']       ?? '');
        $address      = trim($_POST['address']       ?? '');

        if (!$dentist_name) {
            echo json_encode(['success' => false, 'message' => 'Dentist name is required.']);
            exit;
        }

        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO dentists (dentist_name, clinic_name, contact_number, address) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $dentist_name, $clinic_name, $contact, $address);

        if ($stmt->execute()) {
            echo json_encode([
                'success'    => true,
                'message'    => 'Dentist added successfully.',
                'dentist_id' => $conn->insert_id,
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Add Dental Case (auto case number + auto patient) ────────────────
    case 'add_case':
        $dentist_id   = (int)($_POST['dentist_id']    ?? 0);
        $patient_name = trim($_POST['patient_name']   ?? '');
        $job_desc     = trim($_POST['job_desc']        ?? '');
        $date_in      = $_POST['date_in']              ?? '';
        $due_date     = $_POST['due_date']             ?? '';
        $total_amount = (float)($_POST['total_amount'] ?? 0);
        $notes        = trim($_POST['notes']           ?? '');

        if (!$dentist_id || !$patient_name || !$job_desc || !$date_in || !$due_date || $total_amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
            exit;
        }

        $conn = getConnection();
        $conn->begin_transaction();

        try {
            // Auto-generate case number: CASE-YYYYMM-XXXX
            $count_row   = $conn->query("SELECT COUNT(*) AS cnt FROM dental_cases")->fetch_assoc();
            $next_num    = str_pad($count_row['cnt'] + 1, 4, '0', STR_PAD_LEFT);
            $case_number = 'CASE-' . date('Ym') . '-' . $next_num;

            // Check if patient already exists under this dentist, else create
            $chk = $conn->prepare("SELECT patient_id FROM patients WHERE patient_name = ? AND dentist_id = ? LIMIT 1");
            $chk->bind_param("si", $patient_name, $dentist_id);
            $chk->execute();
            $chk->bind_result($patient_id);
            $chk->fetch();
            $chk->close();

            if (!$patient_id) {
                $ins = $conn->prepare("INSERT INTO patients (patient_name, dentist_id) VALUES (?, ?)");
                $ins->bind_param("si", $patient_name, $dentist_id);
                $ins->execute();
                $patient_id = $conn->insert_id;
                $ins->close();
            }

            // Insert the dental case
            $stmt = $conn->prepare(
                "INSERT INTO dental_cases
                    (case_number, dentist_id, patient_id, job_description, date_in, due_date, total_amount, notes, is_delivered)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)"
            );
            $stmt->bind_param("siisssds", $case_number, $dentist_id, $patient_id, $job_desc, $date_in, $due_date, $total_amount, $notes);
            $stmt->execute();
            $case_id = $conn->insert_id;
            $stmt->close();

            $conn->commit();
            echo json_encode([
                'success'     => true,
                'message'     => 'Dental case added successfully.',
                'case_id'     => $case_id,
                'case_number' => $case_number,
            ]);

        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['success' => false, 'message' => 'Failed: ' . $e->getMessage()]);
        }

        $conn->close();
        break;

    // ── Record Payment ────────────────────────────────────────────────────
    case 'add_payment':
        $case_id        = (int)($_POST['case_id']        ?? 0);
        $amount_paid    = (float)($_POST['amount_paid']   ?? 0);
        $payment_date   = $_POST['payment_date']           ?? '';
        $payment_method = $_POST['payment_method']         ?? 'Cash';
        $remarks        = trim($_POST['remarks']           ?? '');

        if (!$case_id || $amount_paid <= 0 || !$payment_date) {
            echo json_encode(['success' => false, 'message' => 'Case, amount, and payment date are required.']);
            exit;
        }

        $conn = getConnection();

        $check = $conn->prepare(
            "SELECT total_amount,
                    COALESCE((SELECT SUM(amount_paid) FROM payments WHERE case_id = ?), 0) AS paid
             FROM dental_cases WHERE case_id = ?"
        );
        $check->bind_param("ii", $case_id, $case_id);
        $check->execute();
        $row = $check->get_result()->fetch_assoc();
        $check->close();

        $balance = $row['total_amount'] - $row['paid'];

        if ($amount_paid > $balance) {
            echo json_encode(['success' => false, 'message' => "Payment exceeds remaining balance of ₱" . number_format($balance, 2) . "."]);
            $conn->close();
            exit;
        }

        $stmt = $conn->prepare(
            "INSERT INTO payments (case_id, amount_paid, payment_date, payment_method, remarks)
             VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("idsss", $case_id, $amount_paid, $payment_date, $payment_method, $remarks);

        if ($stmt->execute()) {
            $new_paid    = $row['paid'] + $amount_paid;
            $new_balance = $row['total_amount'] - $new_paid;
            echo json_encode([
                'success'           => true,
                'message'           => 'Payment recorded successfully.',
                'total_paid'        => $new_paid,
                'remaining_balance' => $new_balance,
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    // ── Add Patient only ──────────────────────────────────────────────────
    case 'add_patient':
        $patient_name = trim($_POST['patient_name'] ?? '');
        $dentist_id   = (int)($_POST['dentist_id']  ?? 0);

        if (!$patient_name || !$dentist_id) {
            echo json_encode(['success' => false, 'message' => 'Patient name and dentist are required.']);
            exit;
        }

        $conn = getConnection();
        $stmt = $conn->prepare("INSERT INTO patients (patient_name, dentist_id) VALUES (?, ?)");
        $stmt->bind_param("si", $patient_name, $dentist_id);

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Patient added successfully.', 'patient_id' => $conn->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => $stmt->error]);
        }

        $stmt->close();
        $conn->close();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}
?>
