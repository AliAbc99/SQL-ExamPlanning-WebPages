<?php
session_start();

include 'conn.php';

// Initialize employee ID
$emp_id = isset($_SESSION['employees_id']) ? $_SESSION['employees_id'] : 1;

// Fetch faculty ID based on employee ID
$facultyQuery = "SELECT faculty_id FROM employees WHERE id = $emp_id";
$facultyResult = $conn->query($facultyQuery);

if ($facultyResult->num_rows > 0) {
    $row = $facultyResult->fetch_assoc();
    $faculty_id = $row['faculty_id'];
} else {
    echo "<option value=''>No faculty found for the employee</option>";
}

// Fetch departments
$departmentQuery = "SELECT id, name FROM department WHERE faculty_id = $faculty_id";
$departmentResult = $conn->query($departmentQuery);

if (!$departmentResult) {
    die("Error fetching departments: " . $conn->error);
}

$departments = [];
while ($row = $departmentResult->fetch_assoc()) {
    $departments[] = $row;
}

// Persist selected department ID across form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['department'])) {
        $selected_department_id = $_POST['department'];
        $_SESSION['selected_department_id'] = $selected_department_id;
    } else {
        $selected_department_id = isset($_SESSION['selected_department_id']) ? $_SESSION['selected_department_id'] : null;
    }
} else {
    $selected_department_id = isset($_SESSION['selected_department_id']) ? $_SESSION['selected_department_id'] : null;
}

