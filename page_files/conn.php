<?php
    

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
?>