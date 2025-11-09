<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$routine_id = $_GET['id'] ?? null;

if (!$routine_id) {
    header("Location: routine_list.php");
    exit();
}

// Fetch routine
$stmt = $mysqli->prepare("SELECT * FROM routines WHERE routine_id = ? AND user_id = ?");
$stmt->bind_param("ii", $routine_id, $user_id);
$stmt->execute();
$routine = $stmt->get_result()->fetch_assoc();

if (!$routine) {
    header("Location: routine_list.php");
    exit();
}

// Fetch all products
$product_query = $mysqli->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
$products = $product_query->fetch_all(MYSQLI_ASSOC);

// Fetch selected products for this routine
$selected_stmt = $mysqli->prepare("SELECT product_id FROM routine_products WHERE routine_id = ?");
$selected_stmt->bind_param("i", $routine_id);
$selected_stmt->execute();
$selected_result = $selected_stmt->get_result();
$selected_products = [];
while ($row = $selected_result->fetch_assoc()) {
    $selected_products[] = $row['product_id'];
}

// Handle POST update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $routine_name = trim($_POST['routine_name']);
    $time_of_day = $_POST['time_of_day'];
    $time = $_POST['time'];
    $selected_products_new = $_POST['products'] ?? [];

    // Update routine
    $update_stmt = $mysqli->prepare("UPDATE routines SET routine_name = ?, time_of_day = ?, time = ? WHERE routine_id = ? AND user_id = ?");
    $update_stmt->bind_param("sssii", $routine_name, $time_of_day, $time, $routine_id, $user_id);
    $update_stmt->execute();

    // Delete old routine_products
    $mysqli->query("DELETE FROM routine_products WHERE routine_id = $routine_id");

    // Insert new routine_products
    if (!empty($selected_products_new)) {
        $rp_stmt = $mysqli->prepare("INSERT INTO routine_products (routine_id, product_id) VALUES (?, ?)");
        foreach ($selected_products_new as $product_id) {
            $rp_stmt->bind_param("ii", $routine_id, $product_id);
            $rp_stmt->execute();
        }
    }

    header("Location: routine_list.php?updated=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Routine - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen flex flex-col items-center font-[Poppins]">
    <?php include 'partials/navbar.php'; ?>

    <div class="mt-24 w-full max-w-xl bg-white rounded-2xl shadow-md p-8">
        <h2 class="text-2xl font-bold text-center text-emerald-700 mb-6 flex items-center justify-center gap-2">
            <i data-lucide="edit-3"></i> Edit Routine
        </h2>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-gray-600 mb-1 font-medium">Routine Name</label>
                <input type="text" name="routine_name" value="<?= htmlspecialchars($routine['routine_name']) ?>"
                    required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Time of Day</label>
                <select name="time_of_day" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                    <option value="">Select...</option>
                    <option value="Morning" <?= $routine['time_of_day'] === 'Morning' ? 'selected' : '' ?>>🌞 Morning
                    </option>
                    <option value="Night" <?= $routine['time_of_day'] === 'Night' ? 'selected' : '' ?>>🌙 Night</option>
                </select>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Routine Time</label>
                <input type="time" name="time" value="<?= $routine['time'] ?>" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-2 font-medium flex items-center gap-2">
                    <i data-lucide="package"></i> Select Products Used
                </label>
                <div
                    class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-3 bg-gray-50">
                    <?php foreach ($products as $p): ?>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="products[]" value="<?= $p['product_id'] ?>"
                            class="accent-emerald-500"
                            <?= in_array($p['product_id'], $selected_products) ? 'checked' : '' ?>>
                        <span class="text-gray-700"><?= htmlspecialchars($p['product_name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="routine_list.php" class="text-emerald-600 hover:underline font-medium flex items-center gap-1">
                    <i data-lucide="arrow-left"></i> Back
                </a>
                <button type="submit"
                    class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    <i data-lucide="save"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
    <script>
    lucide.createIcons();
    </script>
</body>

</html>