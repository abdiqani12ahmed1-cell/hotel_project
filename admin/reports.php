<?php
// Section: Include authentication and database connection
require_once '../includes/auth_check.php';
require_once '../includes/role_check.php';
require_once '../config/db.php';
requireRole(['admin']);

// Section: Load dashboard report counts
$customerCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
$roomCount = (int) $pdo->query('SELECT COUNT(*) FROM rooms')->fetchColumn();
$bookingCount = (int) $pdo->query('SELECT COUNT(*) FROM bookings')->fetchColumn();
$confirmedCount = (int) $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed'")->fetchColumn();
$revenue = (float) $pdo->query('SELECT COALESCE(SUM(amount_paid), 0) FROM payments')->fetchColumn();
$pendingBalance = (float) $pdo->query("SELECT COALESCE(SUM(balance), 0) FROM payments WHERE payment_status IN ('Pending', 'Partial')")->fetchColumn();

// Section: Booking status breakdown for the doughnut chart
$statusRows = $pdo->query("SELECT status, COUNT(*) AS total FROM bookings GROUP BY status")->fetchAll();
$statusLabels = [];
$statusValues = [];
foreach ($statusRows as $row) {
    $statusLabels[] = $row['status'];
    $statusValues[] = (int) $row['total'];
}

// Section: Revenue by room type for the bar chart
$revenueByRoomTypeRows = $pdo->query(
    "SELECT r.room_type, COALESCE(SUM(p.amount_paid), 0) AS revenue
     FROM rooms r
     LEFT JOIN bookings b ON b.room_id = r.id
     LEFT JOIN payments p ON p.booking_id = b.id
     GROUP BY r.room_type
     ORDER BY r.room_type"
)->fetchAll();
$roomTypeLabels = [];
$roomTypeRevenue = [];
foreach ($revenueByRoomTypeRows as $row) {
    $roomTypeLabels[] = $row['room_type'];
    $roomTypeRevenue[] = (float) $row['revenue'];
}

// Section: Monthly booking trend for the last 6 months (line chart)
$monthlyRows = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS total
     FROM bookings
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym
     ORDER BY ym"
)->fetchAll();
$monthMap = [];
foreach ($monthlyRows as $row) {
    $monthMap[$row['ym']] = (int) $row['total'];
}
$monthLabels = [];
$monthValues = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("-{$i} months"));
    $monthLabels[] = date('M Y', strtotime($key . '-01'));
    $monthValues[] = $monthMap[$key] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Reports | Ocean View Hotel</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<script src="../assets/js/chart.umd.min.js"></script>
</head>
<body class="role-admin"><div class="dashboard-layout">
<?php $activePage = 'reports'; require_once '../includes/sidebar.php'; ?>
<div class="dashboard-main"><header class="dashboard-topbar"><div class="dashboard-topbar-left"><button type="button" class="sidebar-toggle-btn" aria-label="Open navigation sidebar"><i class="fa-solid fa-bars"></i></button><div class="dashboard-title-wrap"><span class="section-label">Admin Area</span><h1>Hotel Reports</h1></div></div><div class="dashboard-actions"><button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch theme" title="Switch theme"><i class="fa-solid fa-moon"></i></button><a href="../logout.php" class="btn btn-outline">Logout</a></div></header><main class="dashboard-content"><div class="report-grid"><div class="report-card"><i class="fa-solid fa-users"></i><span>Customers</span><strong><?= $customerCount ?></strong></div><div class="report-card"><i class="fa-solid fa-bed"></i><span>Total Rooms</span><strong><?= $roomCount ?></strong></div><div class="report-card"><i class="fa-solid fa-calendar-check"></i><span>Total Bookings</span><strong><?= $bookingCount ?></strong></div><div class="report-card"><i class="fa-solid fa-circle-check"></i><span>Confirmed</span><strong><?= $confirmedCount ?></strong></div><div class="report-card"><i class="fa-solid fa-money-bill-wave"></i><span>Revenue</span><strong>$<?= number_format($revenue, 2) ?></strong></div><div class="report-card"><i class="fa-solid fa-wallet"></i><span>Pending Balance</span><strong>$<?= number_format($pendingBalance, 2) ?></strong></div></div>

