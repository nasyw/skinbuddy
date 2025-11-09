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

// Fetch routines
$stmt = $mysqli->prepare("SELECT * FROM routines WHERE user_id = ? ORDER BY time DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$routines = $stmt->get_result();

// Function to get product names for a routine
function getProductsForRoutine($mysqli, $routine_id)
{
    $query = "
        SELECT p.product_name 
        FROM routine_products rp
        JOIN products p ON rp.product_id = p.product_id
        WHERE rp.routine_id = ?
    ";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $routine_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $productNames = [];
    while ($row = $result->fetch_assoc()) {
        $productNames[] = $row['product_name'];
    }

    return $productNames ? implode(', ', $productNames) : 'No products linked';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Routine List - SkinBuddy</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen font-sans">

    <!-- Navbar -->
    <?php include 'partials/navbar.php'; ?>

    <!-- Main -->
    <main class="max-w-6xl mx-auto px-6 pt-28 pb-12">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-emerald-700 flex items-center gap-2">
                <i data-lucide="calendar-days"></i> Your Routines
            </h1>
            <a href="add_routine.php"
                class="flex items-center gap-2 bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition text-sm font-medium">
                <i data-lucide="plus-circle"></i> Add Routine
            </a>
        </div>

        <?php if ($routines->num_rows > 0): ?>
        <div class="overflow-x-auto bg-white shadow-md rounded-2xl">
            <table class="min-w-full text-sm text-left text-gray-700">
                <thead class="bg-emerald-500 text-white uppercase text-xs">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Routine Name</th>
                        <th class="py-3 px-4">Time of Day</th>
                        <th class="py-3 px-4">Products Used</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while ($r = $routines->fetch_assoc()): 
                        $products = getProductsForRoutine($mysqli, $r['routine_id']);
                    ?>
                    <tr class="border-b hover:bg-green-50 transition">
                        <td class="py-3 px-4"><?= $no++ ?></td>
                        <td class="py-3 px-4 font-semibold text-emerald-700"><?= htmlspecialchars($r['routine_name']) ?>
                        </td>
                        <td class="py-3 px-4"><?= date("h:i A", strtotime($r['time'])) ?></td>
                        <td class="py-3 px-4"><?= htmlspecialchars($products) ?></td>
                        <td class="py-3 px-4 text-right flex justify-end gap-2">
                            <a href="edit_routine.php?id=<?= $r['routine_id'] ?>"
                                class="text-blue-500 hover:text-blue-600"><i data-lucide="edit-3"
                                    class="w-5 h-5"></i></a>
                            <a href="delete_routine.php?id=<?= $r['routine_id'] ?>"
                                onclick="return confirm('Delete this routine?')"
                                class="text-red-500 hover:text-red-600"><i data-lucide="trash-2"
                                    class="w-5 h-5"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-2xl shadow-md p-8 text-center text-gray-600">
            <i data-lucide="calendar-x" class="mx-auto w-12 h-12 text-emerald-400 mb-3"></i>
            <p>No routines added yet.</p>
        </div>
        <?php endif; ?>
    </main>

    <script>
    lucide.createIcons();
    </script>
</body>

</html>