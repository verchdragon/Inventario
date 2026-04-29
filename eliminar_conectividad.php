<?php
include 'init.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id = $_POST['id'];
    $conn->query("DELETE FROM conectividad WHERE id = $id");
    echo "Registro eliminado correctamente.";
}
?>
