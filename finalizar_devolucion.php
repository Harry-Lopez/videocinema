<?php
include("conexion.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_renta = intval($_POST['id_renta']);
    $entregadas = $_POST['entregadas'] ?? []; // IDs marcados por el cajero

    if (!empty($entregadas)) {
        // 1. Convertimos el array a una cadena de IDs para el SQL
        $ids = implode(",", array_map('intval', $entregadas));
        
        // 2. Marcamos solo esas películas como 'Entregada'
        $conexion->query("UPDATE tb_renta_detalles SET estado_peli = 'Entregada' WHERE id_detalle IN ($ids)");

        // 3. Verificamos si YA NO quedan pendientes en esta renta
        $res = $conexion->query("SELECT COUNT(*) as pendientes FROM tb_renta_detalles WHERE id_renta = $id_renta AND estado_peli = 'Pendiente'");
        $row = $res->fetch_assoc();

        if ($row['pendientes'] == 0) {
            // Si ya no hay pendientes, cerramos la renta completa
            $conexion->query("UPDATE tb_rentanew SET estado = 'Entregado' WHERE id_renta = $id_renta");
        }
    }

    header("Location: rentas.php?status=success&msg=Devolución+actualizada");
}
?>