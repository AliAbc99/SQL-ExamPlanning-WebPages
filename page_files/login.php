<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <link rel="stylesheet" type="text/css" href="styles.css">
</head>
<body>
    <div class="login-container">
        <h2>Login Page</h2>
        <form action="login.php" method="post">
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required><br><br>
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required><br><br>
            <input type="submit" value="Login">
        </form>
        <p><a href="forgot_password.php">Forgot password?</a></p>
        <?php
        session_start();

        $servername = "localhost";
        $username = "root"; // Change this to your MySQL username
        $password = "mysql"; // Change this to your MySQL password
        $dbname = "exam_system";

        // Create connection
        $conn = new mysqli($servername, $username, $password, $dbname);

        // Check connection
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $user = $_POST['username'];
            $pass = $_POST['password'];

            $sql = "SELECT * FROM employees WHERE username = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $user);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();
                // Compare password directly from the database
                if ($pass === $row['password']) {
                    $_SESSION['username'] = $row['name'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['employees_id'] = $row['id'];
                    // Redirect to different pages based on user role
                    if ($row['role'] === 'Assistant') {
                        header("Location: assistant.php");
                    } elseif ($row['role'] === 'Secretary') {
                        header("Location: secretary.php");
                    } elseif ($row['role'] === 'Head of Department') {
                        header("Location: department_head.php");
                    } elseif ($row['role'] === 'Head of Secretary') {
                        header("Location: head_of_secretary.php");
                    } elseif ($row['role'] === 'Dean') {
                        header("Location: dean.php");
                    } else {
                        // Handle other roles or unexpected cases
                        // You can redirect to a default page or display an error message
                    }
                    exit();
                } else {
                    echo "<p class='error'>Invalid password.</p>";
                }
            } else {
                echo "<p class='error'>No user found with that username.</p>";
            }
        }

        $conn->close();
        ?>
    </div>
</body>
</html>
