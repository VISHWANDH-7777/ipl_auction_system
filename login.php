<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed login.php");

if (isset($_SESSION['user'])) {
    header("Location: dashboard.php");
    exit();
}

$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';

    if (empty($username) || empty($password) || !in_array($role, ['admin', 'bidder'])) {
        $error = "Please fill all required fields.";
        error_log("Login error: Invalid input");
    } else {
        try {
            $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
            $stmt->bind_param("ss", $username, $role);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows == 0) {
                $error = "Invalid username or role.";
                error_log("Login error: No user found for $username, role $role");
            } else {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user'] = $user;
                    error_log("Login successful for $username");
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $error = "Invalid password.";
                    error_log("Login error: Invalid password for $username");
                }
            }
        } catch (Exception $e) {
            $error = "Login failed: " . $e->getMessage();
            error_log("Login error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Auction - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 font-sans">
    <div class="container mx-auto p-6 max-w-md">
        <div class="bg-white p-6 rounded-xl shadow-lg">
            <h1 class="text-2xl font-semibold text-center mb-4">IPL Auction Login</h1>
            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="bg-green-100 text-green-700 p-3 rounded mb-4"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <form method="post" class="space-y-4">
                <div>
                    <label for="username" class="block text-sm font-medium">Username</label>
                    <input type="text" id="username" name="username" class="w-full p-2 border rounded" required>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium">Password</label>
                    <input type="password" id="password" name="password" class="w-full p-2 border rounded" required>
                </div>
                <div>
                    <label for="role" class="block text-sm font-medium">Role</label>
                    <select id="role" name="role" class="w-full p-2 border rounded" required>
                        <option value="">Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="bidder">Bidder</option>
                    </select>
                </div>
                <button type="submit" class="w-full bg-red-600 text-white py-2 rounded hover:bg-red-700">Login</button>
            </form>
            <p class="text-center mt-4">Don't have an account? <a href="register.php" class="text-blue-600 hover:underline">Register here</a></p>
        </div>
    </div>
</body>
</html>