// Check if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Identify which form was submitted
    if (isset($_POST['add_course'])) {
        // Handle the Add Course form
        $course_name = $_POST['course_name'];            

        // Validate and sanitize the input
        $course_name = trim($course_name);
        $course_name = stripslashes($course_name);
        $course_name = htmlspecialchars($course_name);

        if ($selected_department_id != NULL) {
            // Insert the new course into the courses table
            $stmt = $conn->prepare("INSERT INTO course (department_id, name) VALUES (?, ?)");
            $stmt->bind_param("is", $selected_department_id, $course_name);

            if ($stmt->execute()) {
                echo "New course added successfully";
            } else {
                echo "Error: " . $stmt->error;
            }

            $stmt->close();
            $conn->close();
        } else {
            echo "Please select department first";
        }
        unset($_POST['add_course']);
    } elseif (isset($_POST['add_schedule'])) {
        // Handle Add Schedule form
        $course_id = $_POST['course_id'];
        $day = $_POST['day'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];

        // Convert time format to HH:MM:SS
        $start_time = date("H:i:s", strtotime($start_time));
        $end_time = date("H:i:s", strtotime($end_time));

        // Insert data into course_schedule table
        $insert_query = "INSERT INTO course_schedule (course_id, day_of_week, start_time, end_time) VALUES ('$course_id', '$day', '$start_time', '$end_time')";
        if ($conn->query($insert_query) === TRUE) {
            echo "New schedule added successfully";
        } else {
            echo "Error: " . $insert_query . "<br>" . $conn->error;
        }
        unset($_POST['add_schedule']);
    } elseif (isset($_POST['add_exam'])) {
        // Handle Add Exam form
        $course_id = $_POST['course_id'];
        $exam_date = $_POST['exam_date'];
        $exam_start_time = $_POST['exam_start_time'];
        $exam_end_time = $_POST['exam_end_time'];
        $num_of_assistant = $_POST['num_assistant'];

        // Get the day of the week from the exam date
        $date = new DateTime($exam_date);
        $day_of_week = $date->format('l');

        $stmt = $conn->prepare("SELECT department_id FROM course WHERE id = ?");
        $stmt->bind_param("i", $course_id);
        $stmt->execute();
        $stmt->bind_result($course_department_id);
        $stmt->fetch();
        $stmt->close();

        $query = "SELECT id, emp_score FROM employees WHERE role = 'Assistant' AND department_id = $course_department_id ORDER BY emp_score ASC";
        $result = $conn->query($query);

        if ($result === false) {
            echo "Error executing query: " . $conn->error;
            exit;
        }

        $selected_assistants = [];
        $counter = 0;
        while ($row = $result->fetch_assoc()) {
            $assistant_emp_id = $row['id'];
            $intersecting_course_query = "SELECT ac.course_id 
                                          FROM assistant_course ac 
                                          INNER JOIN course_schedule cs ON ac.course_id = cs.course_id 
                                          WHERE ac.emp_id = $assistant_emp_id 
                                          AND cs.day_of_week = '$day_of_week' 
                                          AND ((cs.start_time BETWEEN '$exam_start_time' AND '$exam_end_time') 
                                          OR (cs.end_time BETWEEN '$exam_start_time' AND '$exam_end_time'))";

            $intersecting_course_result = mysqli_query($conn, $intersecting_course_query);

            if (mysqli_num_rows($intersecting_course_result) == 0) {
                $selected_assistants[] = $assistant_emp_id;
                $counter++;
                if ($counter == $num_of_assistant) {
                    break;
                }
            }
        }

        if ($counter != $num_of_assistant) {
            echo "Not enough assistant";
            
        }
        else{
            $stmt = $conn->prepare("INSERT INTO exam (course_id, date, exam_start_time, exam_end_time, number_of_assistants) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $course_id, $exam_date, $exam_start_time, $exam_end_time, $num_of_assistant);

            if ($stmt->execute()) {
                $last_id = $stmt->insert_id;

                $stmt_assistant = $conn->prepare("INSERT INTO assistant_exam (emp_id, exam_id) VALUES (?, ?)");
                $stmt_assistant->bind_param("ii", $assistant_id, $last_id);

                $stmt_name = $conn->prepare("SELECT name FROM employees WHERE id = ?");
                $stmt_name->bind_param("i", $assistant_id);

                $stmt_score = $conn->prepare("UPDATE employees SET emp_score = emp_score + 1 WHERE id = ?");
                $stmt_score->bind_param("i", $assistant_id);

                if (isset($selected_assistants) && !empty($selected_assistants)) {
                    foreach ($selected_assistants as $assistant_id) {
                        if ($stmt_assistant->execute()) {
                            if ($stmt_name->execute()) {
                                $stmt_name->bind_result($assistant_name);
                                $stmt_name->fetch();
                                echo "→ " . htmlspecialchars($assistant_name);
                            } else {
                                echo "Error fetching name: " . $stmt_name->error;
                            }
                            $stmt_name->reset();

                            if ($stmt_score->execute()) {
                                echo " score incremented.<br>";
                            } else {
                                echo "Error updating score: " . $stmt_score->error . "<br>";
                            }
                            $stmt_score->reset();
                        } else {
                            echo "Error: " . $stmt_assistant->error;
                        }
                    }
                } else {
                    echo "No assistants selected.<br>";
                }

                $stmt_assistant->close();
                $stmt_name->close();
            } else {
                echo "Error: " . $stmt->error;
            }
            $stmt->close();

        }

        
        unset($_POST['add_exam']);
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Head of Secretary Panel</title>
    <link rel="stylesheet" type="text/css" href="secretary.css">
</head>
<body>
    <h2>Welcome, <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : " :) "; ?>!</h2>

    <!-- select department Form -->
    <form method="post" action="head_of_secretary.php">
        <label for="department">Select Department:</label>
        <select name="department" id="department" onchange="this.form.submit()">
            <option value="">--Select Department--</option>
            <?php foreach ($departments as $department): ?>
                <option value="<?= htmlspecialchars($department['id']) ?>" <?= $selected_department_id == $department['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($department['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($selected_department_id): ?>
        <!-- Add Course Form -->
        <form action="head_of_secretary.php" method="post">
            <button type="button" onclick="toggleCourseForm()">Add Course</button>
            <div id="courseForm" style="display: none;">
                <input type="text" name="course_name" placeholder="Enter Course Name" required>
                <input type="hidden" name="add_course" value="1">
                <button type="submit">Submit</button>
            </div>
        </form>

        <!-- Add Course Schedule Form -->
        <form action="head_of_secretary.php" method="post">
            <button type="button" onclick="toggleCourseScheduleForm()">Add Course Schedule</button>
            <div id="courseScheduleForm" style="display: none;">
                <!-- Dropdown to select course -->
                <select name="course_id">
                    <?php
                    include 'conn.php';

                    if ($selected_department_id != 0) {
                        $query = "SELECT id, name FROM course WHERE department_id = $selected_department_id";
                        $result = $conn->query($query);

                        if ($result->num_rows > 0) {
                            while ($course = $result->fetch_assoc()) {
                                echo "<option value='" . $course['id'] . "'>" . $course['name'] . "</option>";
                            }
                        } else {
                            echo "<option value=''>No courses found</option>";
                        }
                    } else {
                        echo "<option value=''>No department found for the employee. select a department</option>";
                    }

                    $conn->close();
                    ?>
                </select>
                <!-- Dropdown to select day -->
                <select name="day">
                    <option value="Monday">Monday</option>
                    <option value="Tuesday">Tuesday</option>
                    <option value="Wednesday">Wednesday</option>
                    <option value="Thursday">Thursday</option>
                    <option value="Friday">Friday</option>
                </select>
                <!-- Text input for start time -->
                <input type="text" name="start_time" placeholder="Start Time" required>
                <!-- Text input for end time -->
                <input type="text" name="end_time" placeholder="End Time" required>
                <input type="hidden" name="add_schedule" value="1">
                <button type="submit">Submit</button>
            </div>
        </form>

        <!-- Add Exam Form -->
        <form action="head_of_secretary.php" method="post">
            <button type="button" onclick="toggleExamForm()">Add Exam</button>
            <div id="examForm" style="display: none;">
                <!-- Dropdown to select course -->
                <select name="course_id">
                    <?php
                    include 'conn.php';

                    if ($selected_department_id != 0) {
                        $query = "SELECT id, name FROM course WHERE department_id = $selected_department_id";
                        $result = $conn->query($query);

                        if ($result->num_rows > 0) {
                            while ($course = $result->fetch_assoc()) {
                                echo "<option value='" . $course['id'] . "'>" . $course['name'] . "</option>";
                            }
                        } else {
                            echo "<option value=''>No courses found</option>";
                        }
                    } else {
                        echo "<option value=''>No department found for the employee. select a department</option>";
                    }

                    $conn->close();
                    ?>
                </select>
                <!-- Date input for exam date -->
                <input type="date" name="exam_date" required>
                <!-- Text input for exam start time -->
                <input type="text" name="exam_start_time" placeholder="Exam Start Time" required>
                <!-- Text input for exam end time -->
                <input type="text" name="exam_end_time" placeholder="Exam End Time" required>
                <!-- Number input for number of assistants -->
                <input type="number" name="num_assistant" placeholder="Number of assistants" required>
                <input type="hidden" name="add_exam" value="1">
                <button type="submit">Submit</button>
            </div>
        </form>
    <?php else : ?>
        <p>Please select a department.</p>
    <?php endif; ?>

    <script>
        // Function to toggle visibility of course form
        function toggleCourseForm() {
            var courseForm = document.getElementById("courseForm");
            courseForm.style.display = courseForm.style.display === "none" ? "block" : "none";
        }

        // Function to toggle visibility of course schedule form
        function toggleCourseScheduleForm() {
            var courseScheduleForm = document.getElementById("courseScheduleForm");
            courseScheduleForm.style.display = courseScheduleForm.style.display === "none" ? "block" : "none";
        }

        // Function to toggle visibility of exam form
        function toggleExamForm() {
            var examForm = document.getElementById("examForm");
            examForm.style.display = examForm.style.display === "none" ? "block" : "none";
        }
    </script>
</body>
</html>
