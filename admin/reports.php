<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Reports';
$page_subtitle = 'Financial summaries and printable records';
$current_page = 'reports';

$settings = get_settings($conn);
$stats = get_stats($conn);

$paid = 0;
$partial = 0;
$unpaid = 0;
$student_rows = get_student_fee_rows($conn);
foreach ($student_rows as $row) {
    if ($row['status'] == 'paid') $paid++;
    if ($row['status'] == 'partial') $partial++;
    if ($row['status'] == 'unpaid') $unpaid++;
}

$categories = ['supplies', 'events', 'utilities', 'food', 'transport', 'other'];
$category_totals = [];
foreach ($categories as $category) {
    $safe = $conn->real_escape_string($category);
    $category_totals[$category] = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM expenditures WHERE is_archived = 0 AND category='$safe'");
}
$total_expenditures_only = array_sum($category_totals);

include '../include/header.php';
?>

<div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 mb-6 no-print">
    <div>
        <p class="text-[10px] font-bold tracking-[0.22em] uppercase text-maroon-700 mb-1">Printable Summary</p>
        <h2 class="font-display text-3xl text-stone-900">Reports</h2>
        <p class="text-sm text-stone-500 mt-1">Use the print button to create a hard copy or save as PDF from your browser.</p>
    </div>
    <button onclick="printPage()" class="btn-primary">Print Report</button>
</div>

<section class="print-area">
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
        <div class="bg-maroon-950 text-white rounded-2xl p-6 shadow-soft">
            <p class="text-white/50 text-xs font-bold tracking-widest uppercase mb-4">Financial Summary</p>
            <div class="space-y-3">
                <div class="flex justify-between items-center border-b border-white/10 pb-3">
                    <span class="text-white/70 text-sm">Total Fees Collected</span>
                    <span class="font-bold text-sm"><?php echo peso($stats['collected']); ?></span>
                </div>
                <div class="flex justify-between items-center border-b border-white/10 pb-3">
                    <span class="text-white/70 text-sm">Total Pending Fees</span>
                    <span class="font-bold text-sm text-amber-300"><?php echo peso($stats['pending']); ?></span>
                </div>
                <div class="flex justify-between items-center border-b border-white/10 pb-3">
                    <span class="text-white/70 text-sm">Total Expenses</span>
                    <span class="font-bold text-sm text-red-300"><?php echo peso($stats['expenses']); ?></span>
                </div>
                <div class="flex justify-between items-center pt-1">
                    <span class="text-white font-bold text-sm">Net Balance</span>
                    <span class="font-extrabold text-lg"><?php echo peso($stats['balance']); ?></span>
                </div>
            </div>
        </div>

        <div class="card p-5">
            <p class="font-bold text-sm text-stone-900 mb-4">Expenses by Category</p>
            <div class="space-y-3">
                <?php $has_expense = false; ?>
                <?php foreach ($category_totals as $category => $amount): ?>
                    <?php if ($amount > 0): $has_expense = true; $percent = $total_expenditures_only > 0 ? round(($amount / $total_expenditures_only) * 100) : 0; ?>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-stone-600 font-bold"><?php echo category_name($category); ?></span>
                                <span class="text-stone-500"><?php echo peso($amount); ?></span>
                            </div>
                            <div class="h-2 bg-stone-100 rounded-full overflow-hidden">
                                <div class="h-full bg-maroon-800 rounded-full" style="width: <?php echo $percent; ?>%"></div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!$has_expense): ?>
                    <p class="text-stone-400 text-sm text-center py-6">No expenditure data yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden mb-5">
        <div class="px-5 py-4 border-b border-stone-100">
            <p class="font-bold text-sm text-stone-900">Student Fee Breakdown</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-stone-100">
            <div class="p-5 text-center">
                <p class="text-2xl font-extrabold text-green-600"><?php echo $paid; ?></p>
                <p class="text-xs text-stone-400 mt-1">Fully Paid</p>
            </div>
            <div class="p-5 text-center">
                <p class="text-2xl font-extrabold text-amber-600"><?php echo $partial; ?></p>
                <p class="text-xs text-stone-400 mt-1">Partial</p>
            </div>
            <div class="p-5 text-center">
                <p class="text-2xl font-extrabold text-red-600"><?php echo $unpaid; ?></p>
                <p class="text-xs text-stone-400 mt-1">Unpaid</p>
            </div>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex justify-between">
            <div>
                <p class="font-bold text-sm text-stone-900">Student Records Report</p>
                <p class="text-xs text-stone-400 mt-1"><?php echo clean($settings['school_name']); ?> • <?php echo clean($settings['department_name']); ?> • S.Y. <?php echo clean($settings['school_year']); ?></p>
            </div>
            <p class="text-xs text-stone-400">Printed: <?php echo date('M d, Y'); ?></p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="table-head">
                        <th class="text-left table-cell">Student</th>
                        <th class="text-left table-cell">Event / Fee</th>
                        <th class="text-right table-cell">Due</th>
                        <th class="text-right table-cell">Paid</th>
                        <th class="text-right table-cell">Balance</th>
                        <th class="text-left table-cell">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($student_rows) == 0): ?>
                        <tr><td colspan="6" class="text-center py-12 text-stone-400 text-sm">No student records yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($student_rows as $row): ?>
                            <tr>
                                <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($row['student_name']); ?></td>
                                <td class="table-cell text-xs text-stone-500"><?php echo clean($row['fee_name']); ?></td>
                                <td class="table-cell text-right text-sm"><?php echo peso($row['amount_due']); ?></td>
                                <td class="table-cell text-right text-sm"><?php echo peso($row['amount_paid']); ?></td>
                                <td class="table-cell text-right text-sm font-bold"><?php echo peso(max(0, $row['amount_due'] - $row['amount_paid'])); ?></td>
                                <td class="table-cell"><?php echo status_badge($row['status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php include '../include/footer.php'; ?>
