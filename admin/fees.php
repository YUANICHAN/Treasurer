<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Fees';
$page_subtitle = 'Track student payments for every event';
$current_page = 'fees';

ensure_default_fee_records($conn);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_payment'])) {
    $record_id = !empty($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
    $student_id = (int)$_POST['student_id'];
    $event_id = (int)$_POST['event_id'];
    $amount_due = (float)$_POST['amount_due'];
    $amount_paid = (float)$_POST['amount_paid'];
    $payment_date = ($amount_paid > 0 && !empty($_POST['payment_date'])) ? $_POST['payment_date'] : null;
    $notes = trim($_POST['notes'] ?? '');

    $stmt = $conn->prepare("SELECT student_name, student_id_no, year_section FROM students WHERE id = ? AND is_archived = 0");
    $stmt->bind_param('i', $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();

    $stmt = $conn->prepare("SELECT id FROM events WHERE id = ? AND is_archived = 0");
    $stmt->bind_param('i', $event_id);
    $stmt->execute();
    $event = $stmt->get_result()->fetch_assoc();

    if ($student && $event) {
        if ($record_id > 0) {
            $stmt = $conn->prepare("UPDATE student_fees
                SET student_id=?, student_name=?, student_id_no=?, year_section=?, event_id=?, custom_fee_name=NULL, amount_due=?, amount_paid=?, payment_date=?, notes=?, is_archived=0, archived_at=NULL
                WHERE id=?");
            $stmt->bind_param('isssiddssi', $student_id, $student['student_name'], $student['student_id_no'], $student['year_section'], $event_id, $amount_due, $amount_paid, $payment_date, $notes, $record_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO student_fees (student_id, student_name, student_id_no, year_section, event_id, custom_fee_name, amount_due, amount_paid, payment_date, notes)
                VALUES (?, ?, ?, ?, ?, NULL, ?, ?, ?, ?)");
            $stmt->bind_param('isssiddss', $student_id, $student['student_name'], $student['student_id_no'], $student['year_section'], $event_id, $amount_due, $amount_paid, $payment_date, $notes);
        }
        $stmt->execute();
    }

    header('Location: fees.php?success=saved');
    exit;
}

if (isset($_GET['reset'])) {
    $id = (int)$_GET['reset'];
    $stmt = $conn->prepare("UPDATE student_fees SET amount_paid = 0, payment_date = NULL, notes = '' WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: fees.php?success=reset');
    exit;
}

$events_result = $conn->query("SELECT * FROM events WHERE is_archived = 0 ORDER BY event_name ASC");
$events_array = [];
if ($events_result) {
    while ($event = $events_result->fetch_assoc()) {
        $events_array[] = $event;
    }
}

$q = strtolower(trim($_GET['q'] ?? ''));
$status_filter = $_GET['status'] ?? 'all';
$event_filter = $_GET['event'] ?? 'all';

$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'saved') $success_message = 'Payment record saved successfully.';
    if ($_GET['success'] === 'reset') $success_message = 'Payment reset to unpaid successfully.';
}

$records = [];
foreach (get_student_fee_rows($conn) as $row) {
    $matches_search = $q == '' || strpos(strtolower($row['student_name'] . ' ' . $row['student_id_no'] . ' ' . $row['year_section'] . ' ' . $row['fee_name']), $q) !== false;
    $matches_status = $status_filter == 'all' || $row['status'] == $status_filter;
    $matches_event = $event_filter == 'all' || (string)$row['event_id'] === (string)$event_filter;

    if ($matches_search && $matches_status && $matches_event) {
        $records[] = $row;
    }
}

include '../include/header.php';
?>

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Student Accounts</p>
        <h2 class="font-display text-3xl text-stone-900">Fees</h2>
        <p class="text-sm text-stone-500 mt-1">Every active student is automatically listed as unpaid for every active event until a payment is recorded.</p>
    </div>
</div>

<?php if ($success_message): ?>
    <div class="mb-6 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold border border-green-200"><?php echo $success_message; ?></div>
<?php endif; ?>

<form method="GET" class="card p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">
    <input class="input" type="text" name="q" value="<?php echo clean($_GET['q'] ?? ''); ?>" placeholder="Search student, ID, section...">
    <select class="input" name="status">
        <option value="all">All Status</option>
        <option value="paid" <?php echo $status_filter == 'paid' ? 'selected' : ''; ?>>Paid</option>
        <option value="partial" <?php echo $status_filter == 'partial' ? 'selected' : ''; ?>>Partial</option>
        <option value="unpaid" <?php echo $status_filter == 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
    </select>
    <select class="input" name="event">
        <option value="all">All Events</option>
        <?php foreach ($events_array as $event): ?>
            <option value="<?php echo $event['id']; ?>" <?php echo (string)$event_filter === (string)$event['id'] ? 'selected' : ''; ?>><?php echo clean($event['event_name']); ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn-light" type="submit">Apply Filter</button>
</form>

<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">Fee Records</p>
        <span class="text-xs text-stone-400"><?php echo count($records); ?> record(s)</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Student</th>
                    <th class="text-left table-cell">ID No.</th>
                    <th class="text-left table-cell">Year & Section</th>
                    <th class="text-left table-cell">Event</th>
                    <th class="text-right table-cell">Due</th>
                    <th class="text-right table-cell">Paid</th>
                    <th class="text-right table-cell">Balance</th>
                    <th class="text-left table-cell">Status</th>
                    <th class="text-right table-cell">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($records) == 0): ?>
                    <tr><td colspan="9" class="text-center py-12 text-stone-400 text-sm">No fee records found. Add students and events first.</td></tr>
                <?php else: ?>
                    <?php foreach ($records as $row): ?>
                        <?php $balance = max(0, $row['amount_due'] - $row['amount_paid']); ?>
                        <?php $modal_id = 'paymentModal' . $row['student_id'] . '_' . $row['event_id']; ?>
                        <tr>
                            <td class="table-cell">
                                <p class="text-sm font-bold text-stone-900"><?php echo clean($row['student_name']); ?></p>
                                <p class="text-[11px] text-stone-400"><?php echo $row['id'] ? 'Receipt SR-' . str_pad($row['id'], 5, '0', STR_PAD_LEFT) : 'No payment yet'; ?></p>
                            </td>
                            <td class="table-cell text-xs text-stone-500 font-mono"><?php echo clean($row['student_id_no']); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($row['year_section']); ?></td>
                            <td class="table-cell text-xs"><span class="badge" style="background:#fdf2f2;color:#800000;"><?php echo clean($row['fee_name']); ?></span></td>
                            <td class="table-cell text-right text-sm font-bold"><?php echo peso($row['amount_due']); ?></td>
                            <td class="table-cell text-right text-sm font-bold text-green-700"><?php echo peso($row['amount_paid']); ?></td>
                            <td class="table-cell text-right text-sm font-bold text-maroon-900"><?php echo peso($balance); ?></td>
                            <td class="table-cell"><?php echo status_badge($row['status']); ?></td>
                            <td class="table-cell text-right whitespace-nowrap space-x-1">
                                <?php if ($row['id']): ?>
                                    <a class="btn-light py-2" href="receipt.php?id=<?php echo $row['id']; ?>" target="_blank">Receipt</a>
                                    <a class="btn-light py-2" href="receipt.php?id=<?php echo $row['id']; ?>&print=1" target="_blank">Print Receipt</a>
                                <?php endif; ?>
                                <button type="button" class="btn-light py-2" onclick="openModal('<?php echo $modal_id; ?>')">Update Payment</button>
                                <?php if ($row['id'] && $row['amount_paid'] > 0): ?>
                                    <a class="btn-danger" onclick="openDeleteModal('Reset this payment to unpaid?', 'fees.php?reset=<?php echo $row['id']; ?>')" href="javascript:void(0)">Reset</a>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <div id="<?php echo $modal_id; ?>" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 items-center justify-center p-4">
                            <div class="modal-box bg-white rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden">
                                <div class="px-6 py-5 border-b border-stone-100 flex justify-between items-center">
                                    <div>
                                        <h3 class="font-display text-xl text-stone-900">Update Payment</h3>
                                        <p class="text-xs text-stone-400 mt-1"><?php echo clean($row['student_name']); ?> • <?php echo clean($row['fee_name']); ?></p>
                                    </div>
                                    <button onclick="closeModal('<?php echo $modal_id; ?>')" class="btn-light py-2" type="button">Close</button>
                                </div>

                                <form method="POST" class="px-6 py-5 space-y-4">
                                    <input type="hidden" name="save_payment" value="1">
                                    <input type="hidden" name="record_id" value="<?php echo clean($row['id']); ?>">
                                    <input type="hidden" name="student_id" value="<?php echo clean($row['student_id']); ?>">
                                    <input type="hidden" name="event_id" value="<?php echo clean($row['event_id']); ?>">

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <label>
                                            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Student</span>
                                            <input class="input mt-1" type="text" value="<?php echo clean($row['student_name']); ?>" disabled>
                                        </label>
                                        <label>
                                            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Event</span>
                                            <input class="input mt-1" type="text" value="<?php echo clean($row['fee_name']); ?>" disabled>
                                        </label>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <label>
                                            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Amount Due *</span>
                                            <input class="input mt-1" type="number" min="0" step="0.01" name="amount_due" value="<?php echo clean($row['amount_due']); ?>" required>
                                        </label>
                                        <label>
                                            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Amount Paid</span>
                                            <input class="input mt-1" type="number" min="0" step="0.01" name="amount_paid" value="<?php echo clean($row['amount_paid']); ?>">
                                        </label>
                                        <label>
                                            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Date Paid</span>
                                            <input class="input mt-1" type="date" name="payment_date" value="<?php echo clean($row['payment_date'] ?: date('Y-m-d')); ?>">
                                        </label>
                                    </div>

                                    <label>
                                        <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Payment Notes</span>
                                        <textarea class="input mt-1" name="notes" rows="3" placeholder="Example: GCash reference, cash, partial payment..."><?php echo clean($row['notes']); ?></textarea>
                                    </label>

                                    <div class="flex justify-end gap-2 pt-2">
                                        <button type="button" onclick="closeModal('<?php echo $modal_id; ?>')" class="btn-light">Cancel</button>
                                        <button type="submit" class="btn-primary">Save Payment</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../include/footer.php'; ?>
