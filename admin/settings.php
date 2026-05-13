<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Settings';
$page_subtitle = 'Customize school, department, and receipt information';
$current_page = 'settings';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_settings'])) {
    $school_name = trim($_POST['school_name']);
    $department_name = trim($_POST['department_name']);
    $school_year = trim($_POST['school_year']);
    $treasurer_name = trim($_POST['treasurer_name']);
    $receipt_note = trim($_POST['receipt_note']);

    $stmt = $conn->prepare("UPDATE settings SET school_name=?, department_name=?, school_year=?, treasurer_name=?, receipt_note=? WHERE id=1");
    $stmt->bind_param('sssss', $school_name, $department_name, $school_year, $treasurer_name, $receipt_note);
    $stmt->execute();

    header('Location: settings.php?saved=1');
    exit;
}

if (isset($_POST['load_demo'])) {
    $conn->query("UPDATE events SET is_active = 0");

    $conn->query("INSERT INTO students (student_name, student_id_no, year_section) VALUES
        ('Ana Santos', '2024-0001', 'BSBA 1-A'),
        ('Miguel Reyes', '2024-0002', 'BSBA 2-B'),
        ('Lea Garcia', '2024-0003', 'BSBA 3-C')
        ON DUPLICATE KEY UPDATE student_name = VALUES(student_name), year_section = VALUES(year_section), is_archived = 0, archived_at = NULL");

    $conn->query("INSERT INTO events (event_name, event_date, fee_amount, description, is_active) VALUES
        ('Department Fee', CURDATE(), 100.00, 'General department contribution', 1),
        ('Acquaintance Party', CURDATE(), 250.00, 'Event fee collection', 0),
        ('Department Shirt', CURDATE(), 450.00, 'Department shirt collection', 0)");

    $student_ids = [];
    $student_result = $conn->query("SELECT id, student_name, student_id_no, year_section FROM students WHERE student_id_no IN ('2024-0001','2024-0002','2024-0003')");
    if ($student_result) {
        while ($student = $student_result->fetch_assoc()) {
            $student_ids[$student['student_id_no']] = $student;
        }
    }

    $acq_id_result = $conn->query("SELECT id FROM events WHERE event_name='Acquaintance Party' ORDER BY id DESC LIMIT 1");
    $shirt_id_result = $conn->query("SELECT id FROM events WHERE event_name='Department Shirt' ORDER BY id DESC LIMIT 1");
    $acq_row = $acq_id_result ? $acq_id_result->fetch_assoc() : null;
    $shirt_row = $shirt_id_result ? $shirt_id_result->fetch_assoc() : null;
    $acq_id = $acq_row['id'] ?? null;
    $shirt_id = $shirt_row['id'] ?? null;

    if (!$acq_id || !$shirt_id || count($student_ids) < 3) {
        die('Demo data could not be loaded because student or event records were not created correctly.');
    }

    $payments = [
        ['2024-0001', $acq_id, 250.00, 250.00, 'Full payment'],
        ['2024-0002', $shirt_id, 450.00, 300.00, 'Partial payment'],
        ['2024-0003', $acq_id, 250.00, 0.00, 'Unpaid']
    ];

    foreach ($payments as $payment) {
        $student = $student_ids[$payment[0]];
        $stmt = $conn->prepare("INSERT INTO student_fees (student_id, student_name, student_id_no, year_section, event_id, amount_due, amount_paid, payment_date, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, CURDATE(), ?)
            ON DUPLICATE KEY UPDATE student_name=VALUES(student_name), student_id_no=VALUES(student_id_no), year_section=VALUES(year_section), amount_due=VALUES(amount_due), amount_paid=VALUES(amount_paid), payment_date=VALUES(payment_date), notes=VALUES(notes), is_archived=0, archived_at=NULL");
        $stmt->bind_param('isssidds', $student['id'], $student['student_name'], $student['student_id_no'], $student['year_section'], $payment[1], $payment[2], $payment[3], $payment[4]);
        $stmt->execute();
    }

    $conn->query("INSERT INTO transactions (description, transaction_type, category, amount, transaction_date, notes) VALUES
        ('Sponsorship from alumni', 'income', 'Sponsorship', 1500.00, CURDATE(), 'For department activity')");

    $conn->query("INSERT INTO expenditures (item_description, category, requested_by, amount, expense_date, receipt_no) VALUES
        ('Bond paper and markers', 'supplies', 'Class Officers', 350.00, CURDATE(), 'OR-0001'),
        ('Snacks for meeting', 'food', 'Event Committee', 500.00, CURDATE(), 'OR-0002')");

    header('Location: settings.php?demo=1');
    exit;
}

if (isset($_POST['reset_data'])) {
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");
    $conn->query("TRUNCATE TABLE student_fees");
    $conn->query("TRUNCATE TABLE students");
    $conn->query("TRUNCATE TABLE transactions");
    $conn->query("TRUNCATE TABLE expenditures");
    $conn->query("TRUNCATE TABLE events");
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");

    header('Location: settings.php?reset=1');
    exit;
}

$settings = get_settings($conn);
include '../include/header.php';
?>

<div class="max-w-3xl">
    <?php if (isset($_GET['saved'])): ?>
        <div class="mb-4 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold">Settings saved.</div>
    <?php endif; ?>
    <?php if (isset($_GET['demo'])): ?>
        <div class="mb-4 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold">Demo data loaded.</div>
    <?php endif; ?>
    <?php if (isset($_GET['reset'])): ?>
        <div class="mb-4 rounded-xl bg-red-50 text-red-700 px-4 py-3 text-sm font-bold">Student, fee, event, transaction, and expenditure data were reset.</div>
    <?php endif; ?>

    <div class="card p-6">
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">System Identity</p>
        <h2 class="font-display text-3xl text-stone-900">Settings</h2>
        <p class="text-sm text-stone-500 mt-1">Customize receipt headers and school information.</p>

        <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6">
            <input type="hidden" name="save_settings" value="1">
            <label>
                <span class="text-xs font-bold text-stone-600">School Name</span>
                <input class="input mt-1" name="school_name" value="<?php echo clean($settings['school_name']); ?>">
            </label>
            <label>
                <span class="text-xs font-bold text-stone-600">Department Name</span>
                <input class="input mt-1" name="department_name" value="<?php echo clean($settings['department_name']); ?>">
            </label>
            <label>
                <span class="text-xs font-bold text-stone-600">School Year</span>
                <input class="input mt-1" name="school_year" value="<?php echo clean($settings['school_year']); ?>">
            </label>
            <label>
                <span class="text-xs font-bold text-stone-600">Treasurer Name</span>
                <input class="input mt-1" name="treasurer_name" value="<?php echo clean($settings['treasurer_name']); ?>">
            </label>
            <label class="sm:col-span-2">
                <span class="text-xs font-bold text-stone-600">Receipt Note</span>
                <textarea class="input mt-1" rows="3" name="receipt_note"><?php echo clean($settings['receipt_note']); ?></textarea>
            </label>
            <div class="sm:col-span-2 flex flex-wrap gap-2">
                <button type="submit" class="btn-primary">Save Settings</button>
            </div>
        </form>
    </div>

    <div class="card p-6 mt-6">
        <p class="font-bold text-sm text-stone-900 mb-2">Data Tools</p>
        <p class="text-sm text-stone-500 mb-4">Use these only while testing or presenting the system.</p>
        <div class="flex flex-wrap gap-2">
            <form method="POST" onsubmit="return confirm('Load demo records? This will add sample data to existing records.')">
                <button type="submit" name="load_demo" value="1" class="btn-light">Load Demo Data</button>
            </form>
            <form method="POST" onsubmit="return confirm('Reset all records? This cannot be undone.')">
                <button type="submit" name="reset_data" value="1" class="btn-danger">Reset Data</button>
            </form>
        </div>
    </div>
</div>

<?php include '../include/footer.php'; ?>
