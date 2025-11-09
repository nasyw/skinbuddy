<?php
session_start();
require_once "config/db.php";

// Ensure user logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle delete
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $mysqli->prepare("DELETE FROM progress WHERE progress_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $delete_id, $user_id);
    $stmt->execute();
    header("Location: progress_tracker.php?deleted=1");
    exit();
}

// Fetch progress data
$stmt = $mysqli->prepare("SELECT * FROM progress WHERE user_id = ? ORDER BY date DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$progress_entries = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Progress Tracker - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
    function confirmDelete(id) {
        if (confirm("Are you sure you want to delete this progress?")) {
            window.location.href = "progress_tracker.php?delete=" + id;
        }
    }
    </script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen flex flex-col items-center font-[Poppins]">

    <!-- Navbar -->
    <?php include 'partials/navbar.php'; ?>

    <!-- Content -->
    <div class="mt-24 w-full max-w-6xl bg-white rounded-2xl shadow-md p-8">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-emerald-700">📸 My Skin Progress</h2>
            <a href="add_progress.php"
                class="bg-emerald-500 hover:bg-emerald-600 text-white px-5 py-2 rounded-lg font-medium shadow-md flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24"
                    stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Add New
            </a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
        <p class="bg-red-100 text-red-700 p-3 rounded-md text-center mb-4">
            🗑️ Progress deleted successfully.
        </p>
        <?php endif; ?>

        <?php if (empty($progress_entries)) : ?>
        <div class="bg-green-50 border border-emerald-200 rounded-xl p-8 text-center">
            <p class="text-gray-600 text-lg">No progress added yet 🌱<br>Start tracking your skincare journey today!</p>
        </div>
        <?php else : ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($progress_entries as $entry) : ?>
            <div
                class="bg-white rounded-2xl border border-gray-100 shadow-md overflow-hidden hover:shadow-lg transition relative group">
                <?php if (!empty($entry['photo_path'])): ?>
                <img src="<?= htmlspecialchars($entry['photo_path']); ?>" alt="Progress Photo"
                    class="w-full h-64 object-cover">
                <?php else: ?>
                <div class="w-full h-64 flex items-center justify-center bg-gray-100 text-gray-400">
                    No Image
                </div>
                <?php endif; ?>

                <div class="p-4">
                    <p class="text-sm text-gray-500 mb-2">📅 <?= htmlspecialchars($entry['date']); ?></p>
                    <p class="text-gray-700"><strong>Reaction:</strong>
                        <?= htmlspecialchars($entry['reaction'] ?: 'N/A'); ?></p>
                    <p class="text-gray-600 mt-1 text-sm"><strong>Notes:</strong><br>
                        <?= nl2br(htmlspecialchars($entry['notes'] ?: '-')); ?></p>
                </div>

                <!-- Action buttons (hover top-right corner) -->
                <div
                    class="absolute top-3 right-3 flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                    <!-- Edit -->
                    <a href="edit_progress.php?id=<?= $entry['progress_id']; ?>"
                        class="bg-blue-500 hover:bg-blue-600 text-white p-2 rounded-full shadow-md transition"
                        title="Edit">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M16.862 4.487l1.651 1.651a2.121 2.121 0 010 3.001L8.999 18.652H5v-3.999l9.514-9.514a2.121 2.121 0 013.001 0z" />
                        </svg>
                    </a>

                    <!-- Delete -->
                    <button onclick="confirmDelete(<?= $entry['progress_id']; ?>)"
                        class="bg-red-500 hover:bg-red-600 text-white p-2 rounded-full shadow-md transition"
                        title="Delete">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5-3h4m-4 0a1 1 0 00-1 1v1h6V5a1 1 0 00-1-1m-4 0h4" />
                        </svg>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</body>

</html>