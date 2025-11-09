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

// Fetch available products
$product_query = $mysqli->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
$products = $product_query->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $routine_name = trim($_POST['routine_name']);
  $time_of_day = $_POST['time_of_day'];
  $time = $_POST['time'];
  $selected_products = $_POST['products'] ?? [];

  // Insert into routines (fixed column name 'time')
  $stmt = $mysqli->prepare("INSERT INTO routines (user_id, routine_name, time_of_day, time) VALUES (?, ?, ?, ?)");
  $stmt->bind_param("isss", $user_id, $routine_name, $time_of_day, $time);

  if ($stmt->execute()) {
    $routine_id = $mysqli->insert_id;

    // Insert selected products
    if (!empty($selected_products)) {
      $rp_stmt = $mysqli->prepare("INSERT INTO routine_products (routine_id, product_id) VALUES (?, ?)");
      foreach ($selected_products as $product_id) {
        $rp_stmt->bind_param("ii", $routine_id, $product_id);
        $rp_stmt->execute();
      }
    }

    header("Location: routine_list.php?added_routine=1");
    exit();
  } else {
    $error = "Error adding routine: " . $mysqli->error;
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Routine - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen flex flex-col items-center font-[Poppins]">
    <?php include 'partials/navbar.php'; ?>

    <div class="mt-24 w-full max-w-xl bg-white rounded-2xl shadow-md p-8">
        <h2 class="text-2xl font-bold text-center text-emerald-700 mb-6 flex items-center justify-center gap-2">
            <i data-lucide="plus-circle"></i> Add New Routine
        </h2>

        <?php if (isset($error)): ?>
        <p class="bg-red-100 text-red-700 p-3 rounded-md text-center mb-4"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-gray-600 mb-1 font-medium">Routine Name</label>
                <input type="text" name="routine_name" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Time of Day</label>
                <select name="time_of_day" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                    <option value="">Select...</option>
                    <option value="Morning">🌞 Morning</option>
                    <option value="Night">🌙 Night</option>
                </select>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Routine Time</label>
                <input type="time" name="time" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-2 font-medium flex items-center gap-2">
                    <i data-lucide="package"></i> Select Products Used
                </label>
                <div
                    class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto border border-gray-200 rounded-lg p-3 bg-gray-50">
                    <?php if (!empty($products)): ?>
                    <?php foreach ($products as $p): ?>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="products[]" value="<?= $p['product_id'] ?>"
                            class="accent-emerald-500">
                        <span class="text-gray-700"><?= htmlspecialchars($p['product_name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <p class="text-gray-500 italic text-sm">No products available yet.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="routine_list.php" class="text-emerald-600 hover:underline font-medium flex items-center gap-1">
                    <i data-lucide="arrow-left"></i> Back
                </a>
                <button type="submit"
                    class="flex items-center gap-2 bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    <i data-lucide="plus-circle"></i> Add Routine
                </button>
            </div>
        </form>
    </div>

    <script>
    lucide.createIcons();
    </script>
</body>

</html>