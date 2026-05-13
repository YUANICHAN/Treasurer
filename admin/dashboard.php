<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$page_title = 'Dashboard';
$page_subtitle = 'Overview of your department finances';
$current_page = 'dashboard';

$settings = get_settings($conn);
$stats = get_stats($conn);

// Prepare chart data for the last 6 months.
$month_labels = [];
$income_data = [];
$expense_data = [];

for ($i = 5; $i >= 0; $i--) {
    $time = strtotime("-$i months");
    $month_key = date('Y-m', $time);
    $month_labels[] = date('M', $time);

    $student_income = query_value($conn, "SELECT COALESCE(SUM(amount_paid),0) AS total FROM student_fees WHERE is_archived = 0 AND DATE_FORMAT(payment_date, '%Y-%m') = '$month_key'");
    $manual_income = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE is_archived = 0 AND transaction_type = 'income' AND DATE_FORMAT(transaction_date, '%Y-%m') = '$month_key'");
    $manual_expense = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM transactions WHERE is_archived = 0 AND transaction_type = 'expense' AND DATE_FORMAT(transaction_date, '%Y-%m') = '$month_key'");
    $department_expense = query_value($conn, "SELECT COALESCE(SUM(amount),0) AS total FROM expenditures WHERE is_archived = 0 AND DATE_FORMAT(expense_date, '%Y-%m') = '$month_key'");

    $income_data[] = $student_income + $manual_income;
    $expense_data[] = $manual_expense + $department_expense;
}

$paid_count = 0;
$partial_count = 0;
$unpaid_count = 0;
foreach (get_student_fee_rows($conn) as $row) {
    if ($row['status'] == 'paid') $paid_count++;
    if ($row['status'] == 'partial') $partial_count++;
    if ($row['status'] == 'unpaid') $unpaid_count++;
}

$recent_items = [];

