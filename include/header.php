<?php
if (!isset($conn)) {
    require_once __DIR__ . '/db.php';
}
require_once __DIR__ . '/functions.php';

$settings = get_settings($conn);
$stats = get_stats($conn);
$page_title = $page_title ?? 'Dashboard';
$page_subtitle = $page_subtitle ?? 'Department finance overview';
$current_page = $current_page ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo clean($page_title); ?> | Department Treasurer System</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        maroon: {
                            50: '#fdf2f2', 100: '#fce4e4', 200: '#f9c0c0',
                            500: '#d42b2b', 700: '#991b1b', 800: '#800000',
                            900: '#5c0000', 950: '#3d0000'
                        },
                        cream: { 50: '#fffdf8', 100: '#faf3e8', 200: '#f4e4ca' }
                    },
                    fontFamily: {
                        display: ['Playfair Display', 'serif'],
                        body: ['Plus Jakarta Sans', 'sans-serif']
                    },
                    boxShadow: {
                        soft: '0 18px 55px rgba(92, 0, 0, 0.10)',
                        card: '0 10px 30px rgba(92, 0, 0, 0.07)',
                        lift: '0 18px 40px rgba(92, 0, 0, 0.14)'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gradient-to-br from-cream-50 via-white to-maroon-50 text-stone-800 min-h-screen font-body">

<div id="mobile-overlay" onclick="toggleSidebar(false)" class="fixed inset-0 bg-maroon-950/40 z-40 hidden lg:hidden backdrop-blur-sm"></div>

<?php include __DIR__ . '/sidebar.php'; ?>

<div class="lg:ml-64 min-h-screen flex flex-col">
    <header class="bg-white/90 backdrop-blur border-b border-stone-200 px-4 sm:px-8 py-4 flex items-center justify-between sticky top-0 z-30 shadow-sm">
        <div class="flex items-center gap-3 min-w-0">
            <button onclick="toggleSidebar(true)" class="lg:hidden w-10 h-10 rounded-xl bg-maroon-50 text-maroon-900 flex items-center justify-center border border-maroon-100">
                <span class="text-xl">☰</span>
            </button>
            <img src="/uploads/TECHNOCRATS.jpg" alt="Technocrats logo" class="w-11 h-11 rounded-xl object-cover border border-stone-200 shadow-sm flex-none">
            <div class="min-w-0">
                <p class="font-bold text-stone-900 text-base truncate"><?php echo clean($page_title); ?></p>
                <p class="text-stone-400 text-xs mt-0.5 truncate"><?php echo clean($page_subtitle); ?></p>
            </div>
        </div>
        <div class="hidden md:block text-xs text-stone-400">
            <?php echo date('D, M d, Y'); ?>
        </div>
    </header>

    <main class="p-4 sm:p-8 flex-1">
