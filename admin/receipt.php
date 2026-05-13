<?php
require_once '../include/db.php';
require_once '../include/functions.php';

$id = (int)($_GET['id'] ?? 0);
$settings = get_settings($conn);

$stmt = $conn->prepare("SELECT sf.*, e.event_name FROM student_fees sf LEFT JOIN events e ON sf.event_id = e.id WHERE sf.id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result ? $result->fetch_assoc() : null;

if (!$record) {
    die('Receipt record not found.');
}

$fee_name = get_fee_name($record);
$balance = max(0, $record['amount_due'] - $record['amount_paid']);
$status = fee_status($record['amount_due'], $record['amount_paid']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt SR-<?php echo str_pad($record['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background:#fffdf8; color:#292524; padding:24px; }
        .receipt { max-width:820px; margin:0 auto; background:white; padding:28px; border:1px solid #f0dddd; border-radius:24px; }
        .font-display { font-family:'Playfair Display', serif; }
        .top { display:flex; justify-content:space-between; gap:16px; border-bottom:4px solid #800000; padding-bottom:18px; }
        .logo { width:64px; height:64px; border-radius:18px; object-fit:cover; background:#fff; border:1px solid #f0dddd; }
        .box { border:1px solid #f0dddd; border-radius:20px; padding:18px; }
        table { width:100%; border-collapse:collapse; font-size:13px; margin-top:20px; overflow:hidden; border-radius:18px; }
        th { background:#800000; color:white; text-align:left; padding:14px; }
        td { padding:14px; border-bottom:1px solid #f0dddd; }
        .btn { background:#800000; color:white; border:0; padding:10px 16px; border-radius:12px; font-weight:800; cursor:pointer; }
        @media print { .no-print { display:none; } body { background:white; padding:0; } .receipt { border:0; } }
    </style>
</head>
<body>
    <div class="no-print" style="max-width:820px;margin:0 auto 16px auto;display:flex;gap:8px;justify-content:flex-end;">
        <button class="btn" onclick="window.print()">Print Receipt</button>
        <button class="btn" style="background:#57534e" onclick="window.close()">Close</button>
    </div>

    <div class="receipt">
        <div class="top">
            <div style="display:flex;gap:14px;align-items:center;">
                <img class="logo" src="/uploads/TECHNOCRATS.jpg" alt="Technocrats logo">
                <div>
                    <p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#800000;font-weight:800;margin:0 0 4px 0;"><?php echo clean($settings['school_name']); ?></p>
                    <h1 class="font-display" style="font-size:26px;color:#2c1212;margin:0;line-height:1.1;"><?php echo clean($settings['department_name']); ?></h1>
                    <p style="font-size:12px;color:#666;margin:6px 0 0 0;">School Year <?php echo clean($settings['school_year']); ?></p>
                </div>
            </div>
            <div style="text-align:right;">
                <p style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#800000;font-weight:800;margin:0 0 6px 0;">Student Receipt</p>
                <p style="font-size:12px;color:#777;margin:0;">Receipt No. SR-<?php echo str_pad($record['id'], 5, '0', STR_PAD_LEFT); ?></p>
                <p style="font-size:12px;color:#777;margin:4px 0 0 0;">Printed: <?php echo date('M d, Y'); ?></p>
            </div>
        </div>

        <div style="margin-top:26px;display:grid;grid-template-columns:1.3fr .7fr;gap:16px;">
            <div class="box">
                <p style="font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#800000;font-weight:800;margin:0 0 8px 0;">Received From</p>
                <h2 style="font-size:24px;font-weight:900;color:#2c1212;margin:0;"><?php echo clean($record['student_name']); ?></h2>
                <p style="font-size:13px;color:#666;margin:8px 0 0 0;">Student ID: <strong><?php echo clean($record['student_id_no']); ?></strong></p>
                <p style="font-size:13px;color:#666;margin:4px 0 0 0;">Year & Section: <strong><?php echo clean($record['year_section']); ?></strong></p>
            </div>
            <div style="border-radius:20px;padding:18px;background:#fdf2f2;">
                <p style="font-size:11px;letter-spacing:1.5px;text-transform:uppercase;color:#800000;font-weight:800;margin:0 0 8px 0;">Amount Paid</p>
                <p style="font-size:28px;font-weight:900;color:#800000;margin:0;"><?php echo peso($record['amount_paid']); ?></p>
                <p style="font-size:12px;color:#666;margin:8px 0 0 0;">Date Paid: <?php echo clean($record['payment_date']); ?></p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Event / Fee</th>
                    <th style="text-align:right;">Amount Due</th>
                    <th style="text-align:right;">Amount Paid</th>
                    <th style="text-align:right;">Balance</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong><?php echo clean($fee_name); ?></strong></td>
                    <td style="text-align:right;"><?php echo peso($record['amount_due']); ?></td>
                    <td style="text-align:right;color:#15803d;font-weight:800;"><?php echo peso($record['amount_paid']); ?></td>
                    <td style="text-align:right;color:#800000;font-weight:800;"><?php echo peso($balance); ?></td>
                    <td><?php echo strtoupper(clean($status)); ?></td>
                </tr>
            </tbody>
        </table>

        <div style="margin-top:20px;display:grid;grid-template-columns:1fr 1fr;gap:18px;">
            <div style="border-radius:18px;background:#faf7f7;padding:16px;">
                <p style="font-size:11px;color:#777;font-weight:800;margin:0 0 8px 0;">Notes</p>
                <p style="font-size:13px;line-height:1.6;margin:0;"><?php echo clean($record['notes'] ?: $settings['receipt_note']); ?></p>
            </div>
            <div style="padding-top:40px;text-align:center;">
                <div style="border-top:1px solid #555;padding-top:8px;">
                    <p style="font-size:14px;font-weight:900;margin:0;"><?php echo clean($settings['treasurer_name']); ?></p>
                    <p style="font-size:11px;color:#777;margin:4px 0 0 0;">Treasurer / Authorized Collector</p>
                </div>
            </div>
        </div>

        <p style="margin-top:22px;font-size:11px;color:#800000;background:#fdf2f2;padding:12px;border-radius:14px;text-align:center;">
            <?php echo clean($settings['receipt_note']); ?>
        </p>
    </div>
<?php if (isset($_GET['print'])): ?>
<script>
window.addEventListener('load', function () {
    window.print();
});
</script>
<?php endif; ?>
</body>
</html>
