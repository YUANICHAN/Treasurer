<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Expenditures';
$page_subtitle = 'Track department spending records';
$current_page = 'expenditures';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_expenditure'])) {
    $item_description = trim($_POST['item_description']);
    $category = $_POST['category'];
    $requested_by = trim($_POST['requested_by']);
    $amount = (float)$_POST['amount'];
    $expense_date = $_POST['expense_date'];
    $receipt_no = trim($_POST['receipt_no']);

    if ($item_description != '' && $amount > 0) {
        $stmt = $conn->prepare("INSERT INTO expenditures (item_description, category, requested_by, amount, expense_date, receipt_no) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssdss', $item_description, $category, $requested_by, $amount, $expense_date, $receipt_no);
        $stmt->execute();
    }

    header('Location: expenditures.php?success=added');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("UPDATE expenditures SET is_archived = 1, archived_at = NOW() WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: expenditures.php?success=archived');
    exit;
}

$q = strtolower(trim($_GET['q'] ?? ''));
$category_filter = $_GET['category'] ?? 'all';

$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') $success_message = 'Expenditure record added successfully.';
    if ($_GET['success'] === 'archived') $success_message = 'Expenditure record archived successfully.';
}

$result = $conn->query("SELECT * FROM expenditures WHERE is_archived = 0 ORDER BY expense_date DESC, id DESC");
$records = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $matches_search = $q == '' || strpos(strtolower($row['item_description'] . ' ' . $row['requested_by'] . ' ' . $row['receipt_no']), $q) !== false;
        $matches_category = $category_filter == 'all' || $row['category'] == $category_filter;
        if ($matches_search && $matches_category) $records[] = $row;
    }
}

$categories = ['supplies', 'events', 'utilities', 'food', 'transport', 'other'];
$category_totals = [];
foreach ($categories as $category) {
    $safe_category = $conn->real_escape_string($category);
    $category_totals[$category] = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM expenditures WHERE category='$safe_category'");
}

include '../include/header.php';
?>

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Department Spending</p>
        <h2 class="font-display text-3xl text-stone-900">Expenditures</h2>
        <p class="text-sm text-stone-500 mt-1">Monitor supplies, event costs, reimbursements, food, transportation, and other expenses.</p>
    </div>
    <button onclick="openModal('expenditureModal')" class="btn-primary">+ Add Expenditure</button>
</div>

<?php if ($success_message): ?>
    <div class="mb-6 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold border border-green-200"><?php echo $success_message; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4 mb-6">
    <?php $has_total = false; ?>
    <?php foreach ($category_totals as $category => $total): ?>
        <?php if ($total > 0): $has_total = true; ?>
            <div class="card p-4">
                <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400 mb-1"><?php echo category_name($category); ?></p>
                <p class="text-xl font-extrabold text-stone-900"><?php echo peso($total); ?></p>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$has_total): ?>
        <div class="card p-5 text-stone-400 text-sm xl:col-span-3">No expenditure category totals yet.</div>
    <?php endif; ?>
</div>

<form method="GET" class="card p-4 mb-6 grid grid-cols-1 md:grid-cols-3 gap-3">
    <input class="input" type="text" name="q" value="<?php echo clean($_GET['q'] ?? ''); ?>" placeholder="Search expenditure...">
    <select class="input" name="category">
        <option value="all">All Categories</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?php echo $category; ?>" <?php echo $category_filter == $category ? 'selected' : ''; ?>><?php echo category_name($category); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn-light" type="submit">Apply Filter</button>
</form>

<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">Expenditure Records</p>
        <span class="text-xs text-stone-400"><?php echo count($records); ?> record(s)</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Item / Description</th>
                    <th class="text-left table-cell">Category</th>
                    <th class="text-left table-cell">Requested By</th>
                    <th class="text-right table-cell">Amount</th>
                    <th class="text-left table-cell">Date</th>
                    <th class="text-left table-cell">Receipt #</th>
                    <th class="text-right table-cell">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($records) == 0): ?>
                    <tr><td colspan="7" class="text-center py-12 text-stone-400 text-sm">No expenditures found.</td></tr>
                <?php else: ?>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['item_description']); ?></td>
                            <td class="table-cell text-xs"><span class="badge" style="background:#f5f5f4;color:#57534e;"><?php echo category_name($row['category']); ?></span></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($row['requested_by']); ?></td>
                            <td class="table-cell text-right text-sm font-extrabold text-red-600">-<?php echo peso($row['amount']); ?></td>
                            <td class="table-cell text-xs text-stone-400"><?php echo clean($row['expense_date']); ?></td>
                            <td class="table-cell text-xs text-stone-400 font-mono"><?php echo clean($row['receipt_no']); ?></td>
                            <td class="table-cell text-right"><a class="btn-danger" onclick="openDeleteModal('Archive this expenditure?', 'expenditures.php?delete=<?php echo $row['id']; ?>')" href="javascript:void(0)">Archive</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="expenditureModal" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="modal-box bg-white rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-stone-100 flex justify-between items-center">
            <div>
                <h3 class="font-display text-xl text-stone-900">Add Expenditure</h3>
                <p class="text-xs text-stone-400 mt-1">Record department spending from available funds.</p>
            </div>
            <button onclick="closeModal('expenditureModal')" class="btn-light py-2" type="button">Close</button>
        </div>

        <form method="POST" class="px-6 py-5 space-y-4">
            <input type="hidden" name="save_expenditure" value="1">
            <label>
                <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Item / Description *</span>
                <input class="input mt-1" type="text" name="item_description" placeholder="Example: Printing of event tarpaulin" required>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Category *</span>
                    <select class="input mt-1" name="category">
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category; ?>"><?php echo category_name($category); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Amount *</span>
                    <input class="input mt-1" type="number" min="0" step="0.01" name="amount" required>
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Requested By</span>
                    <input class="input mt-1" type="text" name="requested_by" placeholder="Example: Event Committee">
                </label>
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Date</span>
                    <input class="input mt-1" type="date" name="expense_date" value="<?php echo date('Y-m-d'); ?>">
                </label>
            </div>
            <label>
                <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Receipt / OR #</span>
                <input class="input mt-1" type="text" name="receipt_no" placeholder="Example: OR-2024-001">
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('expenditureModal')" class="btn-light">Cancel</button>
                <button type="submit" class="btn-primary">Save Expenditure</button>
            </div>
        </form>
    </div>
</div>

<?php include '../include/footer.php'; ?>
