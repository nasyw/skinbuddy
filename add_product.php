<?php
session_start();
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $product_name = trim($_POST['product_name']);
  $brand = trim($_POST['brand']);
  $category = trim($_POST['category']);
  $ingredients = trim($_POST['ingredients']);
  $notes = trim($_POST['notes']);

  $stmt = $mysqli->prepare("INSERT INTO products (user_id, product_name, brand, category, ingredients, notes) VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("isssss", $user_id, $product_name, $brand, $category, $ingredients, $notes);

  if ($stmt->execute()) {
    header("Location: dashboard.php?added_product=1");
    exit();
  } else {
    $error = "Error adding product: " . $mysqli->error;
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Product - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen flex flex-col items-center font-[Poppins]">
    <nav class="bg-white shadow-md w-full flex justify-between items-center px-8 py-4 fixed top-0 z-50">
        <h1 class="text-2xl font-semibold text-emerald-600">🌿 SkinBuddy</h1>
        <div class="flex items-center gap-4">
            <a href="dashboard.php" class="text-gray-700 hover:text-emerald-600 transition font-medium">Dashboard</a>
            <a href="profile.php" class="text-gray-700 hover:text-emerald-600 transition font-medium">Profile</a>
            <a href="logout.php"
                class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition">Logout</a>
        </div>
    </nav>

    <div class="mt-24 w-full max-w-xl bg-white rounded-2xl shadow-md p-8">
        <h2 class="text-2xl font-bold text-center text-emerald-700 mb-6">Add New Product</h2>

        <?php if (isset($error)): ?>
        <p class="bg-red-100 text-red-700 p-3 rounded-md text-center mb-4"><?= $error ?></p>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-gray-600 mb-1 font-medium">Product Name</label>
                <input type="text" name="product_name" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Brand</label>
                <input type="text" name="brand"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Category</label>
                <input type="text" name="category" placeholder="e.g., Cleanser, Toner, Moisturizer"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Ingredients</label>
                <textarea name="ingredients" rows="3"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Notes</label>
                <textarea name="notes" rows="3"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"></textarea>
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="dashboard.php" class="text-emerald-600 hover:underline font-medium">← Back</a>
                <button type="submit"
                    class="bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold transition">Add
                    Product</button>
            </div>
        </form>
    </div>
</body>

</html>