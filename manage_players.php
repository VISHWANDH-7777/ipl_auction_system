<?php
session_start();
if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header("Location: dashboard.php");
    exit();
}
include 'config.php';

if (isset($_POST['add_player'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $base_price = mysqli_real_escape_string($conn, $_POST['base_price']);
    $query = "INSERT INTO players (name, base_price) VALUES ('$name', '$base_price')";
    $conn->query($query);
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM players WHERE player_id = $id");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Players</title>
</head>
<body>
    <h2>Manage Players</h2>
    <form method="post">
        <label>Name:</label><br>
        <input type="text" name="name" required><br>
        <label>Base Price:</label><br>
        <input type="number" name="base_price" step="0.01" required><br>
        <input type="submit" name="add_player" value="Add Player">
    </form>
    <table border="1">
        <tr><th>ID</th><th>Name</th><th>Base Price</th><th>Action</th></tr>
        <?php
        $result = $conn->query("SELECT * FROM players");
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['player_id']}</td><td>{$row['name']}</td><td>{$row['base_price']}</td><td><a href='?delete={$row['player_id']}'>Delete</a></td></tr>";
        }
        $conn->close();
        ?>
    </table>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</body>
</html>