<?php
session_start();
require '../db.php'; // Ensure your PDO connection is in this file

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];

    try {
        // Fetch user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Check if account is blocked
            if ($user['status'] === 'blocked') {
                $error = "Your account has been blocked. Please contact support.";
            } else {
                // Verify Password
                // Note: password_verify handles BCRYPT. 
                // For your manual 'a' password, we check directly if it's not a hash.
                $isValid = false;
                if ($password === $user['password_hash'] || password_verify($password, $user['password_hash'])) {
                    $isValid = true;
                }

                if ($isValid) {
                    // Set Session Data
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];

                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        header("Location: admin/admin.php");
                    } elseif ($user['role'] === 'donor') {
                        header("Location: ./donar/donor-dashboard.php");
                    } else {
                        header("Location: ./receipent/recipient-dashboard.php");
                    }
                    exit();
                } else {
                    $error = "Invalid email or password.";
                }
            }
        } else {
            $error = "No account found with that email.";
        }
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Orion - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-red-50 via-white to-pink-50 flex items-center justify-center p-4">
    <div class="max-w-md w-full">
        <div class="bg-white rounded-2xl shadow-xl p-8 md:p-10">
            <div class="flex justify-center mb-6">
                <div class="flex items-center space-x-3">
                    <div class="bg-gradient-to-r from-red-500 to-pink-600 p-2.5 rounded-lg shadow-md">
                        <i data-lucide="droplet" class="text-white w-7 h-7"></i>
                    </div>
                    <span class="text-3xl text-red-600 font-bold tracking-tight">Orion</span>
                </div>
            </div>

            <h2 class="text-2xl font-semibold text-center text-gray-800 mb-8">Welcome Back</h2>

            <?php if ($error): ?>
                <div class="mb-6 p-3 bg-red-100 border-l-4 border-red-500 text-red-700 text-sm">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form id="loginForm" method="POST" action="login.php" class="space-y-6">
                <div>
                    <label class="block text-gray-700 mb-2 font-medium">Email Address</label>
                    <div class="relative group">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-500 transition-colors">
                            <i data-lucide="mail" class="w-5 h-5"></i>
                        </div>
                        <input
                            type="email"
                            name="email"
                            required
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none transition-all placeholder:text-gray-300"
                            placeholder="you@example.com"
                        />
                    </div>
                </div>

                <div>
                    <div class="flex justify-between mb-2">
                        <label class="block text-gray-700 font-medium">Password</label>
                        <a href="#" class="text-sm text-red-600 hover:underline">Forgot?</a>
                    </div>
                    <div class="relative group">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 group-focus-within:text-red-500 transition-colors">
                            <i data-lucide="lock" class="w-5 h-5"></i>
                        </div>
                        <input
                            type="password"
                            name="password"
                            required
                            class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl focus:ring-2 focus:ring-red-500/20 focus:border-red-500 outline-none transition-all placeholder:text-gray-300"
                            placeholder="••••••••"
                        />
                    </div>
                </div>

                <button
                    type="submit"
                    id="submitBtn"
                    class="w-full py-3.5 bg-red-500 text-white font-bold rounded-xl hover:bg-red-600 transition-all shadow-lg shadow-red-200 active:scale-[0.98] mt-2 flex justify-center items-center"
                >
                    <span id="btnText">Sign In</span>
                </button>
            </form>

            <div class="mt-8 space-y-4 text-center">
                <p class="text-gray-600">
                    Don't have an account?
                    <a href="register.php" class="text-red-600 font-semibold hover:underline">Sign up</a>
                </p>
                <a href="../index.html" class="block text-sm text-gray-400 hover:text-gray-600 transition-colors flex items-center justify-center gap-1">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i>
                    Back to Home
                </a>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        // Loading state on form submission
        const loginForm = document.getElementById('loginForm');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');

        loginForm.addEventListener('submit', () => {
            btnText.innerText = "Authenticating...";
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70', 'cursor-not-allowed');
        });
    </script>
</body>
</html>