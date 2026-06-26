<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['nombre'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $nombre_peli   = mysqli_real_escape_string($conexion, $_POST['nombre_peli']);
    $year_peli     = intval($_POST['year_peli']);
    // REDONDEO AUTOMÁTICO AL TERCER DECIMAL: Pasa de (ej. 45.126) a (45.13) de forma segura antes de la BD
    $precio        = round(floatval($_POST['precio']), 2); 
    $categoria     = mysqli_real_escape_string($conexion, $_POST['categoria']);
    $clasificacion = mysqli_real_escape_string($conexion, $_POST['clasificacion']);
    $idioma        = mysqli_real_escape_string($conexion, $_POST['idioma']);
    $id_proveedor  = intval($_POST['id_proveedor']);
    $director      = mysqli_real_escape_string($conexion, $_POST['director']);

    $sql = "INSERT INTO peliculas (nombre_peli, year_peli, categoria, clasificacion, idioma, precio, director, id_proveedor) 
            VALUES ('$nombre_peli', $year_peli, '$categoria', '$clasificacion', '$idioma', '$precio', '$director', $id_proveedor)";

    if ($conexion->query($sql) === TRUE) {
        // Redirección directa e instantánea sin alertas bloqueantes de pantalla gris
        header("Location: inventario.php?msg=agregada");
        exit();
    } else {
        echo "Error al guardar la película: " . $conexion->error;
    }

} else {
    header("Location: inventario.php");
    exit();
}

$conexion->close();
?>