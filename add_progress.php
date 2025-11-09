<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$uploadError = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $date = $_POST['date'];
  $notes = trim($_POST['notes']);
  $reaction = trim($_POST['reaction']);
  $photo_path = null;

  // Handle photo upload
  if (!empty($_FILES['photo']['name'])) {
    $targetDir = "uploads/progress/";
    if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

    $fileName = time() . "_" . basename($_FILES['photo']['name']);
    $targetFile = $targetDir . $fileName;
    $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));

    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($fileType, $allowedTypes)) {
      if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
        $photo_path = $targetFile;
      } else {
        $uploadError = "Failed to upload image. Check folder permissions.";
      }
    } else {
      $uploadError = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
    }
  }

  if (!$uploadError) {
    $stmt = $mysqli->prepare("INSERT INTO progress (user_id, date, photo_path, notes, reaction) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $user_id, $date, $photo_path, $notes, $reaction);

    if ($stmt->execute()) {
      $success = true;
    } else {
      $uploadError = "Database error: " . $mysqli->error;
    }
  }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Add Progress - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
    function previewImage(event) {
        const reader = new FileReader();
        reader.onload = function() {
            const output = document.getElementById('preview');
            output.src = reader.result;
            output.classList.remove('hidden');
        }
        reader.readAsDataURL(event.target.files[0]);
    }
    </script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen flex flex-col items-center font-[Poppins]">

    <!-- Navbar -->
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
        <h2 class="text-2xl font-bold text-center text-emerald-700 mb-6">Add Skin Progress</h2>

        <!-- Alerts -->
        <?php if ($success): ?>
        <p class="bg-green-100 text-green-700 p-3 rounded-md text-center mb-4">
            ✅ Progress added successfully!
        </p>
        <?php elseif ($uploadError): ?>
        <p class="bg-red-100 text-red-700 p-3 rounded-md text-center mb-4">
            ⚠️ <?= htmlspecialchars($uploadError) ?>
        </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <div>
                <label class="block text-gray-600 mb-1 font-medium">Date</label>
                <input type="date" name="date" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Progress Photo</label>
                <input type="file" name="photo" accept="image/*" onchange="previewImage(event)"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                <img id="preview" class="hidden mt-4 w-32 h-32 object-cover rounded-lg shadow-md border border-gray-300"
                    alt="Preview">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Notes</label>
                <textarea name="notes" rows="3"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                    placeholder="Describe your skin condition, routine results, etc."></textarea>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Reaction</label>
                <textarea name="reaction" rows="2"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                    placeholder="E.g., redness reduced, breakout, glowing skin, etc."></textarea>
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="dashboard.php" class="text-emerald-600 hover:underline font-medium">← Back</a>
                <button type="submit"
                    class="bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    Save Progress
                </button>
            </div>
        </form>
    </div>
</body>

</html>