<?php
if (!isset($edit_row)) {
    $edit_row = [];
}
if (!isset($events_array)) {
    require_once '../include/db.php';
    require_once '../include/functions.php';
    
    $events_result = $conn->query("SELECT * FROM events WHERE is_archived = 0 ORDER BY event_name ASC");
    $events_array = [];
    if ($events_result) {
        while ($event = $events_result->fetch_assoc()) {
            $events_array[] = $event;
        }
    }
}

$is_edit = !empty($edit_row);
$record_id = $is_edit ? $edit_row['id'] : '';
$student_name = $is_edit ? $edit_row['student_name'] : '';
$student_id_no = $is_edit ? $edit_row['student_id_no'] : '';
$year_section = $is_edit ? $edit_row['year_section'] : '';
$event_id_value = $is_edit ? $edit_row['event_id'] : '';
$custom_fee_name = $is_edit ? $edit_row['custom_fee_name'] : '';
$amount_due = $is_edit ? $edit_row['amount_due'] : '';
$amount_paid = $is_edit ? $edit_row['amount_paid'] : '0';
$payment_date = $is_edit ? $edit_row['payment_date'] : date('Y-m-d');
$notes = $is_edit ? $edit_row['notes'] : '';
?>
<form method="POST" action="students.php" class="px-6 py-5 space-y-4">
    <input type="hidden" name="save_student" value="1">
    <input type="hidden" name="record_id" value="<?php echo clean($record_id); ?>">

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Full Name *</span>
            <input class="input mt-1" type="text" name="student_name" value="<?php echo clean($student_name); ?>" required>
        </label>
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Student ID *</span>
            <input class="input mt-1" type="text" name="student_id_no" value="<?php echo clean($student_id_no); ?>" required>
        </label>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Year & Section</span>
            <input class="input mt-1" type="text" name="year_section" value="<?php echo clean($year_section); ?>" placeholder="Example: BSIT 2-A">
        </label>
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Event / Fee</span>
            <select class="input mt-1" name="event_id" onchange="fillAmount(this)">
                <option value="">Custom / Other Fee</option>
                <?php foreach ($events_array as $event): ?>
                    <option value="<?php echo $event['id']; ?>" data-amount="<?php echo clean($event['fee_amount']); ?>" <?php echo $event_id_value == $event['id'] ? 'selected' : ''; ?>>
                        <?php echo clean($event['event_name']); ?> - <?php echo peso($event['fee_amount']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <label>
        <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Custom Fee Name</span>
        <input class="input mt-1" type="text" name="custom_fee_name" value="<?php echo clean($custom_fee_name); ?>" placeholder="Use this only if no event was selected">
    </label>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Amount Due *</span>
            <input class="input mt-1" type="number" min="0" step="0.01" name="amount_due" value="<?php echo clean($amount_due); ?>" required>
        </label>
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Amount Paid</span>
            <input class="input mt-1" type="number" min="0" step="0.01" name="amount_paid" value="<?php echo clean($amount_paid); ?>">
        </label>
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Date Paid</span>
            <input class="input mt-1" type="date" name="payment_date" value="<?php echo clean($payment_date); ?>">
        </label>
    </div>

    <label>
        <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Payment Notes</span>
        <textarea class="input mt-1" name="notes" rows="3" placeholder="Example: partial payment, GCash reference, cash, etc."><?php echo clean($notes); ?></textarea>
    </label>

    <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="this.closest('.modal-overlay').classList.remove('open')" class="btn-light">Cancel</button>
        <button type="submit" class="btn-primary">Save Record</button>
    </div>
</form>
