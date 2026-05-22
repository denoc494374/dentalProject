<?php
// ─────────────────────────────────────────────
//  select.php  —  Read / Select Operations
//  Tata Dental Laboratory Management System
// ─────────────────────────────────────────────

header('Content-Type: application/json');
require_once 'auth.php';
requireLogin();
require_once 'config.php';

$action = $_GET['action'] ?? '';

// ── Reusable base query (replaces the dropped view) ──────────────────────────
$base_sql = "
    SELECT
        dc.case_id,
        dc.case_number,
        d.dentist_name,
        p.patient_name,
        dc.job_description,
        dc.date_in,
        dc.due_date,
        dc.is_delivered,
        dc.delivered_at,
        dc.total_amount,
        COALESCE(SUM(py.amount_paid), 0)                        AS total_paid,
        dc.total_amount - COALESCE(SUM(py.amount_paid), 0)      AS balance,
        CASE
            WHEN COALESCE(SUM(py.amount_paid), 0) = 0                       THEN 'Unpaid'
            WHEN COALESCE(SUM(py.amount_paid), 0) >= dc.total_amount        THEN 'Paid'
            ELSE 'Partial'
        END AS payment_status
    FROM dental_cases dc
    JOIN dentists d  ON dc.dentist_id = d.dentist_id
    JOIN patients p  ON dc.patient_id = p.patient_id
    LEFT JOIN payments py ON dc.case_id = py.case_id
";

