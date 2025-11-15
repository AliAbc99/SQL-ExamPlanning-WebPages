<?php

    session_start();

    include 'conn.php';

    //$emp_id = $_SESSION['employees_id'];
    //$emp_id = intval($emp_id);

    $emp_id = isset($_SESSION['employees_id']) ? $_SESSION['employees_id'] : 1 ;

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
            
            // Step 1: Retrieve department_id from employees table
            $stmt = $conn->prepare("SELECT department_id FROM employees WHERE id = ?");
            $stmt->bind_param("i", $emp_id);

            // Execute the querys
            $stmt->execute();

            // Bind the result
            $stmt->bind_result($department_id);

            // Fetch the result
            if ($stmt->fetch()) {
                // Close the statement for reuse
                $stmt->close();

                // Step 2: Insert the new course into the courses table
                $stmt = $conn->prepare("INSERT INTO course (department_id, name) VALUES (?, ?)");
                $stmt->bind_param("is", $department_id, $course_name);

                // Execute the query
                if ($stmt->execute()) {
                    echo "New course added successfully";
                } else {
                    echo "Error: " . $stmt->error;
                }

                // Close the statement and connection
                $stmt->close();
                $conn->close();
            } else {
                echo "No department found for employee with ID $emp_id";
                // Close the statement and connection
                $stmt->close();
                $conn->close();
            }
            unset($_POST['add_course']);
        } elseif (isset($_POST['add_schedule'])) {

            // Retrieve form data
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
        }
        elseif (isset($_POST['add_exam'])){


            $course_id = $_POST['course_id'];
            $exam_date = $_POST['exam_date']; // This is a date in the format YYYY-MM-DD
            $exam_start_time = $_POST['exam_start_time'];
            $exam_end_time = $_POST['exam_end_time'];
            $num_of_assistant = $_POST['num_assistant'];

            // Get the day of the week from the exam date
            $date = new DateTime($exam_date);
            $day_of_week = $date->format('l'); // 'l' (lowercase 'L') returns the full name of the day

            $stmt = $conn->prepare("SELECT department_id FROM course WHERE id = ?");
            $stmt->bind_param("i", $course_id);
            // Execute the querys
            $stmt->execute();
            // Bind the result
            $stmt->bind_result($cousre_department_id);

            $stmt->fetch();
            $stmt->close();
            
            $query = "SELECT id, emp_score FROM employees WHERE role = 'Assistant' AND department_id = $cousre_department_id ORDER BY emp_score ASC ";
            $result = $conn->query($query);
            
            if ($result === false) {
                // Query execution failed, handle the error
                echo "Error executing query: " . $conn->error;
                exit; // Stop further execution
            }
            
            $selected_assistants = array();

            $counter = 0;
            while ($row = $result->fetch_assoc()) {
                $assistant_emp_id = $row['id'];
                // Check if the assistant has an intersecting course with the exam
                $intersecting_course_query = "SELECT ac.course_id 
                                            FROM assistant_course ac 
                                            INNER JOIN course_schedule cs ON ac.course_id = cs.course_id 
                                            WHERE ac.emp_id = $assistant_emp_id 
                                            AND cs.day_of_week = '$day_of_week' 
                                            AND ((cs.start_time BETWEEN '$exam_start_time' AND '$exam_end_time') 
                                            OR (cs.end_time BETWEEN '$exam_start_time' AND '$exam_end_time'))";
                
                $intersecting_course_result = mysqli_query($conn, $intersecting_course_query);

                if (mysqli_num_rows($intersecting_course_result) == 0) {
                    // If no intersecting courses, add the assistant to the selected assistants array
                    $selected_assistants[] = $assistant_emp_id;
                    $counter++;
                    if ($counter == $num_of_assistant) {
                        break;
                    }
                }
            }

            if ($counter != $num_of_assistant){
                echo "Not enough assistant";
                exit;
            }

            $stmt = $conn->prepare("INSERT INTO exam (course_id, date, exam_start_time, exam_end_time, number_of_assistants) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("isssi", $course_id, $exam_date, $exam_start_time, $exam_end_time, $num_of_assistant);

            // Execute the statement
            if ($stmt->execute()) {
                // Get the ID of the newly inserted row
                $last_id = $stmt->insert_id;
                //echo "New record created successfully. Last inserted ID is: " . $last_id;

                // Prepare the statement for inserting into the assistant_exam table
                $stmt_assistant = $conn->prepare("INSERT INTO assistant_exam (emp_id, exam_id) VALUES (?, ?)");
                $stmt_assistant->bind_param("ii", $assistant_id, $last_id);

                $stmt_name = $conn->prepare("SELECT name FROM employees WHERE id = ?");
                $stmt_name->bind_param("i", $assistant_id);

                $stmt_score = $conn->prepare("UPDATE employees SET emp_score = emp_score + 1 WHERE id = ?");
                $stmt_score->bind_param("i", $assistant_id);

                if (isset($selected_assistants) && !empty($selected_assistants)) {
                    // Iterate through the selected assistants array
                    foreach ($selected_assistants as $assistant_id) {
                        // Execute the statement for inserting into assistant_exam
                        if ($stmt_assistant->execute()) {
                            // Execute the statement to get the assistant's name
                            if ($stmt_name->execute()) {
                                // Bind the result to a variable
                                $stmt_name->bind_result($assistant_name);
                                // Fetch the result
                                $stmt_name->fetch();
                                // Print the assistant's name
                                echo "→ " . htmlspecialchars($assistant_name) ;
                            } else {
                                echo "Error fetching name: " . $stmt_name->error ;
                            }
                            // Reset the statement for the next iteration
                            $stmt_name->reset();

                            if ($stmt_score->execute()) {
                                echo  " score incremented.<br>";
                            } else {
                                echo "Error updating score: " . $stmt_score->error . "<br>";
                            }
                            // Reset the statement for the next iteration
                            $stmt_score->reset();

                        } else {
                            echo "Error: " . $stmt_assistant->error ;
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
            // Now $selected_assistants array contains the IDs of assistants who meet the criteria
            //print_r($selected_assistants);

            // You can use these IDs for further processing, such as assigning them to the exam

            $stmt->close();
            
            unset($_POST['add_exam']);
        }
    }
    
?>

<!DOCTYPE html>
<html>
<head>
    <title>Secretary Panel</title>
    <link rel="stylesheet" type="text/css" href="secretary.css">
</head>
<body>
    <h2>Welcome, 
        <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : " :) "; ?> 
    !</h2>

    <!-- Add Course Form -->
    <form action="secretary.php" method="post">
        <button type="button" onclick="toggleCourseForm()">Add Course</button>
        <div id="courseForm" style="display: none;">
            <input type="text" name="course_name" placeholder="Enter Course Name" required>
            <input type="hidden" name="add_course" value="1">         
            <button type="submit">Submit</button>
        </div>
    </form>
   

    <!-- Add Course Schedule Form -->
    <form action="secretary.php" method="post">
        <button type="button" onclick="toggleCourseScheduleForm()">Add Course Schedule</button>
        <div id="courseScheduleForm" style="display: none;">
            <!-- Dropdown to select course -->
            <select name="course_id">
                <?php
                    include 'conn.php';

                    //$emp_id = $_SESSION['employees_id'];
                    //$emp_id = intval($emp_id);
                    
                    // Fetch the department_id of the employee from the employees table
                    $query = "SELECT department_id FROM employees WHERE id = $emp_id";
                    $result = $conn->query($query);
                    if ($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $department_id = $row['department_id'];
                    
                        // Now, fetch courses assigned to this department_id from the course table
                        $query = "SELECT id, name FROM course WHERE department_id = $department_id";
                        $result = $conn->query($query);
                    
                        // Check if there are any courses found
                        if ($result->num_rows > 0) {
                            // Iterate through the courses and populate the dropdown options
                            while ($course = $result->fetch_assoc()) {
                                echo "<option value='" . $course['id'] . "'>" . $course['name'] . "</option>";
                            }
                        } else {
                            // Handle case where no courses are found for the department
                            echo "<option value=''>No courses found</option>";
                        }
                    } else {
                        // Handle case where no department is found for the employee
                        echo "<option value=''>No department found for the employee</option>";
                    }
                    
                    // Close the database connection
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
                <!-- Add options for other days as needed -->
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
    <form action="secretary.php" method="post">
        <button type="button" onclick="toggleExamForm()">Add Exam</button>
        <div id="examForm" style="display: none;">
            <!-- Dropdown to select course -->
            <select name="course_id">
                <?php
                    include 'conn.php';

                    //$emp_id = $_SESSION['employees_id'];
                    //$emp_id = intval($emp_id);
                    
                    // Fetch the department_id of the employee from the employees table
                    $query = "SELECT department_id FROM employees WHERE id = $emp_id";
                    $result = $conn->query($query);
                    if ($result->num_rows > 0) {
                        $row = $result->fetch_assoc();
                        $department_id = $row['department_id'];
                    
                        // Now, fetch courses assigned to this department_id from the course table
                        $query = "SELECT id, name FROM course WHERE department_id = $department_id";
                        $result = $conn->query($query);
                    
                        // Check if there are any courses found
                        if ($result->num_rows > 0) {
                            // Iterate through the courses and populate the dropdown options
                            while ($course = $result->fetch_assoc()) {
                                echo "<option value='" . $course['id'] . "'>" . $course['name'] . "</option>";
                            }
                        } else {
                            // Handle case where no courses are found for the department
                            echo "<option value=''>No courses found</option>";
                        }
                    } else {
                        // Handle case where no department is found for the employee
                        echo "<option value=''>No department found for the employee</option>";
                    }
                    
                    // Close the database connection
                    $conn->close();
                ?>
            </select>
            <!-- Dropdown to select day -->
            <input type="date" name="exam_date">            
            </select>

            <!-- Text input for exam start time -->
            <input type="text" name="exam_start_time" placeholder="Exam Start Time" required>
            <!-- Text input for exam end time -->
            <input type="text" name="exam_end_time" placeholder="Exam End Time" required>
            <!-- Text input for number of assistants -->
            <input type="number" name="num_assistant" placeholder="number of assistants" required>
            <input type="hidden" name="add_exam" value="1">
            <button type="submit">Submit</button>
        </div>
    </form>

    <script>
        // Function to toggle visibility of course form
        function toggleCourseForm() {
            var courseForm = document.getElementById("courseForm");
            if (courseForm.style.display === "none") {
                courseForm.style.display = "block";
            } else {
                courseForm.style.display = "none";
            }
        }

        // Function to toggle visibility of course schedule form
        function toggleCourseScheduleForm() {
            var courseScheduleForm = document.getElementById("courseScheduleForm");
            if (courseScheduleForm.style.display === "none") {
                courseScheduleForm.style.display = "block";
            } else {
                courseScheduleForm.style.display = "none";
            }
        }

        // Function to toggle visibility of exam form
        function toggleExamForm() {
            var examForm = document.getElementById("examForm");
            if (examForm.style.display === "none") {
                examForm.style.display = "block";
            } else {
                examForm.style.display = "none";
            }
        }
    </script>
</body>
</html>