$student_payments = $conn->query("SELECT sf.student_name, sf.amount_paid, sf.payment_date, sf.notes, sf.custom_fee_name, e.event_name
    FROM student_fees sf
    LEFT JOIN events e ON sf.event_id = e.id
    WHERE sf.is_archived = 0 AND sf.amount_paid > 0");
if ($student_payments) {
    while ($row = $student_payments->fetch_assoc()) {
        $recent_items[] = [
            'description' => 'Student payment',
            'person' => $row['student_name'],
            'category' => get_fee_name($row),
            'type' => 'income',
            'amount' => $row['amount_paid'],
            'date' => $row['payment_date'],
            'notes' => $row['notes']
        ];
    }
}

$manual_txns = $conn->query("SELECT * FROM transactions WHERE is_archived = 0");
if ($manual_txns) {
    while ($row = $manual_txns->fetch_assoc()) {
        $recent_items[] = [
            'description' => $row['description'],
            'person' => '—',
            'category' => $row['category'],
            'type' => $row['transaction_type'],
            'amount' => $row['amount'],
            'date' => $row['transaction_date'],
            'notes' => $row['notes']
        ];
    }
}

$expense_rows = $conn->query("SELECT * FROM expenditures WHERE is_archived = 0");
if ($expense_rows) {
    while ($row = $expense_rows->fetch_assoc()) {
        $recent_items[] = [
            'description' => $row['item_description'],
            'person' => $row['requested_by'],
            'category' => category_name($row['category']),
            'type' => 'expense',
            'amount' => $row['amount'],
            'date' => $row['expense_date'],
            'notes' => $row['receipt_no']
        ];
    }
}

usort($recent_items, function ($a, $b) {
    return strcmp($b['date'], $a['date']);
});
$recent_items = array_slice($recent_items, 0, 6);

include '../include/header.php';
?>

<section class="rounded-[1.8rem] bg-gradient-to-br from-maroon-950 via-maroon-900 to-maroon-800 p-6 sm:p-8 text-white shadow-soft mb-7 overflow-hidden relative">
    <div class="absolute -right-14 -top-14 w-48 h-48 rounded-full bg-white/10"></div>
    <div class="absolute -right-8 bottom-3 w-28 h-28 rounded-full bg-white/5"></div>

    <div class="relative flex flex-col lg:flex-row lg:items-end lg:justify-between gap-5">
        <div>
            <p class="text-white/50 text-[10px] font-bold tracking-[0.25em] uppercase mb-3"><?php echo clean($settings['school_name']); ?></p>
            <h2 class="font-display text-3xl sm:text-4xl lg:text-5xl leading-tight">Department Treasurer<br class="hidden sm:block">Management System</h2>
            <p class="text-white/65 text-sm mt-4 max-w-2xl leading-relaxed">
                Track student fees, department transactions, expenditures, event collections, and financial reports.
            </p>
        </div>

        <div class="grid grid-cols-2 gap-3 min-w-[280px]">
            <div class="rounded-2xl bg-white/10 border border-white/10 p-4">
                <p class="text-white/45 text-[10px] uppercase tracking-widest font-bold">Student Records</p>
                <p class="text-2xl font-extrabold mt-1"><?php echo $stats['student_count']; ?></p>
            </div>
            <div class="rounded-2xl bg-white/10 border border-white/10 p-4">
                <p class="text-white/45 text-[10px] uppercase tracking-widest font-bold">Events</p>
                <p class="text-2xl font-extrabold mt-1"><?php echo $stats['event_count']; ?></p>
            </div>
        </div>
    </div>
</section>

<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-7">
    <div class="card p-5 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1 bg-maroon-800"></div>
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400 mb-2">Total Collected</p>
        <p class="text-2xl font-extrabold text-stone-900"><?php echo peso($stats['collected']); ?></p>
        <p class="text-[11px] text-stone-400 mt-1">Student payments and income</p>
    </div>

    <div class="card p-5 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1 bg-amber-500"></div>
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400 mb-2">Pending Fees</p>
        <p class="text-2xl font-extrabold text-stone-900"><?php echo peso($stats['pending']); ?></p>
        <p class="text-[11px] text-stone-400 mt-1"><?php echo $stats['pending_count']; ?> unpaid/partial records</p>
    </div>

    <div class="card p-5 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1 bg-red-500"></div>
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400 mb-2">Total Expenses</p>
        <p class="text-2xl font-extrabold text-stone-900"><?php echo peso($stats['expenses']); ?></p>
        <p class="text-[11px] text-stone-400 mt-1">Expenditures and expense transactions</p>
    </div>

    <div class="card p-5 relative overflow-hidden">
        <div class="absolute left-0 top-0 bottom-0 w-1 bg-green-600"></div>
        <p class="text-[10px] font-bold tracking-widest uppercase text-stone-400 mb-2">Net Balance</p>
        <p class="text-2xl font-extrabold text-stone-900"><?php echo peso($stats['balance']); ?></p>
        <p class="text-[11px] text-stone-400 mt-1">Available department funds</p>
    </div>
</section>

<section class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-7">
    <div class="xl:col-span-2 card overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100 flex justify-between">
            <p class="font-bold text-sm text-stone-900">Financial Overview</p>
            <span class="text-xs text-stone-400">Collections vs Expenses</span>
        </div>
        <div class="p-4" style="height:260px;"><canvas id="overviewChart"></canvas></div>
    </div>

    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-stone-100">
            <p class="font-bold text-sm text-stone-900">Fee Collection Status</p>
        </div>
        <div class="p-4" style="height:260px;"><canvas id="statusChart"></canvas></div>
    </div>
</section>

<section class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-stone-100 flex items-center justify-between">
        <p class="font-bold text-sm text-stone-900">Recent Records</p>
        <a href="transactions.php" class="text-xs text-maroon-800 hover:underline font-bold">View transactions</a>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="table-head">
                    <th class="text-left table-cell">Description</th>
                    <th class="text-left table-cell">Person</th>
                    <th class="text-left table-cell">Category</th>
                    <th class="text-left table-cell">Type</th>
                    <th class="text-right table-cell">Amount</th>
                    <th class="text-left table-cell">Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($recent_items) == 0): ?>
                    <tr><td colspan="6" class="text-center py-10 text-stone-400 text-sm">No records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($recent_items as $item): ?>
                        <tr>
                            <td class="table-cell text-sm font-bold text-stone-900"><?php echo clean($item['description']); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($item['person'] ?: '—'); ?></td>
                            <td class="table-cell text-xs text-stone-500"><?php echo clean($item['category']); ?></td>
                            <td class="table-cell"><?php echo type_badge($item['type']); ?></td>
                            <td class="table-cell text-right font-extrabold <?php echo $item['type'] == 'income' ? 'text-green-700' : 'text-red-600'; ?>">
                                <?php echo $item['type'] == 'income' ? '+' : '-'; ?><?php echo peso($item['amount']); ?>
                            </td>
                            <td class="table-cell text-xs text-stone-400"><?php echo clean($item['date']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<script>
const overviewChart = document.getElementById('overviewChart');
if (overviewChart) {
    new Chart(overviewChart, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($month_labels); ?>,
            datasets: [
                { label: 'Income', data: <?php echo json_encode($income_data); ?>, backgroundColor: '#800000', borderRadius: 8, borderSkipped: false },
                { label: 'Expenses', data: <?php echo json_encode($expense_data); ?>, backgroundColor: '#e8dada', borderRadius: 8, borderSkipped: false }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { font: { size: 11, family: 'Plus Jakarta Sans' }, boxWidth: 10 } } },
            scales: {
                x: { grid: { display: false } },
                y: { ticks: { callback: value => '₱' + Number(value).toLocaleString() } }
            }
        }
    });
}

const statusChart = document.getElementById('statusChart');
if (statusChart) {
    new Chart(statusChart, {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Partial', 'Unpaid'],
            datasets: [{ data: [<?php echo $paid_count; ?>, <?php echo $partial_count; ?>, <?php echo $unpaid_count; ?>], backgroundColor: ['#16a34a', '#d97706', '#dc2626'], borderWidth: 0 }]
        },
        options: { responsive: true, maintainAspectRatio: false, cutout: '66%', plugins: { legend: { position: 'bottom' } } }
    });
}
</script>

<?php include '../include/footer.php'; ?>
