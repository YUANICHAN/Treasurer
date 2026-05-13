<?php
$menu = [
    ['dashboard', 'Dashboard', 'dashboard.php', '<i class="fas fa-chart-line"></i>'],
    ['fees', 'Fees', 'fees.php', '<i class="fas fa-receipt"></i>'],
    ['students', 'Students', 'students.php', '<i class="fas fa-users"></i>'],
    ['transactions', 'Transactions', 'transactions.php', '<i class="fas fa-exchange-alt"></i>'],
    ['expenditures', 'Expenditures', 'expenditures.php', '<i class="fas fa-money-bill-wave"></i>'],
    ['events', 'Events', 'events.php', '<i class="fas fa-calendar-alt"></i>'],
    ['reports', 'Reports', 'reports.php', '<i class="fas fa-file-alt"></i>'],
    ['archive', 'Archive', 'archive.php', '<i class="fas fa-archive"></i>'],
    ['settings', 'Settings', 'settings.php', '<i class="fas fa-cog"></i>']
];
?>
<aside id="sidebar" class="fixed top-0 left-0 w-64 h-screen bg-gradient-to-b from-maroon-950 via-maroon-900 to-maroon-800 flex flex-col z-50 shadow-2xl -translate-x-full lg:translate-x-0 transition-transform duration-300">
    <div class="px-5 py-6 border-b border-white/10">
        <div class="flex items-center gap-3">
            <img src="/uploads/TECHNOCRATS.jpg" alt="Technocrats logo" class="w-12 h-12 rounded-2xl object-cover bg-white shadow-lg border border-white/10 flex-none">
            <div>
                <p class="text-white/40 text-[10px] font-bold tracking-widest uppercase mb-1">Department</p>
                <h1 class="font-display text-white text-xl italic leading-tight">Treasurer<br>System</h1>
            </div>
        </div>

        <div class="mt-5 rounded-2xl bg-white/10 border border-white/10 p-4">
            <p class="text-white/50 text-[10px] uppercase tracking-widest font-bold">Net Balance</p>
            <p class="text-white font-extrabold text-2xl mt-1"><?php echo peso($stats['balance'] ?? 0); ?></p>
            <p class="text-white/45 text-[11px] mt-1">Collections less expenses</p>
        </div>
    </div>

    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        <p class="text-white/30 text-[9px] font-bold tracking-widest uppercase px-3 py-2">Menu</p>
        <?php foreach ($menu as $item): ?>
            <?php $active = (($current_page ?? 'dashboard') == $item[0]) ? 'active' : ''; ?>
            <a href="<?php echo $item[2]; ?>" class="nav-item <?php echo $active; ?> w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-white/70 hover:bg-white/10 hover:text-white text-sm font-semibold">
                <span class="w-5 text-center text-base"><?php echo $item[3]; ?></span>
                <?php echo $item[1]; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="px-5 py-4 border-t border-white/10">
        <p class="text-white/35 text-[10px]">S.Y. <?php echo clean($settings['school_year'] ?? 'N/A'); ?></p>
        <p class="text-white/45 text-[10px] font-medium mt-0.5"><?php echo clean($settings['department_name'] ?? 'Department'); ?></p>
    </div>
</aside>
