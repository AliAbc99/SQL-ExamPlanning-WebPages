<?php
    // department_head.php
    session_start();
    $servername = "localhost";
    $username = "root";
    $password = "mysql";
    $dbname = "exam_system";

    // Create connection
    $conn = new mysqli($servername, $username, $password, $dbname);

    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    //$emp_id = 2;

    $emp_id = isset($_SESSION['employees_id']) ? $_SESSION['employees_id'] : 1 ;

    $query = "SELECT department_id FROM employees WHERE id = $emp_id";
    $result = $conn->query($query);
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $department_id = $row['department_id'];
        
    } else {
        // Handle case where no department is found for the employee
        echo "No department found for the employee";
    }



    // Fetch exam schedule
    $examQuery = " SELECT course.name, exam.date, exam.exam_start_time, exam.exam_end_time  
                    FROM  exam 
                    JOIN course 
                    ON  exam.course_id = course.id
                    WHERE course.department_id = $department_id
                    ORDER BY  exam.date, exam.exam_start_time; ";
    $examResult = $conn->query($examQuery);

    if (!$examResult) {
        die("Error fetching exam schedule: " . $conn->error);
    }

    $exams = [];
    while ($row = $examResult->fetch_assoc()) {
        $exams[] = $row;
    }

    // Fetch assistants' scores
    $assistantQuery = "SELECT name, emp_score FROM employees WHERE department_id = $department_id AND role = 'Assistant' ";
    $assistantResult = $conn->query($assistantQuery);

    if (!$assistantResult) {
        die("Error fetching assistants' scores: " . $conn->error);
    }

    $assistants = [];
    while ($row = $assistantResult->fetch_assoc()) {
        $assistants[] = $row;
    }

    
    // Calculate total score
    $totalScore = array_sum(array_column($assistants, 'emp_score'));

    // Calculate percentages only if total score is greater than zero
    if ($totalScore > 0) {
        foreach ($assistants as &$assistant) {
            $assistant['percentage'] = round(($assistant['emp_score'] / $totalScore) * 100, 2);
        }
    } else {
        foreach ($assistants as &$assistant) {
            $assistant['percentage'] = 0;
        }
    }
    unset($assistant);

    $conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Department Head - Exam Schedule and Workloads</title>
    <link rel="stylesheet" type="text/css" href="department_head.css">
</head>
<body>
    <h2>Welcome, 
         <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : " :) "; ?> 
    !</h2>

    <h1>Exam Schedule</h1>
    <table>
        <tr>
            <th>Course Name</th>
            <th>Exam Date</th>
            <th>Start Time</th>
            <th>End Time</th>
        </tr>
        <?php foreach ($exams as $exam): ?>
        <tr>
            <td><?= htmlspecialchars($exam['name']) ?></td>
            <td><?= htmlspecialchars($exam['date']) ?></td>
            <td><?= htmlspecialchars($exam['exam_start_time']) ?></td>
            <td><?= htmlspecialchars($exam['exam_end_time']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>

    <h1>Assistants' Workloads</h1>
    <table>
        <tr>
            <th>Assistant Name</th>
            <th>Percentage</th>
        </tr>
        <?php foreach ($assistants as $assistant): ?>
        <tr>
            <td><?= htmlspecialchars($assistant['name']) ?></td>
            <td><?= htmlspecialchars($assistant['percentage']) ?>%</td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
