<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Archive';
$page_subtitle = 'Restore or permanently delete archived records';
$current_page = 'archive';

// Restore or permanently delete archived record
if (isset($_GET['action']) && isset($_GET['table']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $table = $_GET['table'];
    $id = intval($_GET['id']);

    $allowed_tables = ['students', 'student_fees', 'transactions', 'expenditures', 'events'];

    if (in_array($table, $allowed_tables)) {
        if ($action == 'restore') {
            $stmt = $conn->prepare("UPDATE $table SET is_archived = 0, archived_at = NULL WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            header("Location: archive.php?message=Record restored successfully");
            exit;
        }

        if ($action == 'delete') {
            $stmt = $conn->prepare("DELETE FROM $table WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            header("Location: archive.php?message=Record permanently deleted");
            exit;
        }
    }
}

// Get archived student profiles
$student_profiles_result = $conn->query("SELECT * FROM students WHERE is_archived = 1 ORDER BY archived_at DESC");
$student_profiles = [];
if ($student_profiles_result) {
    while ($row = $student_profiles_result->fetch_assoc()) {
        $student_profiles[] = $row;
    }
}

// Get archived student fee payment records
$students_result = $conn->query("SELECT sf.*, e.event_name FROM student_fees sf LEFT JOIN events e ON sf.event_id = e.id WHERE sf.is_archived = 1 ORDER BY sf.archived_at DESC");
$students = [];
if ($students_result) {
    while ($row = $students_result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get archived transactions
$trans_result = $conn->query("SELECT * FROM transactions WHERE is_archived = 1 ORDER BY archived_at DESC");
$transactions = [];
if ($trans_result) {
    while ($row = $trans_result->fetch_assoc()) {
        $transactions[] = $row;
    }
}

// Get archived expenditures
$exp_result = $conn->query("SELECT * FROM expenditures WHERE is_archived = 1 ORDER BY archived_at DESC");
$expenditures = [];
if ($exp_result) {
    while ($row = $exp_result->fetch_assoc()) {
        $expenditures[] = $row;
    }
}

// Get archived events
$events_result = $conn->query("SELECT * FROM events WHERE is_archived = 1 ORDER BY archived_at DESC");
$events = [];
if ($events_result) {
    while ($row = $events_result->fetch_assoc()) {
        $events[] = $row;
    }
}

include '../include/header.php';
?>


<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Archived Records</p>
        <h2 class="font-display text-3xl text-stone-900">Archive</h2>
        <p class="text-sm text-stone-500 mt-1">Restore records or permanently delete them from the system.</p>
    </div>
</div>

<?php if (isset($_GET['message'])): ?>
    <div class="mb-6 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold border border-green-200">
        <?php echo clean($_GET['message']); ?>
    </div>
<?php endif; ?>

<?php if (count($student_profiles) == 0 && count($students) == 0 && count($transactions) == 0 && count($expenditures) == 0 && count($events) == 0): ?>
    <div class="card p-8 text-center">
        <p class="text-stone-400 text-lg">No archived records found.</p>
    </div>
<?php else: ?>

    <!-- Archived Student Profiles -->
    <?php if (count($student_profiles) > 0): ?>
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <p class="font-bold text-sm text-stone-900">Archived Students</p>
                <span class="text-xs text-stone-400"><?php echo count($student_profiles); ?> record(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="table-head">
                            <th class="text-left table-cell">Student</th>
                            <th class="text-left table-cell">ID No.</th>
                            <th class="text-left table-cell">Year & Section</th>
                            <th class="text-left table-cell">Archived</th>
                            <th class="text-right table-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($student_profiles as $row): ?>
                            <tr>
                                <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['student_name']); ?></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($row['student_id_no']); ?></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($row['year_section']); ?></td>
                                <td class="table-cell text-xs text-stone-400"><?php echo clean($row['archived_at']); ?></td>
                                <td class="table-cell text-right whitespace-nowrap space-x-2">
                                    <a class="btn-light py-2" href="archive.php?action=restore&table=students&id=<?php echo $row['id']; ?>">Restore</a>
                                    <a class="btn-danger" onclick="openDeleteModal('Permanently delete this student?', 'archive.php?action=delete&table=students&id=<?php echo $row['id']; ?>')" href="javascript:void(0)">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Archived Student Fee Payment Records -->
    <?php if (count($students) > 0): ?>
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <p class="font-bold text-sm text-stone-900">Archived Student Fee Payment Records</p>
                <span class="text-xs text-stone-400"><?php echo count($students); ?> record(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="table-head">
                            <th class="text-left table-cell">Student</th>
                            <th class="text-left table-cell">ID No.</th>
                            <th class="text-right table-cell">Due</th>
                            <th class="text-right table-cell">Paid</th>
                            <th class="text-left table-cell">Archived</th>
                            <th class="text-right table-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $row): ?>
                            <tr>
                                <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['student_name']); ?></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($row['student_id_no']); ?></td>
                                <td class="table-cell text-right font-bold"><?php echo peso($row['amount_due']); ?></td>
                                <td class="table-cell text-right font-bold text-green-700"><?php echo peso($row['amount_paid']); ?></td>
                                <td class="table-cell text-xs text-stone-400"><?php echo clean($row['archived_at']); ?></td>
                                <td class="table-cell text-right whitespace-nowrap space-x-2">
                                    <a class="btn-light py-2" href="archive.php?action=restore&table=student_fees&id=<?php echo $row['id']; ?>">Restore</a>
                                    <a class="btn-danger" onclick="openDeleteModal('Permanently delete this student record?', 'archive.php?action=delete&table=student_fees&id=<?php echo $row['id']; ?>')" href="javascript:void(0)">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Archived Transactions -->
    <?php if (count($transactions) > 0): ?>
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <p class="font-bold text-sm text-stone-900">Archived Transactions</p>
                <span class="text-xs text-stone-400"><?php echo count($transactions); ?> record(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="table-head">
                            <th class="text-left table-cell">Description</th>
                            <th class="text-left table-cell">Category</th>
                            <th class="text-left table-cell">Type</th>
                            <th class="text-right table-cell">Amount</th>
                            <th class="text-left table-cell">Archived</th>
                            <th class="text-right table-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $row): ?>
                            <tr>
                                <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['description']); ?></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($row['category']); ?></td>
                                <td class="table-cell"><?php echo type_badge($row['transaction_type']); ?></td>
                                <td class="table-cell text-right font-bold <?php echo $row['transaction_type'] == 'income' ? 'text-green-700' : 'text-red-600'; ?>"><?php echo peso($row['amount']); ?></td>
                                <td class="table-cell text-xs text-stone-400"><?php echo clean($row['archived_at']); ?></td>
                                <td class="table-cell text-right whitespace-nowrap space-x-2">
                                    <a class="btn-light py-2" href="archive.php?action=restore&table=transactions&id=<?php echo $row['id']; ?>">Restore</a>
                                    <a class="btn-danger" onclick="openDeleteModal('Permanently delete this transaction?', 'archive.php?action=delete&table=transactions&id=<?php echo $row['id']; ?>')" href="javascript:void(0)">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Archived Expenditures -->
    <?php if (count($expenditures) > 0): ?>
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <p class="font-bold text-sm text-stone-900">Archived Expenditures</p>
                <span class="text-xs text-stone-400"><?php echo count($expenditures); ?> record(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="table-head">
                            <th class="text-left table-cell">Item</th>
                            <th class="text-left table-cell">Category</th>
                            <th class="text-left table-cell">Requested By</th>
                            <th class="text-right table-cell">Amount</th>
                            <th class="text-left table-cell">Archived</th>
                            <th class="text-right table-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenditures as $row): ?>
                            <tr>
                                <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['item_description']); ?></td>
                                <td class="table-cell text-xs"><span class="badge" style="background:#f5f5f4;color:#57534e;"><?php echo category_name($row['category']); ?></span></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($row['requested_by']); ?></td>
                                <td class="table-cell text-right font-bold text-red-600"><?php echo peso($row['amount']); ?></td>
                                <td class="table-cell text-xs text-stone-400"><?php echo clean($row['archived_at']); ?></td>
                                <td class="table-cell text-right whitespace-nowrap space-x-2">
                                    <a class="btn-light py-2" href="archive.php?action=restore&table=expenditures&id=<?php echo $row['id']; ?>">Restore</a>
                                    <a class="btn-danger" onclick="openDeleteModal('Permanently delete this expenditure?', 'archive.php?action=delete&table=expenditures&id=<?php echo $row['id']; ?>')" href="javascript:void(0)">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Archived Events -->
    <?php if (count($events) > 0): ?>
        <div class="card overflow-hidden mb-6">
            <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
                <p class="font-bold text-sm text-stone-900">Archived Events</p>
                <span class="text-xs text-stone-400"><?php echo count($events); ?> record(s)</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="table-head">
                            <th class="text-left table-cell">Event Name</th>
                            <th class="text-left table-cell">Date</th>
                            <th class="text-right table-cell">Amount</th>
                            <th class="text-left table-cell">Archived</th>
                            <th class="text-right table-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $event): ?>
                            <tr>
                                <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($event['event_name']); ?></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($event['event_date']); ?></td>
                                <td class="table-cell text-right font-bold"><?php echo peso($event['fee_amount']); ?></td>
                                <td class="table-cell text-xs text-stone-400"><?php echo clean($event['archived_at']); ?></td>
                                <td class="table-cell text-right whitespace-nowrap space-x-2">
                                    <a class="btn-light py-2" href="archive.php?action=restore&table=events&id=<?php echo $event['id']; ?>">Restore</a>
                                    <a class="btn-danger" onclick="openDeleteModal('Permanently delete this event?', 'archive.php?action=delete&table=events&id=<?php echo $event['id']; ?>')" href="javascript:void(0)">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

<?php endif; ?>

<?php include '../include/footer.php'; ?>