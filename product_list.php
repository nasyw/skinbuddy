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

// Fetch user data
$username = $_SESSION['username'] ?? 'User';
$profile_pic = 'assets/images/default.png';
if ($stmt = $mysqli->prepare("SELECT profile_pic FROM users WHERE user_id = ?")) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc() and !empty($row['profile_pic'])) {
        $file = 'uploads/profile/' . basename($row['profile_pic']);
        if (file_exists($file)) $profile_pic = $file;
    }
    $stmt->close();
}

// Fetch product list
$stmt = $mysqli->prepare("SELECT * FROM products WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$products = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Product List - SkinBuddy</title>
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
                <i data-lucide="package"></i> Your Products
            </h1>
            <a href="add_product.php"
                class="flex items-center gap-2 bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition text-sm font-medium">
                <i data-lucide="plus-circle"></i> Add Product
            </a>
        </div>

        <?php if ($products->num_rows > 0): ?>
        <div class="overflow-x-auto bg-white shadow-md rounded-2xl">
            <table class="min-w-full text-sm text-left text-gray-700">
                <thead class="bg-emerald-500 text-white uppercase text-xs">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Product Name</th>
                        <th class="py-3 px-4">Brand</th>
                        <th class="py-3 px-4">Category</th>
                        <th class="py-3 px-4">Ingredients</th>
                        <th class="py-3 px-4">Notes</th>
                        <th class="py-3 px-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1;
                        while ($p = $products->fetch_assoc()): ?>
                    <tr class="border-b hover:bg-green-50 transition">
                        <td class="py-3 px-4"><?= $no++ ?></td>
                        <td class="py-3 px-4 font-semibold"><?= htmlspecialchars($p['product_name']) ?></td>
                        <td class="py-3 px-4"><?= htmlspecialchars($p['brand']) ?></td>
                        <td class="py-3 px-4"><?= htmlspecialchars($p['category']) ?></td>
                        <td class="py-3 px-4"><?= htmlspecialchars($p['ingredients']) ?></td>
                        <td class="py-3 px-4"><?= htmlspecialchars($p['notes']) ?></td>
                        <td class="py-3 px-4 text-right flex justify-end gap-2">
                            <a href="edit_product.php?id=<?= $p['product_id'] ?>"
                                class="text-blue-500 hover:text-blue-600"><i data-lucide="edit-3"
                                    class="w-5 h-5"></i></a>
                            <a href="delete_product.php?id=<?= $p['product_id'] ?>"
                                onclick="return confirm('Delete this product?')"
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
            <i data-lucide="package-x" class="mx-auto w-12 h-12 text-emerald-400 mb-3"></i>
            <p>No products added yet.</p>
            <a href="add_product.php"
                class="mt-3 inline-block bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition text-sm font-medium">
                <i data-lucide="plus"></i> Add your first product
            </a>
        </div>
        <?php endif; ?>
    </main>

    <script>
    lucide.createIcons();
    </script>
</body>

</html>