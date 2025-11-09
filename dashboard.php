<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/db.php';
$user_id = (int) $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

// --- Fetch profile picture ---
$profile_pic = 'assets/images/default.png';
if ($stmt = $mysqli->prepare("SELECT profile_pic FROM users WHERE user_id = ? LIMIT 1")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc() && !empty($row['profile_pic'])) {
        $file = 'uploads/profile/' . basename($row['profile_pic']);
        if (file_exists($file)) $profile_pic = $file;
    }
    $stmt->close();
}

// --- Fetch stats ---
function getCount($mysqli, $query, $user_id) {
    $count = 0;
    if ($stmt = $mysqli->prepare($query)) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
    }
    return $count;
}

$total_products = getCount($mysqli, "SELECT COUNT(*) FROM products WHERE user_id = ?", $user_id);
$total_routines = getCount($mysqli, "SELECT COUNT(*) FROM routines WHERE user_id = ?", $user_id);
$total_progress = getCount($mysqli, "SELECT COUNT(*) FROM progress WHERE user_id = ?", $user_id);

// --- Fetch today's routine checklist ---
$routines = [];
if ($stmt = $mysqli->prepare("
    SELECT r.routine_id, r.routine_name, IFNULL(c.is_done,0) AS is_done
    FROM routines r
    LEFT JOIN routine_checklist c 
        ON r.routine_id = c.routine_id AND c.user_id = ? AND c.date = CURDATE()
    WHERE r.user_id = ?
")) {
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) $routines[] = $row;
    $stmt->close();
}

// --- Fetch last 7 days routine completion for graph ---
$labels = $chart_data = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('D', strtotime($day));
    if ($stmt = $mysqli->prepare("
        SELECT COUNT(*) AS count FROM routine_checklist
        WHERE user_id = ? AND date = ? AND is_done = 1
    ")) {
        $stmt->bind_param("is", $user_id, $day);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $chart_data[] = (int)$res['count'];
        $stmt->close();
    }
}

$display_name = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <title>Dashboard - SkinBuddy</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen font-sans">

    <!-- Navbar -->
    <?php include 'partials/navbar.php'; ?>

    <!-- Main -->
    <main class="max-w-6xl mx-auto px-6 pt-28 pb-12">
        <!-- Greeting -->
        <section class="bg-white rounded-2xl shadow-md p-6 mb-6">
            <h2 class="text-2xl font-bold text-emerald-700">Welcome back, <?= $display_name ?>! 👋</h2>
            <p class="text-gray-600 mt-1">Keep your skincare routine consistent and glowing ✨</p>
        </section>

        <!-- Stats -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-2xl shadow-md text-center">
                <h3 class="text-gray-600 flex items-center justify-center gap-1"><i data-lucide="package"
                        class="w-5 h-5"></i> Products</h3>
                <p class="text-3xl font-bold text-emerald-600 mt-3"><?= $total_products ?></p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-md text-center">
                <h3 class="text-gray-600 flex items-center justify-center gap-1"><i data-lucide="calendar"
                        class="w-5 h-5"></i> Routines</h3>
                <p class="text-3xl font-bold text-emerald-600 mt-3"><?= $total_routines ?></p>
            </div>
            <div class="bg-white p-6 rounded-2xl shadow-md text-center">
                <h3 class="text-gray-600 flex items-center justify-center gap-1"><i data-lucide="image"
                        class="w-5 h-5"></i> Progress Logs</h3>
                <p class="text-3xl font-bold text-emerald-600 mt-3"><?= $total_progress ?></p>
            </div>
        </section>

        <!-- Quick Actions & Today's Routine -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Quick Actions (Left) -->
            <div class="bg-white rounded-2xl shadow-md p-6 flex flex-col gap-4">
                <h4 class="text-lg font-semibold text-gray-700">Quick Actions</h4>
                <a href="add_routine.php"
                    class="flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white text-center py-3 rounded-lg font-medium">
                    <i data-lucide="plus-circle"></i> Add Routine
                </a>
                <a href="add_product.php"
                    class="flex items-center justify-center gap-2 bg-green-400 hover:bg-green-500 text-white text-center py-3 rounded-lg font-medium">
                    <i data-lucide="plus-square"></i> Add Product
                </a>
                <a href="progress_tracker.php"
                    class="flex items-center justify-center gap-2 bg-emerald-400 hover:bg-emerald-500 text-white text-center py-3 rounded-lg font-medium">
                    <i data-lucide="camera"></i> Track Progress
                </a>
            </div>

            <!-- Today's Routine (Right) -->
            <div class="bg-white rounded-2xl shadow-md p-6">
                <h4 class="text-lg font-semibold text-gray-700 mb-4">Today's Routine</h4>
                <ul class="space-y-3">
                    <?php foreach ($routines as $r): ?>
                    <li>
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input type="checkbox" class="routine-checkbox" data-id="<?= $r['routine_id'] ?>"
                                <?= $r['is_done'] ? 'checked' : '' ?>>
                            <span
                                class="<?= $r['is_done'] ? 'line-through text-gray-400' : '' ?>"><?= htmlspecialchars($r['routine_name']) ?></span>
                        </label>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>


        <!-- Streak Graph -->
        <section class="bg-white rounded-2xl shadow-md p-6 mb-6">
            <h4 class="text-lg font-semibold text-gray-700 mb-4">Weekly Routine Consistency</h4>
            <canvas id="streakChart" class="w-full h-64"></canvas>
        </section>

        <!-- Quote -->
        <section class="bg-white rounded-2xl shadow-md p-6 mt-6 text-center">
            <?php
            $quotes = [
                "Glowing skin is always in ✨",
                "Consistency is key to skincare success 🌿",
                "Drink water, stay kind, and wear sunscreen ☀️",
                "Healthy skin is a reflection of overall wellness 💧",
                "Your skin deserves a little love every day 💕"
            ];
            echo '<p class="text-gray-700 italic">“' . htmlspecialchars($quotes[array_rand($quotes)]) . '”</p>';
            ?>
        </section>
    </main>

    <script>
    lucide.createIcons();

    // Mobile menu toggle
    const menuBtn = document.getElementById("menu-btn");
    const mobileMenu = document.getElementById("mobile-menu");
    if (menuBtn) menuBtn.addEventListener("click", () => mobileMenu.classList.toggle("hidden"));

    // Routine checklist AJAX
    document.querySelectorAll('.routine-checkbox').forEach(cb => {
        cb.addEventListener('change', async () => {
            const routine_id = cb.dataset.id;
            const res = await fetch('mark_routine.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `routine_id=${routine_id}`
            });
            const data = await res.json();
            if (data.success) {
                cb.nextElementSibling.classList.toggle('line-through');
                cb.nextElementSibling.classList.toggle('text-gray-400');
            }
        });
    });

    // Chart.js - Streak
    const ctx = document.getElementById('streakChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode($labels) ?>,
            datasets: [{
                label: 'Completed Routines',
                data: <?= json_encode($chart_data) ?>,
                fill: true,
                borderColor: '#059669',
                backgroundColor: 'rgba(52, 211, 153, 0.3)',
                tension: 0.3,
                pointRadius: 5,
                pointBackgroundColor: '#10B981'
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    stepSize: 1
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
    </script>
</body>

</html>