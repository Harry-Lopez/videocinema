<?php

$conexion = mysqli_connect("localhost", "root", "", "tb_videocinema"); // Conexión a la base de datos

if (!$conexion) {
    die("Error conectando a base cinema: " . mysqli_connect_error()); // Si no se pudo conectar, muestra el error
}

?>