<div class="chart-grid">
    <div class="chart-card chart-card-wide">
        <h3>Monthly Booking Trend</h3>
        <p class="chart-note">Number of bookings created over the last 6 months.</p>
        <div class="chart-canvas-wrap"><canvas id="monthlyTrendChart"></canvas></div>
    </div>
    <div class="chart-card">
        <h3>Bookings by Status</h3>
        <p class="chart-note">Share of bookings in each status.</p>
        <div class="chart-canvas-wrap"><canvas id="statusChart"></canvas></div>
    </div>
    <div class="chart-card">
        <h3>Revenue by Room Type</h3>
        <p class="chart-note">Total amount paid, grouped by room type.</p>
        <div class="chart-canvas-wrap"><canvas id="revenueChart"></canvas></div>
    </div>
</div></main></div></div>

<script>
// Section: Render charts with theme awareness
function renderReportsCharts() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js library is not loaded.');
        return;
    }

    const isDark = document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode');
    const textColor = isDark ? '#cbd5e1' : '#4b5563';
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)';
    const goldColor = isDark ? '#d6a85b' : '#c99a4a';
    const chartCardBg = isDark ? '#1f2937' : '#ffffff';

    const chartColors = [
        '#d6a85b', // Gold
        '#14b8a6', // Teal
        '#3b82f6', // Blue
        '#f59e0b', // Amber
        '#ef4444', // Red
        '#8b5cf6'  // Purple
    ];

    // Destroy existing instances if any to allow re-render on theme toggle
    if (window.monthlyChartInstance) window.monthlyChartInstance.destroy();
    if (window.statusChartInstance) window.statusChartInstance.destroy();
    if (window.revenueChartInstance) window.revenueChartInstance.destroy();

    const monthlyCanvas = document.getElementById('monthlyTrendChart');
    if (monthlyCanvas) {
        window.monthlyChartInstance = new Chart(monthlyCanvas, {
            type: 'line',
            data: {
                labels: <?= json_encode($monthLabels) ?>,
                datasets: [{
                    label: 'Bookings',
                    data: <?= json_encode($monthValues) ?>,
                    borderColor: goldColor,
                    backgroundColor: isDark ? 'rgba(214, 168, 91, 0.15)' : 'rgba(201, 154, 74, 0.15)',
                    tension: 0.35,
                    fill: true,
                    pointBackgroundColor: goldColor,
                    pointBorderColor: chartCardBg,
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: isDark ? '#0f172a' : '#1e293b',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        padding: 10,
                        cornerRadius: 6
                    }
                },
                scales: {
                    x: {
                        ticks: { color: textColor },
                        grid: { color: gridColor }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: textColor, precision: 0 },
                        grid: { color: gridColor }
                    }
                }
            }
        });
    }

    const statusCanvas = document.getElementById('statusChart');
    if (statusCanvas) {
        window.statusChartInstance = new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($statusLabels) ?>,
                datasets: [{
                    data: <?= json_encode($statusValues) ?>,
                    backgroundColor: chartColors,
                    borderWidth: 2,
                    borderColor: chartCardBg
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: textColor,
                            boxWidth: 12,
                            padding: 15,
                            font: { size: 12 }
                        }
                    },
                    tooltip: {
                        backgroundColor: isDark ? '#0f172a' : '#1e293b',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        padding: 10,
                        cornerRadius: 6
                    }
                }
            }
        });
    }

    const revenueCanvas = document.getElementById('revenueChart');
    if (revenueCanvas) {
        window.revenueChartInstance = new Chart(revenueCanvas, {
            type: 'bar',
            data: {
                labels: <?= json_encode($roomTypeLabels) ?>,
                datasets: [{
                    label: 'Revenue ($)',
                    data: <?= json_encode($roomTypeRevenue) ?>,
                    backgroundColor: [
                        'rgba(214, 168, 91, 0.85)',
                        'rgba(20, 184, 166, 0.85)',
                        'rgba(59, 130, 246, 0.85)'
                    ],
                    borderColor: [
                        '#d6a85b',
                        '#14b8a6',
                        '#3b82f6'
                    ],
                    borderWidth: 1,
                    borderRadius: 6,
                    maxBarThickness: 55
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: isDark ? '#0f172a' : '#1e293b',
                        titleColor: '#ffffff',
                        bodyColor: '#ffffff',
                        padding: 10,
                        cornerRadius: 6,
                        callbacks: {
                            label: function(context) {
                                return 'Revenue: $' + Number(context.raw).toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        ticks: { color: textColor },
                        grid: { color: gridColor }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            color: textColor,
                            callback: function(value) { return '$' + value; }
                        },
                        grid: { color: gridColor }
                    }
                }
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    renderReportsCharts();
    
    // Re-render when theme toggle is clicked
    const themeBtn = document.getElementById('themeToggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', () => {
            setTimeout(renderReportsCharts, 100);
        });
    }
});
</script>
<script src="../assets/js/script.js"></script>
</body></html>
