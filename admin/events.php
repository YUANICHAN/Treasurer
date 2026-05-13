<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Events';
$page_subtitle = 'Manage event fees and monitor unpaid students';
$current_page = 'events';

$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'added') $success_message = 'Event added successfully.';
    if ($_GET['success'] === 'activated') $success_message = 'Event activated successfully.';
    if ($_GET['success'] === 'archived') $success_message = 'Event archived successfully.';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_event'])) {
    $event_name = trim($_POST['event_name']);
    $event_date = $_POST['event_date'];
    $fee_amount = (float)$_POST['fee_amount'];
    $description = trim($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($event_name != '') {
        if ($is_active == 1) {
            $conn->query("UPDATE events SET is_active = 0");
        }

        $stmt = $conn->prepare("INSERT INTO events (event_name, event_date, fee_amount, description, is_active) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            die('Failed to save event: ' . $conn->error);
        }
        $stmt->bind_param('ssdsi', $event_name, $event_date, $fee_amount, $description, $is_active);
        $stmt->execute();
    }

    header('Location: events.php?success=added');
    exit;
}

if (isset($_GET['active'])) {
    $id = (int)$_GET['active'];
    $conn->query("UPDATE events SET is_active = 0");
    $stmt = $conn->prepare("UPDATE events SET is_active = 1 WHERE id=?");
    if (!$stmt) {
        die('Failed to activate event: ' . $conn->error);
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: events.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Keep the old event name in existing student fee rows before archiving the event.
    $event_stmt = $conn->prepare("SELECT event_name FROM events WHERE id=?");
    if (!$event_stmt) {
        die('Failed to load event: ' . $conn->error);
    }
    $event_stmt->bind_param('i', $id);
    $event_stmt->execute();
    $event_result = $event_stmt->get_result();
    $event_row = $event_result ? $event_result->fetch_assoc() : null;

    if ($event_row) {
        $old_event_name = $event_row['event_name'];
        $update_stmt = $conn->prepare("UPDATE student_fees SET custom_fee_name=? WHERE event_id=? AND (custom_fee_name IS NULL OR custom_fee_name='')");
        if (!$update_stmt) {
            die('Failed to update linked student fees: ' . $conn->error);
        }
        $update_stmt->bind_param('si', $old_event_name, $id);
        $update_stmt->execute();
    }

    $stmt = $conn->prepare("UPDATE events SET is_archived = 1, archived_at = NOW() WHERE id=?");
    if (!$stmt) {
        die('Failed to archive event: ' . $conn->error);
    }
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: events.php?success=archived');
    exit;
}

$events_result = $conn->query("SELECT * FROM events WHERE is_archived = 0 ORDER BY is_active DESC, event_date DESC, event_name ASC");
$events = [];
if ($events_result) {
    while ($row = $events_result->fetch_assoc()) {
        $events[] = $row;
    }
}

$active_event = null;
foreach ($events as $event) {
    if ($event['is_active'] == 1) {
        $active_event = $event;
        break;
    }
}

$unpaid_records = [];
if ($active_event) {
    foreach (get_student_fee_rows($conn) as $row) {
        if ((int)$row['event_id'] === (int)$active_event['id'] && (float)$row['amount_paid'] < (float)$row['amount_due']) {
            $unpaid_records[] = $row;
        }
    }
}

include '../include/header.php';
?>

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Event Management</p>
        <h2 class="font-display text-3xl text-stone-900">Events</h2>
        <p class="text-sm text-stone-500 mt-1">Create event fees, select an active event, and view unpaid students for that event.</p>
    </div>
    <button onclick="openModal('eventModal')" class="btn-primary">+ Add Event</button>
</div>

<?php if ($success_message): ?>
    <div class="mb-6 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold border border-green-200"><?php echo $success_message; ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
    <div class="lg:col-span-2 bg-gradient-to-br from-maroon-50 to-maroon-100 rounded-2xl border border-maroon-200 p-6 shadow-card">
        <p class="text-[10px] font-bold tracking-widest uppercase text-maroon-700 mb-2">Active Event</p>
        <?php if ($active_event): ?>
            <h3 class="font-display text-2xl text-maroon-900 mb-4"><?php echo clean($active_event['event_name']); ?></h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div class="bg-white/60 rounded-xl p-3 border border-maroon-100">
                    <p class="text-stone-500 text-xs">Date</p>
                    <p class="font-bold text-stone-900"><?php echo clean($active_event['event_date']); ?></p>
                </div>
                <div class="bg-white/60 rounded-xl p-3 border border-maroon-100">
                    <p class="text-stone-500 text-xs">Fee Amount</p>
                    <p class="font-bold text-stone-900"><?php echo peso($active_event['fee_amount']); ?></p>
                </div>
            </div>
            <?php if ($active_event['description']): ?>
                <p class="text-xs text-stone-600 bg-white/50 rounded-lg p-3 border border-maroon-100 mt-3"><?php echo clean($active_event['description']); ?></p>
            <?php endif; ?>
        <?php else: ?>
            <h3 class="font-display text-2xl text-maroon-900 mb-4">No active event</h3>
            <p class="text-stone-600 text-sm">Click Activate beside an event to make it active.</p>
        <?php endif; ?>
    </div>

    <div class="card p-6">
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400 mb-2">Unpaid Students</p>
        <p class="text-3xl font-extrabold text-red-600 mb-1"><?php echo count($unpaid_records); ?></p>
        <p class="text-xs text-stone-500">In active event</p>
        <a href="#unpaid-table" class="mt-4 w-full inline-flex justify-center px-3 py-2 bg-red-50 hover:bg-red-100 text-red-700 text-xs font-bold rounded-lg transition">View Details</a>
    </div>
</div>

<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">All Events</p>
        <span class="text-xs text-stone-400"><?php echo count($events); ?> event(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Event Name</th>
                    <th class="text-left table-cell">Date</th>
                    <th class="text-right table-cell">Amount</th>
                    <th class="text-left table-cell">Status</th>
                    <th class="text-right table-cell">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($events) == 0): ?>
                    <tr><td colspan="5" class="text-center py-12 text-stone-400 text-sm">No events yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $event): ?>
                        <tr class="<?php echo $event['is_active'] ? 'bg-maroon-50' : ''; ?>">
                            <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($event['event_name']); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($event['event_date']); ?></td>
                            <td class="table-cell text-right text-sm font-bold"><?php echo peso($event['fee_amount']); ?></td>
                            <td class="table-cell">
                                <?php if ($event['is_active']): ?>
                                    <span class="badge" style="background:#fdf2f2;color:#800000;">Active</span>
                                <?php else: ?>
                                    <span class="badge" style="background:#f5f5f4;color:#57534e;">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="table-cell text-right whitespace-nowrap">
                                <?php if (!$event['is_active']): ?>
                                    <a class="btn-light py-2" href="events.php?active=<?php echo $event['id']; ?>">Activate</a>
                                <?php endif; ?>
                                <a class="btn-danger" onclick="openDeleteModal('Archive this event? Student fee records will keep their custom fee name if needed.', 'events.php?delete=<?php echo $event['id']; ?>')" href="javascript:void(0)">Archive</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="unpaid-table" class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">Unpaid / Partial Students - Active Event</p>
        <span class="text-xs text-stone-400"><?php echo count($unpaid_records); ?> student(s)</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Student</th>
                    <th class="text-left table-cell">ID No.</th>
                    <th class="text-left table-cell">Year & Section</th>
                    <th class="text-right table-cell">Due</th>
                    <th class="text-right table-cell">Paid</th>
                    <th class="text-right table-cell">Balance</th>
                    <th class="text-left table-cell">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($unpaid_records) == 0): ?>
                    <tr><td colspan="7" class="text-center py-12 text-stone-400 text-sm">No unpaid records for the active event.</td></tr>
                <?php else: ?>
                    <?php foreach ($unpaid_records as $row): ?>
                        <?php $balance = max(0, $row['amount_due'] - $row['amount_paid']); ?>
                        <tr>
                            <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['student_name']); ?></td>
                            <td class="table-cell text-xs text-stone-500 font-mono"><?php echo clean($row['student_id_no']); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($row['year_section']); ?></td>
                            <td class="table-cell text-right text-sm font-bold"><?php echo peso($row['amount_due']); ?></td>
                            <td class="table-cell text-right text-sm font-bold text-green-700"><?php echo peso($row['amount_paid']); ?></td>
                            <td class="table-cell text-right text-sm font-bold text-red-600"><?php echo peso($balance); ?></td>
                            <td class="table-cell"><?php echo status_badge($row['status']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="eventModal" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="modal-box bg-white rounded-3xl w-full max-w-2xl shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-stone-100 flex justify-between items-center">
            <div>
                <h3 class="font-display text-xl text-stone-900">Add Event</h3>
                <p class="text-xs text-stone-400 mt-1">Create a fee/event that can be selected in student records.</p>
            </div>
            <button onclick="closeModal('eventModal')" class="btn-light py-2" type="button">Close</button>
        </div>
        <form method="POST" class="px-6 py-5 space-y-4">
            <input type="hidden" name="save_event" value="1">
            <label>
                <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Event Name *</span>
                <input class="input mt-1" type="text" name="event_name" placeholder="Example: Acquaintance Party" required>
            </label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Event Date</span>
                    <input class="input mt-1" type="date" name="event_date" value="<?php echo date('Y-m-d'); ?>">
                </label>
                <label>
                    <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Fee Amount</span>
                    <input class="input mt-1" type="number" min="0" step="0.01" name="fee_amount" value="0">
                </label>
            </div>
            <label>
                <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Description</span>
                <textarea class="input mt-1" name="description" rows="3"></textarea>
            </label>
            <label class="flex items-center gap-2 text-sm font-bold text-stone-600">
                <input type="checkbox" name="is_active" value="1"> Make this the active event
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeModal('eventModal')" class="btn-light">Cancel</button>
                <button type="submit" class="btn-primary">Save Event</button>
            </div>
        </form>
    </div>
</div>

<?php include '../include/footer.php'; ?>
