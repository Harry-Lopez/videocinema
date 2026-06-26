<?php
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['accion'])) {
        
        // ACCIÓN 1: El cajero seleccionó un cliente de la lista desplegable (Paso 1)
        if ($_POST['accion'] == 'set_cliente') {
            if (!empty($_POST['id_cliente'])) {
                $_SESSION['renta_cliente_id'] = intval($_POST['id_cliente']);
            }
        }

        // ACCIÓN 2: El cajero dio clic en "Agregar" a una película (Paso 2)
        if ($_POST['accion'] == 'agregar_peli') {
            if (!empty($_POST['id_peli'])) {
                $id_peli = intval($_POST['id_peli']);
                
                // Verificamos que la película no esté ya en el carrito para evitar duplicados exactos
                if (!in_array($id_peli, $_SESSION['renta_carrito_pelis'])) {
                    $_SESSION['renta_carrito_pelis'][] = $id_peli;
                }
            }
        }

    }
}

// Redirigimos siempre de vuelta a la terminal de rentas
header("Location: rentas.php");
exit();
?>