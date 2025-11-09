<?php
session_start();
require_once 'config/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$progress_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch existing progress entry
$stmt = $mysqli->prepare("SELECT * FROM progress WHERE progress_id = ? AND user_id = ?");
$stmt->bind_param("ii", $progress_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$progress = $result->fetch_assoc();

if (!$progress) {
    die("Progress entry not found or unauthorized access.");
}

$uploadError = '';
$success = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'];
    $notes = trim($_POST['notes']);
    $reaction = trim($_POST['reaction']);
    $photo_path = $progress['photo_path']; // keep old photo if not replaced

    // Handle new photo upload
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "uploads/progress/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = time() . "_" . basename($_FILES['photo']['name']);
        $targetFile = $targetDir . $fileName;
        $fileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($fileType, $allowedTypes)) {
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
                // Delete old image if exists
                if (!empty($progress['photo_path']) && file_exists($progress['photo_path'])) {
                    unlink($progress['photo_path']);
                }
                $photo_path = $targetFile;
            } else {
                $uploadError = "Failed to upload image. Check folder permissions.";
            }
        } else {
            $uploadError = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.";
        }
    }

    if (!$uploadError) {
        $update = $mysqli->prepare("UPDATE progress SET date=?, photo_path=?, notes=?, reaction=? WHERE progress_id=? AND user_id=?");
        $update->bind_param("ssssii", $date, $photo_path, $notes, $reaction, $progress_id, $user_id);
        if ($update->execute()) {
            $success = true;
            // Refresh data after update
            $stmt = $mysqli->prepare("SELECT * FROM progress WHERE progress_id = ? AND user_id = ?");
            $stmt->bind_param("ii", $progress_id, $user_id);
            $stmt->execute();
            $progress = $stmt->get_result()->fetch_assoc();
        } else {
            $uploadError = "Database update failed: " . $mysqli->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Progress - SkinBuddy</title>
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

    <!-- Edit Progress Form -->
    <div class="mt-24 w-full max-w-xl bg-white rounded-2xl shadow-md p-8">
        <h2 class="text-2xl font-bold text-center text-emerald-700 mb-6">Edit Skin Progress</h2>

        <!-- Alerts -->
        <?php if ($success): ?>
        <p class="bg-green-100 text-green-700 p-3 rounded-md text-center mb-4">
            ✅ Progress updated successfully!
        </p>
        <?php elseif ($uploadError): ?>
        <p class="bg-red-100 text-red-700 p-3 rounded-md text-center mb-4">
            ⚠️ <?= htmlspecialchars($uploadError) ?>
        </p>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <div>
                <label class="block text-gray-600 mb-1 font-medium">Date</label>
                <input type="date" name="date" value="<?= htmlspecialchars($progress['date']); ?>" required
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Current Photo</label>
                <?php if (!empty($progress['photo_path'])): ?>
                <img src="<?= htmlspecialchars($progress['photo_path']); ?>"
                    class="mt-2 w-32 h-32 object-cover rounded-lg shadow-md border border-gray-300" alt="Current Photo">
                <?php else: ?>
                <p class="text-gray-500 text-sm mt-2">No photo uploaded yet.</p>
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Upload New Photo (optional)</label>
                <input type="file" name="photo" accept="image/*" onchange="previewImage(event)"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
                <img id="preview" class="hidden mt-4 w-32 h-32 object-cover rounded-lg shadow-md border border-gray-300"
                    alt="Preview">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Notes</label>
                <textarea name="notes" rows="3"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                    placeholder="Describe your skin progress..."><?= htmlspecialchars($progress['notes']); ?></textarea>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Reaction</label>
                <textarea name="reaction" rows="2"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                    placeholder="E.g., less redness, glowing skin, etc."><?= htmlspecialchars($progress['reaction']); ?></textarea>
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="progress_tracker.php" class="text-emerald-600 hover:underline font-medium">← Back</a>
                <button type="submit"
                    class="bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</body>

</html>