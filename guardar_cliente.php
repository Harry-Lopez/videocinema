<?php
include("conexion.php");
session_start();

// Verificamos que los datos hayan llegado por POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // 1. Limpiar y capturar los datos del formulario
    $nombre = $conexion->real_escape_string($_POST['nombre_cliente']);
    $telefono = $conexion->real_escape_string($_POST['telefono']);
    $direccion = $conexion->real_escape_string($_POST['direccion_cliente']);

    // 2. Armar la consulta SQL para insertar en la tabla 'clientes'
    $sql = "INSERT INTO clientes (nombre_cliente, telefono, direccion_cliente) 
            VALUES ('$nombre', '$telefono', '$direccion')";

    // 3. Ejecutar la consulta
    if ($conexion->query($sql) === TRUE) {
        // ¡ÉXITO! Obtenemos el ID del cliente que se acaba de crear
        $nuevo_id_cliente = $conexion->insert_id;

        // 4. EL TRUCO: Lo guardamos en la sesión para auto-seleccionarlo en la renta
        $_SESSION['renta_cliente_id'] = $nuevo_id_cliente;

        // 5. Redirigimos de vuelta a rentas.php (Ahora entrará directo al Paso 2)
        header("Location: rentas.php?msg=cliente_agregado");
        exit();
    } else {
        // Si hay un error, mostramos qué falló
        echo "Error al registrar cliente: " . $conexion->error;
    }
} else {
    // Si alguien entra al archivo directamente sin enviar el formulario, lo regresamos
    header("Location: rentas.php");
    exit();
}
?>