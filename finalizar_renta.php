<?php
include("conexion.php");
session_start();

// Verificamos que se haya enviado por POST y que existan datos en el carrito
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['renta_cliente_id']) && count($_SESSION['renta_carrito_pelis']) > 0) {
    
    $id_cliente = $_SESSION['renta_cliente_id'];
    
    // NOTA: Asegúrate de que en seccion.php (cuando el usuario hace login), 
    // estés guardando el ID del empleado en la sesión. Asumo que se llama 'id_usuario'.
    // Si se llama distinto, cambia $_SESSION['id_usuario'] por el nombre correcto.
    $id_empleado = isset($_SESSION['id_usuario']) ? $_SESSION['id_usuario'] : 1; 

    $fecha_salida = $_POST['fecha_salida'];
    $fecha_entrada = $_POST['fecha_entrada'];
    
    // Por seguridad, recalculamos el total desde la base de datos y no confiamos en el HTML
    $ids_pelis = implode(",", $_SESSION['renta_carrito_pelis']);
    $res_total = $conexion->query("SELECT SUM(precio) as total FROM peliculas WHERE id_peli IN ($ids_pelis)");
    $total_pagado = $res_total->fetch_assoc()['total'];

    // ==========================================
    // INICIAMOS TRANSACCIÓN SQL
    // ==========================================
    $conexion->begin_transaction();

    try {
        // PASO A: Insertar el encabezado general de la renta
        $sql_maestro = "INSERT INTO tb_rentanew (id_cliente, id_empleado, fecha_salida, fecha_entrada, total_pagado, estado) 
                        VALUES ($id_cliente, $id_empleado, '$fecha_salida', '$fecha_entrada', $total_pagado, 'En renta')";
        
        $conexion->query($sql_maestro);
        
        // Obtenemos el ID de renta que MySQL acaba de generar automáticamente
        $id_renta_generado = $conexion->insert_id;

        // PASO B: Insertar el detalle por cada película en el carrito
        $res_precios = $conexion->query("SELECT id_peli, precio FROM peliculas WHERE id_peli IN ($ids_pelis)");
        
        while ($peli = $res_precios->fetch_assoc()) {
            $id_p = $peli['id_peli'];
            $precio_actual = $peli['precio'];
            
            $sql_detalle = "INSERT INTO tb_renta_detalles (id_renta, id_peli, precio_renta) 
                            VALUES ($id_renta_generado, $id_p, $precio_actual)";
            $conexion->query($sql_detalle);
        }

        // Si todo salió perfecto, confirmamos la transacción y la guardamos permanentemente
        $conexion->commit();

        // Limpiamos el carrito de la memoria para dejar la terminal lista para el siguiente cliente
        $_SESSION['renta_cliente_id'] = null;
        $_SESSION['renta_carrito_pelis'] = [];

        // Redirigimos de vuelta con mensaje de éxito (puedes agregar un script en rentas.php para mostrar el mensajito)
        header("Location: rentas.php?msg=renta_exitosa");
        header("Location: rentas.php?status=success&msg=" . urlencode("¡Renta registrada exitosamente!"));
        exit();

    } catch (Exception $e) {
        // Si ALGO falló, cancelamos todo el proceso
        $conexion->rollback();
        header("Location: rentas.php?status=error");
        echo "Error fatal en la base de datos: " . $e->getMessage();
    }

} else {
    // Si entran directo al archivo, los regresamos
    header("Location: rentas.php?status=error");
    exit();
}
?>