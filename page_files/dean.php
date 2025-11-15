<?php
// dean.php
session_start();
include 'conn.php';

//$emp_id = 1;

$emp_id = isset($_SESSION['employees_id']) ? $_SESSION['employees_id'] : 1 ;

$facultyQuery = "SELECT faculty_id FROM employees WHERE id = $emp_id ";
$facultyResult = $conn->query($facultyQuery);

if ($facultyResult->num_rows > 0) {
    $row = $facultyResult->fetch_assoc();
    $faculty_id = $row['faculty_id'];
} else {
    // Handle case where no department is found for the employee
    echo "<option value=''>No faculty found for the employee</option>";
}

// Fetch departments
$departmentQuery = "SELECT id, name FROM department WHERE faculty_id = $faculty_id ";
$departmentResult = $conn->query($departmentQuery);

if (!$departmentResult) {
    die("Error fetching departments: " . $conn->error);
}

$departments = [];
while ($row = $departmentResult->fetch_assoc()) {
    $departments[] = $row;
}

// Fetch exams for the selected department
$selectedDepartment = isset($_GET['department']) ? $_GET['department'] : null;
$exams = [];

if ($selectedDepartment) {
    $examQuery = "SELECT course.name, exam.date, exam_start_time, exam_end_time 
                    FROM exam JOIN course ON exam.course_id = course.id 
                    WHERE course.department_id = ? 
                    ORDER BY exam.date, exam_start_time;" ;

    $stmt = $conn->prepare($examQuery);
    $stmt->bind_param("i", $selectedDepartment);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $exams[] = $row;
    }
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dean - Exam Schedule</title>
    <link rel="stylesheet" type="text/css" href="dean.css">
</head>
<body>
    <h2>Welcome, <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : " :) "; ?>!</h2>

    <h1>Exam Schedule by Department</h1>

    <form method="GET" action="dean.php">
        <label for="department">Select Department:</label>
        <select name="department" id="department" onchange="this.form.submit()">
            <option value="">--Select Department--</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= htmlspecialchars($department['id']) ?>" <?= $selectedDepartment == $department['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($department['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($selectedDepartment && $exams): ?>
        <h2>Exam Schedule</h2>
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
    <?php elseif ($selectedDepartment): ?>
        <p>No exams scheduled for this department.</p>
    <?php endif; ?>
</body>
</html>
