<?php
include 'init.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $result = $conn->query("SELECT * FROM conectividad WHERE id = $id");
    echo json_encode($result->fetch_assoc());
}
?>
