<?php
if (!isset($edit_row)) {
    $edit_row = [];
}

$is_edit = !empty($edit_row);
$record_id = $is_edit ? $edit_row['id'] : '';
$student_name = $is_edit ? $edit_row['student_name'] : '';
$student_id_no = $is_edit ? $edit_row['student_id_no'] : '';
$year_section = $is_edit ? $edit_row['year_section'] : '';
?>
<form method="POST" action="students.php" class="px-6 py-5 space-y-4">
    <input type="hidden" name="save_student" value="1">
    <input type="hidden" name="record_id" value="<?php echo clean($record_id); ?>">

    <label>
        <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Full Name *</span>
        <input class="input mt-1" type="text" name="student_name" value="<?php echo clean($student_name); ?>" required>
    </label>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Student ID *</span>
            <input class="input mt-1" type="text" name="student_id_no" value="<?php echo clean($student_id_no); ?>" required>
        </label>
        <label>
            <span class="text-[10px] font-bold tracking-widest uppercase text-stone-400">Year & Section</span>
            <input class="input mt-1" type="text" name="year_section" value="<?php echo clean($year_section); ?>" placeholder="Example: BSIT 2-A">
        </label>
    </div>

    <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="this.closest('.modal-overlay').classList.remove('open')" class="btn-light">Cancel</button>
        <button type="submit" class="btn-primary">Save Student</button>
    </div>
</form>
