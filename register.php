<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed register.php");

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
    $team_id = ($role == 'bidder' && !empty($_POST['team_id'])) ? (int)$_POST['team_id'] : null;

    if (empty($username) || empty($password) || !in_array($role, ['admin', 'bidder'])) {
        $error = "Please fill all required fields.";
        error_log("Registration error: Invalid input");
    } elseif ($role == 'bidder' && !$team_id) {
        $error = "Please select a team for bidder role.";
        error_log("Registration error: No team selected");
    } else {
        try {
            $stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $error = "Username already exists.";
                error_log("Registration error: Username $username exists");
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, role, team_id) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sssi", $username, $password_hash, $role, $team_id);
                if ($stmt->execute()) {
                    $_SESSION['success'] = "Registration successful! Please login.";
                    header("Location: login.php");
                    exit();
                } else {
                    $error = "Registration failed: " . $stmt->error;
                    error_log("Registration error: " . $stmt->error);
                }
            }
        } catch (Exception $e) {
            $error = "Registration failed: " . $e->getMessage();
            error_log("Registration error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Auction - Register</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        @layer base, animations, responsive {
            @layer base {
                :root {
                    --primary-bg: linear-gradient(135deg, hsl(230, 80%, 20%), hsl(260, 80%, 30%), hsl(0, 80%, 30%));
                    --card-bg: rgba(255, 255, 255, 0.1);
                    --card-border: rgba(255, 255, 255, 0.15);
                    --text-primary: hsl(0, 0%, 100%);
                    --text-secondary: hsl(220, 13%, 91%);
                    --btn-gradient: linear-gradient(90deg, hsl(0, 76%, 71%), hsl(0, 84%, 60%));
                    --btn-gradient-hover: linear-gradient(90deg, hsl(0, 84%, 60%), hsl(0, 76%, 71%));
                    --shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
                    --spacing-sm: 0.5rem;
                    --spacing-md: 1rem;
                    --spacing-lg: clamp(1rem, 3vw, 2rem);
                    --error-color: hsl(0, 77%, 50%);
                    color-scheme: light dark;
                }
                body {
                    background: var(--primary-bg);
                    min-height: 100vh;
                    font-family: 'Roboto', sans-serif;
                    color: var(--text-primary);
                    margin: 0;
                    display: flex;
                    flex-direction: column;
                    overscroll-behavior: none;
                    font-variation-settings: 'wght' 400;
                }
                .container {
                    flex: 1;
                    max-width: 600px;
                    margin: var(--spacing-lg) auto;
                    padding: var(--spacing-lg);
                    background: var(--card-bg);
                    backdrop-filter: blur(12px);
                    border-radius: 16px;
                    border: 1px solid var(--card-border);
                    box-shadow: var(--shadow);
                    will-change: transform, opacity, clip-path;
                    animation: pulse-reveal 2s cubic-bezier(0.68, -0.55, 0.27, 1.55) forwards;
                    content-visibility: auto;
                }
                h1 {
                    font-size: clamp(1.5rem, 4vw, 2rem);
                    font-weight: 700;
                    margin: 0 0 var(--spacing-md);
                    position: relative;
                    overflow: hidden;
                    display: inline-block;
                    text-align: center;
                    animation: typewriter 2s steps(14) forwards;
                }
                .form-group {
                    margin-bottom: var(--spacing-md);
                    & label {
                        display: block;
                        margin-bottom: var(--spacing-sm);
                        font-weight: 500;
                        color: var(--text-secondary);
                    }
                    & input,
                    & select {
                        width: 100%;
                        padding: var(--spacing-sm);
                        border: 1px solid var(--card-border);
                        border-radius: 8px;
                        background: rgba(255, 255, 255, 0.05);
                        color: var(--text-primary);
                        font-size: 1rem;
                        transition: border-color 0.3s ease, box-shadow 0.3s ease;
                        &:focus {
                            border-color: hsl(0, 76%, 71%);
                            box-shadow: 0 0 5px rgba(248, 113, 113, 0.5);
                            outline: none;
                        }
                        &:focus-visible {
                            outline: 2px solid hsl(0, 76%, 71%);
                            outline-offset: 2px;
                        }
                    }
                    & select {
                        appearance: none;
                        background-image: url('data:image/svg+xml;utf8,<svg fill="white" height="24" viewBox="0 0 24 24" width="24" xmlns="http://www.w3.org/2000/svg"><path d="M7 10l5 5 5-5z"/></svg>');
                        background-repeat: no-repeat;
                        background-position: right var(--spacing-sm) center;
                        padding-right: calc(var(--spacing-sm) * 3);
                    }
                }
                button {
                    background: var(--btn-gradient);
                    border-radius: 24px;
                    padding: var(--spacing-sm) var(--spacing-md);
                    font-weight: 500;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                    color: var(--text-primary);
                    border: none;
                    cursor: pointer;
                    transition: transform 0.2s ease;
                    position: relative;
                    overflow: hidden;
                    will-change: transform;
                    width: 100%;
                    text-align: center;
                    &::before {
                        content: '';
                        position: absolute;
                        top: 0;
                        left: 0;
                        width: 0;
                        height: 100%;
                        background: var(--btn-gradient-hover);
                        transition: width 0.5s ease;
                    }
                    &:hover::before {
                        width: 100%;
                    }
                    &:hover {
                        transform: scale(1.05);
                    }
                    &:focus {
                        outline: 2px solid hsl(0, 76%, 71%);
                        outline-offset: 2px;
                    }
                }
                .error {
                    color: var(--error-color);
                    margin-bottom: var(--spacing-md);
                    text-align: center;
                    font-size: 0.875rem;
                }
                p {
                    text-align: center;
                    margin-top: var(--spacing-md);
                    color: var(--text-secondary);
                    & a {
                        color: hsl(0, 76%, 71%);
                        text-decoration: none;
                        transition: color 0.3s ease;
                        &:hover {
                            color: hsl(0, 76%, 81%);
                        }
                        &:focus {
                            outline: 2px solid hsl(0, 76%, 71%);
                            outline-offset: 2px;
                        }
                    }
                }
            }
            @layer animations {
                @keyframes typewriter {
                    0% { width: 0; }
                    100% { width: 100%; }
                }
                @keyframes pulse-reveal {
                    0% { transform: scale(0.9) rotate(0deg); opacity: 0; clip-path: circle(0% at 50% 50%); }
                    25% { transform: scale(1.05) rotate(2deg); opacity: 0.6; clip-path: circle(25% at 50% 50%); }
                    50% { transform: scale(0.95) rotate(-2deg); opacity: 0.8; clip-path: circle(50% at 50% 50%); }
                    75% { transform: scale(1.02) rotate(1deg); opacity: 0.9; clip-path: circle(75% at 50% 50%); }
                    100% { transform: scale(1) rotate(0deg); opacity: 1; clip-path: circle(100% at 50% 50%); }
                }
            }
            @layer responsive {
                @media (prefers-reduced-motion: reduce) {
                    .container, h1, button::before {
                        animation: none !important;
                        transition: none !important;
                    }
                }
                @media (prefers-color-scheme: dark) {
                    :root {
                        --primary-bg: linear-gradient(135deg, hsl(230, 80%, 10%), hsl(260, 80%, 20%), hsl(0, 80%, 20%));
                        --card-bg: rgba(255, 255, 255, 0.05);
                        --text-primary: hsl(0, 0%, 95%);
                        --text-secondary: hsl(220, 13%, 81%);
                    }
                }
                @media (max-width: 768px) {
                    .container {
                        margin: var(--spacing-md) auto;
                        padding: var(--spacing-md);
                    }
                    h1 {
                        font-size: clamp(1.25rem, 3vw, 1.5rem);
                    }
                    .form-group {
                        & input, & select {
                            font-size: 0.875rem;
                        }
                    }
                    button {
                        padding: var(--spacing-sm);
                        font-size: 0.875rem;
                    }
                }
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>IPL Auction Register</h1>
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" required>
                    <option value="">Select Role</option>
                    <option value="admin">Admin</option>
                    <option value="bidder">Bidder</option>
                </select>
            </div>
            <div class="form-group" id="team-selection" style="display: none;">
                <label for="team_id">Team</label>
                <select id="team_id" name="team_id">
                    <?php
                    $stmt = $conn->prepare("SELECT * FROM teams ORDER BY name");
                    $stmt->execute();
                    $teams = $stmt->get_result();
                    while ($team = $teams->fetch_assoc()):
                    ?>
                        <option value="<?php echo $team['team_id']; ?>"><?php echo htmlspecialchars($team['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit">Register</button>
        </form>
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
    <script>
        document.getElementById('role').addEventListener('change', function() {
            document.getElementById('team-selection').style.display = this.value === 'bidder' ? 'block' : 'none';
            document.getElementById('team_id').required = this.value === 'bidder';
        });
    </script>
</body>
</html>