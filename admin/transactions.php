<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Transactions';
$page_subtitle = 'View student payments and manual department transactions';
$current_page = 'transactions';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_transaction'])) {
    $description = trim($_POST['description']);
    $transaction_type = $_POST['transaction_type'];
    $category = trim($_POST['category']);
    $amount = (float)$_POST['amount'];
    $transaction_date = $_POST['transaction_date'];
    $notes = trim($_POST['notes']);

    if ($description != '' && $amount > 0) {
        $stmt = $conn->prepare("INSERT INTO transactions (description, transaction_type, category, amount, transaction_date, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssdss', $description, $transaction_type, $category, $amount, $transaction_date, $notes);
        $stmt->execute();
    }

    header('Location: transactions.php?success=added');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("UPDATE transactions SET is_archived = 1, archived_at = NOW() WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: transactions.php?success=archived');
    exit;
}

$q = strtolower(trim($_GET['q'] ?? ''));
$type_filter = $_GET['type'] ?? 'all';
$event_filter = $_GET['event'] ?? 'all';

$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') $success_message = 'Transaction added successfully.';
    if ($_GET['success'] === 'archived') $success_message = 'Transaction archived successfully.';
}

$records = [];

$student_result = $conn->query("SELECT sf.id AS payment_id, sf.student_name, sf.amount_paid, sf.payment_date, sf.notes, sf.custom_fee_name, e.event_name
    FROM student_fees sf
    LEFT JOIN events e ON sf.event_id = e.id
    WHERE sf.is_archived = 0 AND sf.amount_paid > 0");
if ($student_result) {
    while ($row = $student_result->fetch_assoc()) {
        $fee_name = get_fee_name($row);
        $records[] = [
            'id' => $row['payment_id'],
            'source' => 'student',
            'description' => 'Student payment',
            'student' => $row['student_name'],
            'category' => $fee_name,
            'type' => 'income',
            'amount' => $row['amount_paid'],
            'date' => $row['payment_date'],
            'notes' => $row['notes']
        ];
    }
}

$manual_result = $conn->query("SELECT * FROM transactions WHERE is_archived = 0");
if ($manual_result) {
    while ($row = $manual_result->fetch_assoc()) {
        $records[] = [
            'id' => $row['id'],
            'source' => 'manual',
            'description' => $row['description'],
            'student' => '—',
            'category' => $row['category'],
            'type' => $row['transaction_type'],
            'amount' => $row['amount'],
            'date' => $row['transaction_date'],
            'notes' => $row['notes']
        ];
    }
}

usort($records, function ($a, $b) {
    return strcmp($b['date'], $a['date']);
});

$all_events = [];
foreach ($records as $record) {
    if (!in_array($record['category'], $all_events)) $all_events[] = $record['category'];
}
sort($all_events);

$filtered_records = [];
foreach ($records as $record) {
    $matches_search = $q == '' || strpos(strtolower($record['description'] . ' ' . $record['student'] . ' ' . $record['category'] . ' ' . $record['notes']), $q) !== false;
    $matches_type = $type_filter == 'all' || $record['type'] == $type_filter;
    $matches_event = $event_filter == 'all' || $record['category'] == $event_filter;

    if ($matches_search && $matches_type && $matches_event) {
        $filtered_records[] = $record;
    }
}

$filtered_total = 0;
foreach ($filtered_records as $record) {
    $filtered_total += ($record['type'] == 'income') ? $record['amount'] : -$record['amount'];
}

include '../include/header.php';
?>

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Department Ledger</p>
        <h2 class="font-display text-3xl text-stone-900">Transactions</h2>
        <p class="text-sm text-stone-500 mt-1">Student payments are shown automatically. Add manual income or expense records here.</p>
    </div>
    <button onclick="openModal('transactionModal')" class="btn-primary">+ Add Transaction</button>
</div>

<?php if ($success_message): ?>
    <div class="mb-6 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold border border-green-200"><?php echo $success_message; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="card p-5">
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Filtered Total</p>
        <p class="text-2xl font-extrabold text-stone-900 mt-2"><?php echo peso($filtered_total); ?></p>
    </div>
    <div class="card p-5">
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Visible Records</p>
        <p class="text-2xl font-extrabold text-stone-900 mt-2"><?php echo count($filtered_records); ?></p>
    </div>
    <div class="card p-5">
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Events / Categories</p>
        <p class="text-2xl font-extrabold text-stone-900 mt-2"><?php echo count($all_events); ?></p>
    </div>
</div>

<form method="GET" class="card p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">
    <input class="input" type="text" name="q" value="<?php echo clean($_GET['q'] ?? ''); ?>" placeholder="Search transaction...">
    <select class="input" name="type">
        <option value="all">All Types</option>
        <option value="income" <?php echo $type_filter == 'income' ? 'selected' : ''; ?>>Income</option>
        <option value="expense" <?php echo $type_filter == 'expense' ? 'selected' : ''; ?>>Expense</option>
    </select>
    <select class="input" name="event">
        <option value="all">All Events / Categories</option>
        <?php foreach ($all_events as $event): ?>
            <option value="<?php echo clean($event); ?>" <?php echo $event_filter == $event ? 'selected' : ''; ?>><?php echo clean($event); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn-light" type="submit">Apply Filter</button>
</form>

<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">All Transactions</p>
        <span class="text-xs text-stone-400"><?php echo count($filtered_records); ?> record(s)</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Description</th>
                    <th class="text-left table-cell">Student</th>
                    <th class="text-left table-cell">Event / Category</th>
                    <th class="text-left table-cell">Type</th>
                    <th class="text-right table-cell">Amount</th>
                    <th class="text-left table-cell">Date</th>
                    <th class="text-left table-cell">Notes</th>
                    <th class="text-right table-cell">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($filtered_records) == 0): ?>
                    <tr><td colspan="8" class="text-center py-12 text-stone-400 text-sm">No transactions found.</td></tr>
                <?php else: ?>
                    <?php foreach ($filtered_records as $record): ?>
                        <tr>
                            <td class="table-cell">
                                <p class="text-sm font-bold text-stone-900"><?php echo clean($record['description']); ?></p>
                                <p class="text-[11px] text-stone-400"><?php echo $record['source'] == 'student' ? 'Auto from student fee record' : 'Manual transaction'; ?></p>
                            </td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($record['student']); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($record['category']); ?></td>
                            <td class="table-cell"><?php echo type_badge($record['type']); ?></td>
                            <td class="table-cell text-right font-extrabold <?php echo $record['type'] == 'income' ? 'text-green-700' : 'text-red-600'; ?>">
                                <?php echo $record['type'] == 'income' ? '+' : '-'; ?><?php echo peso($record['amount']); ?>
                            </td>
                            <td class="table-cell text-xs text-stone-400"><?php echo clean($record['date']); ?></td>
                            <td class="table-cell text-xs text-stone-400"><?php echo clean($record['notes']); ?></td>
                            <td class="table-cell text-right whitespace-nowrap">
                                <?php if ($record['source'] == 'student'): ?>
                                    <a class="btn-light py-2" href="receipt.php?id=<?php echo $record['id']; ?>" target="_blank">Receipt</a>
                                    <a class="btn-light py-2" href="receipt.php?id=<?php echo $record['id']; ?>&print=1" target="_blank">Print Receipt</a>
                                <?php else: ?>
                                    <a class="btn-danger" onclick="openDeleteModal('Archive this manual transaction?', 'transactions.php?delete=<?php echo $record['id']; ?>')" href="javascript:void(0)">Archive</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="transactionModal" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="modal-box bg-white rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-stone-100 flex justify-between items-center">
            <div>
                <h3 class="font-display text-xl text-stone-900">Add Manual Transaction</h3>
                <p class="text-xs text-stone-400 mt-1">Use this for extra income, adjustments, or non-expenditure expense records.</p>
            </div>
            <button onclick="closeModal('transactionModal')" class="btn-light py-2" type="button">Close</button>
        </div>

        <form method="POST" class="px-6 py-5 space-y-4">
            <input type="hidden" name="save_transaction" value="1">
            <label>
                <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Description *</span>
                <input class="input mt-1" type="text" name="description" placeholder="Example: Sponsorship income" required>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Type *</span>
                    <select class="input mt-1" name="transaction_type">
                        <option value="income">Income</option>
                        <option value="expense">Expense</option>
                    </select>
                </label>
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Category</span>
                    <input class="input mt-1" type="text" name="category" placeholder="General" value="General">
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Amount *</span>
                    <input class="input mt-1" type="number" min="0" step="0.01" name="amount" required>
                </label>
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Date</span>
                    <input class="input mt-1" type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>">
                </label>
            </div>
            <label>
                <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Notes</span>
                <textarea class="input mt-1" name="notes" rows="3"></textarea>
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('transactionModal')" class="btn-light">Cancel</button>
                <button type="submit" class="btn-primary">Save Transaction</button>
            </div>
        </form>
    </div>
</div>

<?php include '../include/footer.php'; ?>
