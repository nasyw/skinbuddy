<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Get product id
if (!isset($_GET['id'])) {
    header("Location: product_list.php");
    exit();
}

$product_id = (int) $_GET['id'];

// Fetch product
$stmt = $mysqli->prepare("SELECT * FROM products WHERE product_id = ? AND user_id = ?");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    die("Product not found or you do not have permission.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name']);
    $brand = trim($_POST['brand']);
    $category = trim($_POST['category']);
    $ingredients = trim($_POST['ingredients']);
    $notes = trim($_POST['notes']);

    $update = $mysqli->prepare("UPDATE products SET product_name = ?, brand = ?, category = ?, ingredients = ?, notes = ? WHERE product_id = ? AND user_id = ?");
    $update->bind_param("ssssiii", $name, $brand, $category, $ingredients, $notes, $product_id, $user_id);

    if ($update->execute()) {
        header("Location: product_list.php");
        exit();
    } else {
        $error = "Failed to update product.";
    }
    $update->close();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Product - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body class="bg-green-50 min-h-screen font-sans">

    <?php include 'partials/navbar.php'; ?>

    <main class="max-w-3xl mx-auto px-6 pt-28 pb-12">
        <h1 class="text-2xl font-bold text-emerald-700 mb-6">Edit Product</h1>

        <?php if (!empty($error)): ?>
        <p class="text-red-500 mb-4"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST" class="bg-white p-6 rounded-2xl shadow-md grid gap-4">
            <label class="flex flex-col">
                Product Name
                <input type="text" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>"
                    required class="border p-2 rounded-md">
            </label>
            <label class="flex flex-col">
                Brand
                <input type="text" name="brand" value="<?= htmlspecialchars($product['brand']) ?>"
                    class="border p-2 rounded-md">
            </label>
            <label class="flex flex-col">
                Category
                <input type="text" name="category" value="<?= htmlspecialchars($product['category']) ?>"
                    class="border p-2 rounded-md">
            </label>
            <label class="flex flex-col">
                Ingredients
                <input type="text" name="ingredients" value="<?= htmlspecialchars($product['ingredients']) ?>"
                    class="border p-2 rounded-md">
            </label>
            <label class="flex flex-col">
                Notes
                <textarea name="notes"
                    class="border p-2 rounded-md"><?= htmlspecialchars($product['notes']) ?></textarea>
            </label>
            <div class="flex gap-4">
                <button type="submit"
                    class="bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition">Save
                    Changes</button>
                <a href="product_list.php"
                    class="bg-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-400 transition">Cancel</a>
            </div>
        </form>
    </main>

    <script>
    lucide.createIcons();
    </script>
</body>

</html>