switch ($action) {

    // ── All cases with payment summary ────────────────────────────────────
    case 'get_cases':
        $conn           = getConnection();
        $status         = $_GET['status']          ?? '';
        $search         = $_GET['search']          ?? '';
        $dentist_filter = (int)($_GET['dentist_filter'] ?? 0);
        $exclude_paid   = (int)($_GET['exclude_paid']   ?? 0);

        $sql    = $base_sql . " WHERE 1=1";
        $params = [];
        $types  = '';

        if ($dentist_filter) {
            $sql    .= " AND dc.dentist_id = ?";
            $params[] = $dentist_filter;
            $types   .= 'i';
        }

        $sql .= " GROUP BY dc.case_id, d.dentist_name, p.patient_name, dc.is_delivered, dc.delivered_at";

        $havings = [];

        if ($search) {
            $like      = "%$search%";
            $havings[] = "(dentist_name LIKE ? OR patient_name LIKE ? OR job_description LIKE ? OR case_number LIKE ?)";
            $params    = array_merge($params, [$like, $like, $like, $like]);
            $types    .= 'ssss';
        }

        if ($exclude_paid) {
            $havings[] = "payment_status != 'Paid'";
        } elseif ($status && in_array($status, ['Paid', 'Partial', 'Unpaid'])) {
            $havings[] = "payment_status = ?";
            $params[]  = $status;
            $types    .= 's';
        }

        if ($havings) {
            $sql .= " HAVING " . implode(' AND ', $havings);
        }

        $sql .= " ORDER BY dc.case_id DESC";

        $stmt = $conn->prepare($sql);
        if ($types) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $cases = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['success' => true, 'data' => $cases]);
        $stmt->close();
        $conn->close();
        break;

    // ── Monthly earnings from audit log ───────────────────────────────────
    case 'get_monthly_earnings':
        $conn   = getConnection();
        $result = $conn->query("
            SELECT
                DATE_FORMAT(logged_at, '%Y-%m')         AS month_key,
                DATE_FORMAT(logged_at, '%M %Y')         AS month_label,
                COUNT(*)                                AS cases_paid,
                SUM(total_amount)                       AS total_earned
            FROM payment_audit_log
            GROUP BY month_key, month_label
            ORDER BY month_key DESC
        ");
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $rows]);
        $conn->close();
        break;

    // ── Single case detail ────────────────────────────────────────────────
    case 'get_case':
        $case_id = (int)($_GET['case_id'] ?? 0);
        $conn    = getConnection();

        $sql  = $base_sql . " WHERE dc.case_id = ? GROUP BY dc.case_id, d.dentist_name, p.patient_name, dc.is_delivered, dc.delivered_at";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $case_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        echo json_encode(['success' => true, 'data' => $row]);
        $stmt->close();
        $conn->close();
        break;

    // ── Payment history for a case ────────────────────────────────────────
    case 'get_payments':
        $case_id = (int)($_GET['case_id'] ?? 0);
        $conn    = getConnection();
        $stmt    = $conn->prepare(
            "SELECT * FROM payments WHERE case_id = ? ORDER BY payment_date DESC"
        );
        $stmt->bind_param("i", $case_id);
        $stmt->execute();
        $payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        echo json_encode(['success' => true, 'data' => $payments]);
        $stmt->close();
        $conn->close();
        break;

    // ── All dentists ──────────────────────────────────────────────────────
    case 'get_dentists':
        $conn   = getConnection();
        $result = $conn->query("SELECT * FROM dentists ORDER BY dentist_name ASC");
        $rows   = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $rows]);
        $conn->close();
        break;

    // ── Patients by dentist ───────────────────────────────────────────────
    case 'get_patients':
        $dentist_id = (int)($_GET['dentist_id'] ?? 0);
        $conn       = getConnection();
        $sql        = "SELECT * FROM patients";
        if ($dentist_id) $sql .= " WHERE dentist_id = $dentist_id";
        $sql     .= " ORDER BY patient_name ASC";
        $patients = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $patients]);
        $conn->close();
        break;

    // ── Audit log ─────────────────────────────────────────────────────────
    case 'get_audit_log':
        $conn   = getConnection();
        $result = $conn->query(
            "SELECT * FROM payment_audit_log ORDER BY logged_at DESC LIMIT 50"
        );
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(['success' => true, 'data' => $rows]);
        $conn->close();
        break;

    // ── Dashboard stats ───────────────────────────────────────────────────
    case 'get_stats':
        $conn  = getConnection();
        $stats = [];

        // Total cases
        $r = $conn->query("SELECT COUNT(*) AS total FROM dental_cases");
        $stats['total_cases'] = $r->fetch_assoc()['total'];

        // Build a subquery for statuses
        $sub = "
            SELECT
                dc.case_id,
                dc.total_amount,
                COALESCE(SUM(py.amount_paid), 0) AS paid
            FROM dental_cases dc
            LEFT JOIN payments py ON dc.case_id = py.case_id
            GROUP BY dc.case_id, dc.total_amount
        ";

        $r = $conn->query("SELECT COUNT(*) AS total FROM ($sub) s WHERE paid >= total_amount AND paid > 0");
        $stats['paid_cases'] = $r->fetch_assoc()['total'];

        $r = $conn->query("SELECT COUNT(*) AS total FROM ($sub) s WHERE paid > 0 AND paid < total_amount");
        $stats['partial_cases'] = $r->fetch_assoc()['total'];

        $r = $conn->query("SELECT COUNT(*) AS total FROM ($sub) s WHERE paid = 0");
        $stats['unpaid_cases'] = $r->fetch_assoc()['total'];

        $r = $conn->query("SELECT COALESCE(SUM(amount_paid), 0) AS total FROM payments");
        $stats['total_collected'] = $r->fetch_assoc()['total'];

        $r = $conn->query("SELECT COALESCE(SUM(total_amount - paid), 0) AS total FROM ($sub) s");
        $stats['total_balance'] = $r->fetch_assoc()['total'];

        $r = $conn->query("
            SELECT COUNT(*) AS total FROM ($sub) s
            JOIN dental_cases dc ON s.case_id = dc.case_id
            WHERE dc.due_date < CURDATE() AND s.paid < s.total_amount
        ");
        $stats['overdue_cases'] = $r->fetch_assoc()['total'];

        echo json_encode(['success' => true, 'data' => $stats]);
        $conn->close();
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Unknown action.']);
        break;
}
?>
