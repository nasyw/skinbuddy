<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'config/db.php';

$user_id = (int) $_SESSION['user_id'];

// Fetch current user data
$stmt = $mysqli->prepare("SELECT username, email, profile_pic, created_at FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);
    $new_password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
    $new_profile_pic = $user['profile_pic'];

    // Handle image upload
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_pic'];
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed_ext)) {
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $new_filename = uniqid('profile_', true) . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                $new_profile_pic = $new_filename;
            }
        }
    }

    // Update database
    if ($new_password) {
        $update = $mysqli->prepare("UPDATE users SET username=?, email=?, password=?, profile_pic=? WHERE user_id=?");
        $update->bind_param("ssssi", $new_username, $new_email, $new_password, $new_profile_pic, $user_id);
    } else {
        $update = $mysqli->prepare("UPDATE users SET username=?, email=?, profile_pic=? WHERE user_id=?");
        $update->bind_param("sssi", $new_username, $new_email, $new_profile_pic, $user_id);
    }

    if ($update->execute()) {
        $_SESSION['username'] = $new_username;
        header("Location: profile.php?success=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Profile - SkinBuddy</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-br from-green-50 to-emerald-100 min-h-screen flex flex-col items-center font-[Poppins]">

    <!-- Navbar -->
    <?php include 'partials/navbar.php'; ?>

    <div class="mt-24 w-full max-w-xl bg-white rounded-2xl shadow-md p-8">
        <h2 class="text-2xl font-bold text-center text-emerald-700 mb-6">My Profile</h2>

        <?php if (isset($_GET['success'])): ?>
        <p class="bg-green-100 text-green-700 p-3 rounded-md text-center mb-4">
            ✅ Profile updated successfully!
        </p>
        <?php endif; ?>

        <!-- Profile Picture -->
        <div class="flex justify-center mb-6 relative">
            <?php
        $profile_img = 'assets/images/default.png';
        if (!empty($user['profile_pic']) && file_exists(__DIR__ . '/uploads/' . $user['profile_pic'])) {
            $profile_img = 'uploads/' . $user['profile_pic'];
        }
      ?>
            <img id="preview-img" src="<?= htmlspecialchars($profile_img); ?>" alt="Profile Picture"
                class="w-28 h-28 rounded-full border-4 border-emerald-400 object-cover">
        </div>

        <form method="POST" enctype="multipart/form-data" class="space-y-5">
            <div class="flex flex-col items-center">
                <label for="profile_pic"
                    class="cursor-pointer bg-emerald-500 text-white px-4 py-2 rounded-lg hover:bg-emerald-600 transition">
                    Change Photo
                </label>
                <input id="profile_pic" type="file" name="profile_pic" accept="image/*" class="hidden">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']); ?>"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                    required>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email']); ?>"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                    required>
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">New Password (optional)</label>
                <input type="password" name="password" placeholder="Enter new password"
                    class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-emerald-400 focus:outline-none">
            </div>

            <div>
                <label class="block text-gray-600 mb-1 font-medium">Joined Date</label>
                <p class="text-gray-700"><?= date('F j, Y', strtotime($user['created_at'])); ?></p>
            </div>

            <div class="flex justify-between items-center mt-6">
                <a href="dashboard.php" class="text-emerald-600 hover:underline font-medium">← Back to Dashboard</a>
                <button type="submit"
                    class="bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2 rounded-lg font-semibold transition">
                    Save Changes
                </button>
            </div>
        </form>
    </div>

    <script>
    const fileInput = document.getElementById('profile_pic');
    const previewImg = document.getElementById('preview-img');

    fileInput.addEventListener('change', (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = (evt) => previewImg.src = evt.target.result;
            reader.readAsDataURL(file);
        }
    });
    </script>

</body>

</html>