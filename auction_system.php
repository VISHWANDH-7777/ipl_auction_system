<?php
include 'connection.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
error_log("Accessed auction_system.php");

$user = $_SESSION['user'] ?? null;
$error = $_SESSION['error'] ?? null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['error'], $_SESSION['success']);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';
    if (empty($username) || empty($password) || !in_array($role, ['admin', 'bidder'])) {
        $error = "Please fill all required fields.";
        error_log("Login error: Invalid input");
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = ?");
        $stmt->bind_param("ss", $username, $role);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                header("Location: dashboard.php");
                exit();
            }
        }
        $error = "Invalid credentials!";
        error_log("Login error: Invalid credentials");
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = $_POST['role'] ?? '';
    $team_id = ($role == 'bidder' && !empty($_POST['team_id'])) ? (int)$_POST['team_id'] : null;
    if (empty($username) || empty($password) || !in_array($role, ['admin', 'bidder'])) {
        $error = "Please fill all required fields.";
        error_log("Registration error: Invalid input");
    } elseif ($role == 'bidder' && !$team_id) {
        $error = "Please select a team.";
        error_log("Registration error: No SAW team selected");
    } else {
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
                $success = "Registration successful! Please login.";
            } else {
                $error = "Registration failed: " . $stmt->error;
                error_log("Registration error: " . $stmt->error);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IPL Auction System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .card {
            background: white;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
            margin-bottom: 20px;
        }
        h2 {
            color: #2c3e50;
        }
        .nav a {
            background: #3498db;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 10px;
        }
        .nav a:hover {
            background: #2980b9;
        }
        input, select {
            padding: 8px;
            margin: 5px 0;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background: #e74c3c;
            color: white;
            padding: 8px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background: #c0392b;
        }
        .error {
            color: #e74c3c;
            margin-bottom: 10px;
        }
        .success {
            color: #2ecc71;
            margin-bottom: 10px;
        }
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 1rem;
            max-width: 500px;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <section id="login" class="card">
            <h2>Login</h2>
            <form method="post">
                <input type="hidden" name="login" value="1">
                <div>
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div>
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <div>
                    <label for="role">Role</label>
                    <select id="role" name="role" required>
                        <option value="">Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="bidder">Bidder</option>
                    </select>
                </div>
                <button type="submit">Login</button>
            </form>
            <p>Don't have an account? <a href="#register">Register</a></p>
        </section>
        <section id="register" class="card" style="display: none;">
            <h2>Register</h2>
            <form method="post">
                <input type="hidden" name="register" value="1">
                <div>
                    <label for="reg_username">Username</label>
                    <input type="text" id="reg_username" name="username" required>
                </div>
                <div>
                    <label for="reg_password">Password</label>
                    <input type="password" id="reg_password" name="password" required>
                </div>
                <div>
                    <label for="reg_role">Role</label>
                    <select id="reg_role" name="role" required>
                        <option value="">Select Role</option>
                        <option value="admin">Admin</option>
                        <option value="bidder">Bidder</option>
                    </select>
                </div>
                <div id="team-selection" style="display: none;">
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
            <p>Already have an account? <a href="#login">Login</a></p>
        </section>
        <div class="modal" id="stats-modal">
            <div class="modal-content">
                <h3>Player Stats</h3>
                <p id="stats-content"></p>
                <button onclick="document.getElementById('stats-modal').style.display='none'">Close</button>
            </div>
        </div>
    </div>
    <script>
        document.querySelectorAll('.nav a, a[href^="#"]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const targetId = link.getAttribute('href').substring(1);
                document.querySelectorAll('section').forEach(section => {
                    section.style.display = section.id === targetId ? 'block' : 'none';
                });
            });
        });
        document.getElementById('reg_role')?.addEventListener('change', function() {
            document.getElementById('team-selection').style.display = this.value === 'bidder' ? 'block' : 'none';
            document.getElementById('team_id').required = this.value === 'bidder';
        });
        document.querySelectorAll('.player-stats').forEach(link => {
            link.addEventListener('click', async (e) => {
                e.preventDefault();
                const playerId = link.dataset.id;
                const res = await fetch(`get_player_stats.php?player_id=${playerId}`);
                const data = await res.json();
                document.getElementById('stats-content').textContent = data.stats || 'No stats available';
                document.getElementById('stats-modal').style.display = 'flex';
            });
        });
    </script>
</body>
</html>