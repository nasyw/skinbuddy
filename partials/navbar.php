<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/db.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$username = $_SESSION['username'] ?? 'User';
$display_name = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

// Default profile image
$profile_pic = '../assets/images/default.png';

// Fetch profile picture
if ($user_id > 0) {
    if ($stmt = $mysqli->prepare("SELECT profile_pic FROM users WHERE user_id = ? LIMIT 1")) {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row = $res->fetch_assoc()) {
            if (!empty($row['profile_pic'])) {
                $file = 'uploads/' . basename($row['profile_pic']);
                if (file_exists($file)) $profile_pic = $file;
            }
        }
        $stmt->close();
    }
}
?>

<nav
    class="bg-white shadow-md w-full flex justify-between items-center px-6 py-3 fixed top-0 z-50 border-b border-gray-100">
    <!-- Left: Logo -->
    <div class="flex items-center gap-3">
        <a href="dashboard.php" class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-full bg-emerald-100 flex items-center justify-center text-2xl">🌿</div>
            <span class="text-2xl font-semibold text-emerald-600">SkinBuddy</span>
        </a>
    </div>

    <!-- Center: Navigation Links -->
    <div id="navLinks"
        class="hidden md:flex items-center gap-6 text-gray-700 font-medium transition-all duration-300 ease-in-out">
        <a href="dashboard.php" class="flex items-center gap-1 hover:text-emerald-600 transition">
            <i data-lucide="home" class="w-4 h-4"></i> Dashboard
        </a>
        <a href="routine_list.php" class="flex items-center gap-1 hover:text-emerald-600 transition">
            <i data-lucide="calendar-days" class="w-4 h-4"></i> Routines
        </a>
        <a href="product_list.php" class="flex items-center gap-1 hover:text-emerald-600 transition">
            <i data-lucide="package" class="w-4 h-4"></i> Products
        </a>
        <a href="progress_tracker.php" class="flex items-center gap-1 hover:text-emerald-600 transition">
            <i data-lucide="image" class="w-4 h-4"></i> Progress
        </a>
    </div>

    <!-- Right: User info -->
    <div class="flex items-center gap-3">
        <div class="hidden md:block text-gray-700 text-sm">
            Hi, <b><?= $display_name ?></b>
        </div>
        <div class="w-10 h-10 rounded-full overflow-hidden border border-gray-200">
            <img src="<?= htmlspecialchars($profile_pic) ?>" alt="profile" class="object-cover w-full h-full">
        </div>

        <!-- Profile -->
        <a href="profile.php"
            class="bg-white text-emerald-600 border border-emerald-400 px-3 py-2 rounded-lg hover:bg-emerald-50 transition flex items-center gap-1 text-sm">
            <i data-lucide="user" class="w-4 h-4"></i> Profile
        </a>

        <!-- Logout -->
        <a href="logout.php"
            class="bg-emerald-500 text-white px-3 py-2 rounded-lg hover:bg-emerald-600 transition flex items-center gap-1 text-sm">
            <i data-lucide="log-out" class="w-4 h-4"></i> Logout
        </a>

        <!-- Mobile Menu Button -->
        <button id="menuBtn" class="md:hidden text-emerald-600 focus:outline-none ml-2">
            <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
    </div>

    <script src="https://unpkg.com/lucide@latest"></script>
    <script>
    lucide.createIcons();

    // Mobile navbar toggle
    document.getElementById('menuBtn')?.addEventListener('click', () => {
        const navLinks = document.getElementById('navLinks');
        navLinks.classList.toggle('hidden');
        navLinks.classList.toggle('flex');
        navLinks.classList.toggle('flex-col');
        navLinks.classList.toggle('absolute');
        navLinks.classList.toggle('top-16');
        navLinks.classList.toggle('left-0');
        navLinks.classList.toggle('bg-white');
        navLinks.classList.toggle('w-full');
        navLinks.classList.toggle('p-4');
        navLinks.classList.toggle('border-t');
    });
    </script>
</nav>