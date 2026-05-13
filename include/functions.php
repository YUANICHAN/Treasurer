<?php
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function peso($amount) {
    return '₱' . number_format((float)$amount, 2);
}

function query_value($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) return 0;
    $row = $result->fetch_assoc();
    return $row ? (float)$row['total'] : 0;
}

function get_settings($conn) {
    $result = $conn->query("SELECT * FROM settings WHERE id = 1");
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return [
        'school_name' => 'Your School Name',
        'department_name' => 'Department Treasury',
        'school_year' => '2024-2025',
        'treasurer_name' => 'Department Treasurer',
        'receipt_note' => 'Please keep this receipt as proof of payment.'
    ];
}

function fee_status($due, $paid) {
    $due = (float)$due;
    $paid = (float)$paid;

    if ($due > 0 && $paid >= $due) return 'paid';
    if ($paid > 0 && $paid < $due) return 'partial';
    return 'unpaid';
}

function status_badge($status) {
    if ($status == 'paid') {
        return '<span class="badge badge-green">Paid</span>';
    }
    if ($status == 'partial') {
        return '<span class="badge badge-yellow">Partial</span>';
    }
    return '<span class="badge badge-red">Unpaid</span>';
}

function type_badge($type) {
    if ($type == 'income') {
        return '<span class="badge badge-green">Income</span>';
    }
    return '<span class="badge badge-red">Expense</span>';
}

function category_name($category) {
    $names = [
        'supplies' => 'Supplies',
        'events' => 'Events',
        'utilities' => 'Utilities',
        'food' => 'Food & Catering',
        'transport' => 'Transportation',
        'other' => 'Other'
    ];

    return $names[$category] ?? ucfirst($category);
}


function ensure_default_fee_records($conn) {
    $sql = "INSERT INTO student_fees (student_id, student_name, student_id_no, year_section, event_id, custom_fee_name, amount_due, amount_paid, payment_date, notes)
        SELECT s.id, s.student_name, s.student_id_no, s.year_section, e.id, NULL, e.fee_amount, 0.00, NULL, ''
        FROM students s
        CROSS JOIN events e
        WHERE s.is_archived = 0
            AND e.is_archived = 0
            AND NOT EXISTS (
                SELECT 1
                FROM student_fees sf
                WHERE sf.event_id = e.id
                    AND sf.is_archived = 0
                    AND (sf.student_id = s.id OR (sf.student_id IS NULL AND sf.student_id_no = s.student_id_no))
            )";
    $conn->query($sql);
}

function get_student_fee_rows($conn) {
    ensure_default_fee_records($conn);
    $rows = [];
    $sql = "SELECT
            sf.id AS id,
            s.id AS student_id,
            s.student_name,
            s.student_id_no,
            s.year_section,
            e.id AS event_id,
            e.event_name,
            e.fee_amount,
            COALESCE(sf.custom_fee_name, e.event_name) AS custom_fee_name,
            COALESCE(sf.amount_due, e.fee_amount) AS amount_due,
            COALESCE(sf.amount_paid, 0) AS amount_paid,
            sf.payment_date,
            sf.notes,
            COALESCE(sf.created_at, s.created_at) AS created_at
        FROM students s
        CROSS JOIN events e
        LEFT JOIN student_fees sf
            ON sf.event_id = e.id
            AND sf.is_archived = 0
            AND (sf.student_id = s.id OR (sf.student_id IS NULL AND sf.student_id_no = s.student_id_no))
        WHERE s.is_archived = 0
            AND e.is_archived = 0
        ORDER BY s.student_name ASC, e.event_name ASC";

    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $row['fee_name'] = get_fee_name($row);
            $row['status'] = fee_status($row['amount_due'], $row['amount_paid']);
            $rows[] = $row;
        }
    }

    return $rows;
}

function get_stats($conn) {
    $student_collected = query_value($conn, "SELECT COALESCE(SUM(amount_paid),0) AS total FROM student_fees WHERE is_archived = 0");
    $manual_income = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE transaction_type = 'income' AND is_archived = 0");
    $manual_expense = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE transaction_type = 'expense' AND is_archived = 0");
    $expenditures = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM expenditures WHERE is_archived = 0");

    $pending = query_value($conn, "SELECT COALESCE(SUM(GREATEST(COALESCE(sf.amount_due, e.fee_amount) - COALESCE(sf.amount_paid, 0), 0)),0) AS total
        FROM students s
        CROSS JOIN events e
        LEFT JOIN student_fees sf
            ON sf.event_id = e.id
            AND sf.is_archived = 0
            AND (sf.student_id = s.id OR (sf.student_id IS NULL AND sf.student_id_no = s.student_id_no))
        WHERE s.is_archived = 0 AND e.is_archived = 0");

    $pending_count_result = $conn->query("SELECT COUNT(*) AS total FROM (
        SELECT s.id AS student_id, e.id AS event_id,
            COALESCE(sf.amount_due, e.fee_amount) AS amount_due,
            COALESCE(sf.amount_paid, 0) AS amount_paid
        FROM students s
        CROSS JOIN events e
        LEFT JOIN student_fees sf
            ON sf.event_id = e.id
            AND sf.is_archived = 0
            AND (sf.student_id = s.id OR (sf.student_id IS NULL AND sf.student_id_no = s.student_id_no))
        WHERE s.is_archived = 0 AND e.is_archived = 0
    ) fee_rows WHERE amount_paid < amount_due");
    $pending_count_row = $pending_count_result ? $pending_count_result->fetch_assoc() : ['total' => 0];

    $student_count_result = $conn->query("SELECT COUNT(*) AS total FROM students WHERE is_archived = 0");
    $student_count_row = $student_count_result ? $student_count_result->fetch_assoc() : ['total' => 0];

    $event_count_result = $conn->query("SELECT COUNT(*) AS total FROM events WHERE is_archived = 0");
    $event_count_row = $event_count_result ? $event_count_result->fetch_assoc() : ['total' => 0];

    $collected = $student_collected + $manual_income;
    $expenses = $manual_expense + $expenditures;

    return [
        'collected' => $collected,
        'student_collected' => $student_collected,
        'pending' => $pending,
        'expenses' => $expenses,
        'balance' => $collected - $expenses,
        'pending_count' => (int)$pending_count_row['total'],
        'student_count' => (int)$student_count_row['total'],
        'event_count' => (int)$event_count_row['total']
    ];
}

function get_fee_name($row) {
    if (!empty($row['event_name'])) return $row['event_name'];
    if (!empty($row['custom_fee_name'])) return $row['custom_fee_name'];
    return 'General Fee';
}
?>
