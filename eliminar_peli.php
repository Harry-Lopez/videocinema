<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['nombre'])) {
    header("Location: index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id_peli = intval($_GET['id']);

    $sql = "DELETE FROM peliculas WHERE id_peli = $id_peli";

    if ($conexion->query($sql) === TRUE) {
        // Redirección inmediata y limpia al inventario pasándole el aviso de éxito
        header("Location: inventario.php?msg=eliminada");
        exit();
    } else {
        echo "Error al intentar eliminar la película: " . $conexion->error;
    }
} else {
    header("Location: inventario.php");
    exit();
}

$conexion->close();
?>