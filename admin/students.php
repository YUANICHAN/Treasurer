<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Students';
$page_subtitle = 'Add and manage student profiles';
$current_page = 'students';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_student'])) {
    $record_id = !empty($_POST['record_id']) ? (int)$_POST['record_id'] : 0;
    $student_name = trim($_POST['student_name']);
    $student_id_no = trim($_POST['student_id_no']);
    $year_section = trim($_POST['year_section']);

    if ($student_name != '' && $student_id_no != '') {
        if ($record_id > 0) {
            $stmt = $conn->prepare("UPDATE students SET student_name=?, student_id_no=?, year_section=? WHERE id=?");
            $stmt->bind_param('sssi', $student_name, $student_id_no, $year_section, $record_id);
            $stmt->execute();

            $stmt = $conn->prepare("UPDATE student_fees SET student_name=?, student_id_no=?, year_section=? WHERE student_id=?");
            $stmt->bind_param('sssi', $student_name, $student_id_no, $year_section, $record_id);
            $stmt->execute();
        } else {
            $stmt = $conn->prepare("INSERT INTO students (student_name, student_id_no, year_section) VALUES (?, ?, ?)");
            $stmt->bind_param('sss', $student_name, $student_id_no, $year_section);
            $stmt->execute();
        }
    }

    header('Location: students.php?success=saved');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $conn->prepare("UPDATE students SET is_archived = 1, archived_at = NOW() WHERE id=?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    header('Location: students.php?success=archived');
    exit;
}

$q = strtolower(trim($_GET['q'] ?? ''));

$success_message = '';
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'saved') $success_message = 'Student saved successfully.';
    if ($_GET['success'] === 'archived') $success_message = 'Student archived successfully.';
}

$result = $conn->query("SELECT * FROM students WHERE is_archived = 0 ORDER BY student_name ASC");
$students = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $matches_search = $q == '' || strpos(strtolower($row['student_name'] . ' ' . $row['student_id_no'] . ' ' . $row['year_section']), $q) !== false;
        if ($matches_search) {
            $row['paid_count'] = 0;
            $row['partial_count'] = 0;
            $row['unpaid_count'] = 0;
            $students[$row['id']] = $row;
        }
    }
}

foreach (get_student_fee_rows($conn) as $fee_row) {
    $student_id = (int)$fee_row['student_id'];
    if (!isset($students[$student_id])) continue;
    if ($fee_row['status'] == 'paid') $students[$student_id]['paid_count']++;
    if ($fee_row['status'] == 'partial') $students[$student_id]['partial_count']++;
    if ($fee_row['status'] == 'unpaid') $students[$student_id]['unpaid_count']++;
}

include '../include/header.php';
?>

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Student Directory</p>
        <h2 class="font-display text-3xl text-stone-900">Students</h2>
        <p class="text-sm text-stone-500 mt-1">Add students here. Their unpaid event fees will appear automatically on the Fees page.</p>
    </div>

    <button onclick="openModal('studentModal')" class="btn-primary">+ Add Student</button>
</div>

<?php if ($success_message): ?>
    <div class="mb-6 rounded-xl bg-green-50 text-green-700 px-4 py-3 text-sm font-bold border border-green-200"><?php echo $success_message; ?></div>
<?php endif; ?>

<form method="GET" class="card p-4 mb-6 grid grid-cols-1 md:grid-cols-4 gap-3">
    <input class="input md:col-span-3" type="text" name="q" value="<?php echo clean($_GET['q'] ?? ''); ?>" placeholder="Search student, ID, section...">
    <button class="btn-light" type="submit">Search</button>
</form>

<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">Student List</p>
        <span class="text-xs text-stone-400"><?php echo count($students); ?> student(s)</span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Student</th>
                    <th class="text-left table-cell">ID No.</th>
                    <th class="text-left table-cell">Year & Section</th>
                    <th class="text-left table-cell">Fee Status</th>
                    <th class="text-left table-cell">Created</th>
                    <th class="text-right table-cell">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($students) == 0): ?>
                    <tr><td colspan="6" class="text-center py-12 text-stone-400 text-sm">No students found.</td></tr>
                <?php else: ?>
                    <?php foreach ($students as $row): ?>
                        <tr>
                            <td class="table-cell">
                                <p class="text-sm font-bold text-stone-900"><?php echo clean($row['student_name']); ?></p>
                            </td>
                            <td class="table-cell text-xs text-stone-500 font-mono"><?php echo clean($row['student_id_no']); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($row['year_section']); ?></td>
                            <td class="table-cell text-xs text-stone-500">
                                <span class="badge badge-green"><?php echo $row['paid_count']; ?> Paid</span>
                                <span class="badge badge-yellow"><?php echo $row['partial_count']; ?> Partial</span>
                                <span class="badge badge-red"><?php echo $row['unpaid_count']; ?> Unpaid</span>
                            </td>
                            <td class="table-cell text-xs text-stone-400"><?php echo clean(date('M d, Y', strtotime($row['created_at']))); ?></td>
                            <td class="table-cell text-right whitespace-nowrap">
                                <button type="button" class="btn-light py-2" onclick="openModal('editStudent<?php echo $row['id']; ?>')">Edit</button>
                                <a class="btn-danger" onclick="openDeleteModal('Archive this student?', 'students.php?delete=<?php echo $row['id']; ?>')" href="javascript:void(0)">Archive</a>
                            </td>
                        </tr>

                        <div id="editStudent<?php echo $row['id']; ?>" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 items-center justify-center p-4">
                            <div class="modal-box bg-white rounded-3xl w-full max-w-xl shadow-2xl overflow-hidden">
                                <div class="px-6 py-5 border-b border-stone-100 flex justify-between items-center">
                                    <div>
                                        <h3 class="font-display text-xl text-stone-900">Edit Student</h3>
                                        <p class="text-xs text-stone-400 mt-1">Update the student's profile details.</p>
                                    </div>
                                    <button onclick="closeModal('editStudent<?php echo $row['id']; ?>')" class="btn-light py-2" type="button">Close</button>
                                </div>
                                <?php $edit_row = $row; include 'student_entry_form.php'; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="studentModal" class="modal-overlay fixed inset-0 bg-black/40 backdrop-blur-sm z-50 items-center justify-center p-4">
    <div class="modal-box bg-white rounded-3xl w-full max-w-xl shadow-2xl overflow-hidden">
        <div class="px-6 py-5 border-b border-stone-100 flex justify-between items-center">
            <div>
                <h3 class="font-display text-xl text-stone-900">Add Student</h3>
                <p class="text-xs text-stone-400 mt-1">Create a student profile. Fees will be generated automatically from events.</p>
            </div>
            <button onclick="closeModal('studentModal')" class="btn-light py-2" type="button">Close</button>
        </div>
        <?php $edit_row = null; include 'student_entry_form.php'; ?>
    </div>
</div>

<?php include '../include/footer.php'; ?>
