<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['nombre'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_peli       = intval($_POST['id_peli']);
    $nombre_peli   = mysqli_real_escape_string($conexion, $_POST['nombre_peli']);
    $year_peli     = intval($_POST['year_peli']);
    // REDONDEO AUTOMÁTICO: Evita fallos con decimales extra en la edición
    $precio        = round(floatval($_POST['precio']), 2);
    $categoria     = mysqli_real_escape_string($conexion, $_POST['categoria']);
    $clasificacion = mysqli_real_escape_string($conexion, $_POST['clasificacion']);
    $idioma        = mysqli_real_escape_string($conexion, $_POST['idioma']);
    $id_proveedor  = intval($_POST['id_proveedor']);
    $director      = mysqli_real_escape_string($conexion, $_POST['director']);

    $sql_update = "UPDATE peliculas SET 
                    nombre_peli = '$nombre_peli', 
                    year_peli = $year_peli, 
                    categoria = '$categoria', 
                    clasificacion = '$clasificacion', 
                    idioma = '$idioma', 
                    precio = '$precio', 
                    director = '$director', 
                    id_proveedor = $id_proveedor 
                    WHERE id_peli = $id_peli";

    if ($conexion->query($sql_update) === TRUE) {
        // Redirección directa sin interrupción de alerts
        header("Location: inventario.php?msg=actualizada");
        exit();
    } else {
        echo "Error al actualizar: " . $conexion->error;
    }
} else {
    header("Location: inventario.php");
    exit();
}

$conexion->close();
?>