<?php
include("conexion.php");
session_start();

if (!isset($_GET['id_renta'])) { header("Location: rentas.php"); exit(); }
$id_renta = intval($_GET['id_renta']);

$sql = "SELECT d.id_detalle, p.nombre_peli 
        FROM tb_renta_detalles d 
        JOIN peliculas p ON d.id_peli = p.id_peli 
        WHERE d.id_renta = $id_renta AND d.estado_peli = 'Pendiente'";
$resultado = $conexion->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibir Devolución - CineClic</title>
    <link rel="stylesheet" href="css/inventario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/iconos.css" />
</head>
<body style="background: #f4f7f6;">
    <div class="container" style="max-width: 600px; margin: 50px auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
        <h3 style="margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px;">
            <span class="material-symbols-outlined" style="vertical-align: middle;">assignment_returned</span> 
            Recibir Devolución (Renta #<?php echo $id_renta; ?>)
        </h3>
        
        <form action="finalizar_devolucion.php" method="POST">
            <input type="hidden" name="id_renta" value="<?php echo $id_renta; ?>">
            <p>Selecciona las películas que el cliente está regresando:</p>
            
            <div style="margin: 20px 0; padding: 15px; border: 1px solid #eee; border-radius: 5px;">
                <?php while($fila = $resultado->fetch_assoc()): ?>
                    <div style="margin-bottom: 10px;">
                        <input type="checkbox" name="entregadas[]" value="<?php echo $fila['id_detalle']; ?>" id="peli_<?php echo $fila['id_detalle']; ?>">
                        <label for="peli_<?php echo $fila['id_detalle']; ?>" style="cursor: pointer; font-size: 16px;"> <?php echo $fila['nombre_peli']; ?></label>
                    </div>
                <?php endwhile; ?>
            </div>
            
            <div style="text-align: right;">
                <a href="rentas.php" class="btn-cancelar-renta">Cancelar</a>
                <button type="submit" class="btn-siguiente">Confirmar Devolución</button>
            </div>
        </form>
    </div>
</body>
</html>