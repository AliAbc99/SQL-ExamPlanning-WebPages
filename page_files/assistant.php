<?php
session_start();

include 'conn.php';

// $emp_id = $_SESSION['employees_id'];
// $emp_id = intval($emp_id);
$emp_id = isset($_SESSION['employees_id']) ? $_SESSION['employees_id'] : 1;

// Initialize week_start with the start of the current week (today's week) if not set
if (!isset($_SESSION['week_start'])) {
    $today = strtotime('today');
    $week_start = strtotime('last Monday', $today);
    if (date('l', $today) == 'Monday') {
        $week_start = $today;
    }
    $_SESSION['week_start'] = $week_start;
} else {
    $week_start = $_SESSION['week_start'];
}

$week_end = strtotime('next Sunday', $week_start);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['select_course'])) {
        $course_id = $_POST['course_id'];

        $stmt = $conn->prepare("INSERT INTO assistant_course (emp_id, course_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $emp_id, $course_id);

        if ($stmt->execute()) {
            echo "course selected successfully";
        } else {
            echo "Error: " . $stmt->error;
        }

        $stmt->close();
        $conn->close();

        unset($_POST['select_course']);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } elseif (isset($_POST['prev_week'])) {
        $week_start = strtotime('-1 week', $week_start);
        $_SESSION['week_start'] = $week_start;
        $week_end = strtotime('next Sunday', $week_start);
        unset($_POST['prev_week']);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    } elseif (isset($_POST['next_week'])) {
        $week_start = strtotime('+1 week', $week_start);
        $_SESSION['week_start'] = $week_start;
        $week_end = strtotime('next Sunday', $week_start);
        unset($_POST['next_week']);
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Assistant Dashboard</title>
    <link rel="stylesheet" type="text/css" href="assistant.css">
</head>
<body>
    <div class="dashboard-container">
        <?php
            include 'conn.php';

            function getAssistantCourses($emp_id, $conn) {
                $query = "SELECT course.name, course_schedule.day_of_week, course_schedule.start_time, course_schedule.end_time 
                          FROM assistant_course 
                          INNER JOIN course ON assistant_course.course_id = course.id 
                          INNER JOIN course_schedule ON course.id = course_schedule.course_id 
                          WHERE assistant_course.emp_id = $emp_id";

                $result = mysqli_query($conn, $query);
                $courses = array();
                while ($row = mysqli_fetch_assoc($result)) {
                    $courses[] = $row;
                }
                return $courses;
            }

            function getAssistantExams($emp_id, $conn) {
                $query = "SELECT exam.date, course.name, exam.exam_start_time, exam.exam_end_time 
                          FROM assistant_exam 
                          INNER JOIN exam ON assistant_exam.exam_id = exam.id
                          INNER JOIN course ON exam.course_id = course.id
                          WHERE assistant_exam.emp_id = $emp_id";

                $result = mysqli_query($conn, $query);
                $exams = array();
                while ($row = mysqli_fetch_assoc($result)) {
                    $exams[] = $row;
                }
                return $exams;
            }

            function displayCalendar($courses, $exams, $week_start, $week_end) {
                $days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
                foreach ($days as $index => $day) {
                    $current_day = strtotime("+$index day", $week_start);
                    $date_str = date('Y-m-d', $current_day);
                    echo "<tr>";
                    echo "<td><b>$day ($date_str)</b></td>";
                    echo "<td>";
                    $day_courses = '';
                    foreach ($courses as $course) {
                        if ($course['day_of_week'] == $day) {
                            $start_time = date('H:i', strtotime($course['start_time']));
                            $end_time = date('H:i', strtotime($course['end_time']));
                            $day_courses .= "Course: " . $course['name'] . " (" . $start_time . " - " . $end_time . ")<br><hr>";
                        }
                    }
                    echo rtrim($day_courses, "<br><hr>") . "</td>";
                    echo "<td>";
                    $day_exams = '';
                    foreach ($exams as $exam) {
                        $exam_date = strtotime($exam['date']);
                        if ($exam_date >= $week_start && $exam_date <= $week_end && date('l', $exam_date) == $day) {
                            $exam_start_time = date('H:i', strtotime($exam['exam_start_time']));
                            $exam_end_time = date('H:i', strtotime($exam['exam_end_time']));
                            $day_exams .= "Exam: " . $exam['name'] . " (" . $exam_start_time . " - " . $exam_end_time . ")<br><hr>";
                        }
                    }
                    echo rtrim($day_exams, "<br><hr>") . "</td>";
                    echo "</tr>";
                    echo "<tr><td colspan='3'><hr></td></tr>";
                }
            }

            $courses = getAssistantCourses($emp_id, $conn);
            $exams = getAssistantExams($emp_id, $conn);

            mysqli_close($conn);
        ?>
        <h2>Welcome, <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : " :) "; ?>!</h2>
        <div class="content">
            <h3>Assistant Calendar</h3>
            <form method="post">
                <input type="submit" name="prev_week" value="Previous Week">
                <input type="submit" name="next_week" value="Next Week">
            </form>
            <table>
                <tr>
                    <th>Day</th>
                    <th>Courses</th>
                    <th>Exams</th>
                </tr>
                <?php
                    displayCalendar($courses, $exams, $week_start, $week_end);
                ?>
            </table>
            <button onclick="refreshTable()">Refresh Table</button>
        </div>
        <div class="courses">
            <h3>Select Courses</h3>
        </div>
        <form action="assistant.php" method="post">
            <button type="button" onclick="toggleSelectCourseForm()">Select Course</button>
            <div id="SelectCourseForm" style="display: none;">
                <select name="course_id">
                    <?php
                    include 'conn.php';
                    $sql = "SELECT department_id FROM employees WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("i", $emp_id);
                    $stmt->execute();
                    $stmt->bind_result($department_id);
                    $stmt->fetch();
                    $stmt->close();

                    if (!empty($department_id)) {
                        $sql = "SELECT id, name FROM course WHERE department_id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("i", $department_id);
                        $stmt->execute();
                        $stmt->bind_result($course_id, $course_name);

                        $courses_found = false;
                        while ($stmt->fetch()) {
                            $courses_found = true;
                            echo "<option value='$course_id'>$course_name</option>";
                        }

                        if (!$courses_found) {
                            echo "<option value=''>No courses found</option>";
                        }

                        $stmt->close();
                    } else {
                        echo "<option value=''>No department found</option>";
                    }

                    $conn->close();
                    ?>
                </select>
                <input type="hidden" name="select_course" value="1">
                <button type="submit">Submit</button>
            </div>
        </form>
        <div class="logout">
            <a href="login.php">Logout</a>
        </div>
    </div>
    <script>
    function refreshTable() {
        location.reload();
    }

    function toggleSelectCourseForm() {
        var courseScheduleForm = document.getElementById("SelectCourseForm");
        if (courseScheduleForm.style.display === "none") {
            courseScheduleForm.style.display = "block";
        } else {
            courseScheduleForm.style.display = "none";
        }
    }
    </script>
</body>
</html>
