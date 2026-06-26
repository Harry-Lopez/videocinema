<?php
include("conexion.php");
session_start();

// Validar que haya sesión y que tenga permisos de Rentar (Gerente, Ventas, Cajero)
if (!isset($_SESSION['nombre']) || ($_SESSION['puesto'] != 'Gerente' && $_SESSION['puesto'] != 'Ventas' && $_SESSION['puesto'] != 'Cajero')) {
    header("Location: principal.php");
    exit();
}

// Inicializar el carrito de rentas si no existe
if (!isset($_SESSION['renta_cliente_id'])) {
    $_SESSION['renta_cliente_id'] = null; // Aún no sabemos quién es el cliente
}
if (!isset($_SESSION['renta_carrito_pelis'])) {
    $_SESSION['renta_carrito_pelis'] = []; // Arreglo vacío de películas
}

// Lógica para avanzar pasos (simulada por ahora para que veas la estructura)
if (isset($_GET['accion'])) {
    if ($_GET['accion'] == 'limpiar') {
        $_SESSION['renta_cliente_id'] = null;
        $_SESSION['renta_carrito_pelis'] = [];
        header("Location: rentas.php");
        exit();
    }
}

// Determinar en qué PASO del proceso estamos
$paso_actual = 1; // Por defecto: Seleccionar Cliente
if ($_SESSION['renta_cliente_id'] != null) {
    $paso_actual = 2; // Ya hay cliente, pasamos a Seleccionar Películas
}
if ($_SESSION['renta_cliente_id'] != null && count($_SESSION['renta_carrito_pelis']) > 0 && isset($_GET['checkout'])) {
    $paso_actual = 3; // Ya hay cliente y películas, y el cajero dio clic en "Cobrar"
}

// ================================
//      Consultas SQL UI
// ================================

// Traer clientes ordenados alfabéticamente para el Paso 1
$sql_clientes = "SELECT id_cliente, nombre_cliente FROM clientes ORDER BY nombre_cliente ASC";
$res_clientes = $conexion->query($sql_clientes);

// Traer películas ordenadas alfabéticamente para el Paso 2
$sql_peliculas = "SELECT id_peli, nombre_peli, year_peli, categoria, precio FROM peliculas ORDER BY nombre_peli ASC";
$res_peliculas = $conexion->query($sql_peliculas);

$pelis_pendientes_cliente = [];

if ($_SESSION['renta_cliente_id'] != null) {
    $id_cliente_actual = $_SESSION['renta_cliente_id'];
    // Buscamos qué películas (id_peli) están vinculadas a este cliente y siguen 'Pendientes'
    $sql_pendientes = "SELECT d.id_peli 
                       FROM tb_renta_detalles d 
                       JOIN tb_rentanew r ON d.id_renta = r.id_renta 
                       WHERE r.id_cliente = $id_cliente_actual AND d.estado_peli = 'Pendiente'";
                       
    $res_pendientes = $conexion->query($sql_pendientes);
    
    if ($res_pendientes && $res_pendientes->num_rows > 0) {
        while ($row = $res_pendientes->fetch_assoc()) {
            $pelis_pendientes_cliente[] = $row['id_peli'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Punto de Renta - CineClic</title>
    <link rel="stylesheet" href="css/inventario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/iconos.css" />
    <style>
        /* Estilos rápidos específicos para los pasos de la renta */
        .paso-container { background: #fff; padding: 20px; border-radius: 8px; margin-top: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .carrito-resumen { background: #f8f9fa; padding: 15px; border-radius: 5px; margin-bottom: 20px; border-left: 4px solid #3498db; }
        .btn-siguiente { background: #2ecc71; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none;}
        .btn-cancelar-renta { background: #e74c3c; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; margin-right: 10px;}
    </style>
</head>
<body>

    <div class="container">
        <aside class="sidebar" id="sidebarMenu">
            <div class="logo">
                <span class="material-symbols-outlined">movie</span>
                <h2>CINECLIC</h2>
            </div>
            <div class="menu">
                <a href="principal.php" class="menu-link"><span class="material-symbols-outlined">dashboard</span> Principal</a>
                <?php if ($_SESSION['puesto'] == 'Gerente'): ?>
                    <a href="empleados.php" class="menu-link"><span class="material-symbols-outlined">group</span> Empleados</a>
                    <a href="proveedores.php" class="menu-link"><span class="material-symbols-outlined">local_shipping</span> Proveedores</a>
                    <a href="inventario.php" class="menu-link"><span class="material-symbols-outlined">inventory_2</span> Inventario (Ver)</a>
                <?php elseif ($_SESSION['puesto'] == 'Ventas' || $_SESSION['puesto'] == 'Cajero'): ?>
                    <a href="rentas.php" class="menu-link"><span class="material-symbols-outlined">point_of_sale</span> Rentar Película</a>
                    <a href="inventario.php" class="menu-link"><span class="material-symbols-outlined">inventory_2</span> Inventario</a>
                <?php endif; ?>
                <a href="cerrar_sesion.php" class="menu-link la-ultima"><span class="material-symbols-outlined">logout</span> Cerrar Sesión</a>
            </div>
        </aside>

        <div class="main-content">
            <header class="header">
                <div class="header-left">
                    <h2>Terminal de Rentas</h2>
                </div>
                <div class="user-info-box">
                    <div class="user-details">
                        <span class="user-name"><?php echo $_SESSION['nombre']; ?></span>
                        <small class="user-role"><?php echo $_SESSION['puesto']; ?></small>
                    </div>
                </div>
            </header>

            <?php if (isset($_GET['status']) && $_GET['status'] == 'success'): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; border: 1px solid #c3e6cb; margin-bottom: 20px; text-align: center; font-weight: bold;">
                    <span class="material-symbols-outlined" style="vertical-align: middle;">check_circle</span>
                    <?php echo htmlspecialchars($_GET['msg']); ?>
                </div>
            <?php elseif (isset($_GET['status']) && $_GET['status'] == 'error'): ?>
                <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; border: 1px solid #f5c6cb; margin-bottom: 20px; text-align: center; font-weight: bold;">
                    <span class="material-symbols-outlined" style="vertical-align: middle;">error</span>
                    Hubo un problema al procesar la renta.
                </div>
            <?php endif; ?>

            <?php if ($paso_actual == 1): ?>
            <div class="paso-container">
                <h3>Paso 1: ¿A quién le vamos a rentar?</h3>
                <p>Selecciona un cliente de la lista o registra uno nuevo.</p>
                
                <div style="margin: 20px 0;">
                    <form action="procesar_renta_temp.php" method="POST">
                        <input type="hidden" name="accion" value="set_cliente">
                        <select name="id_cliente" required style="padding: 10px; width: 300px; border-radius: 5px; border: 1px solid #ccc;">
                            <option value="" disabled selected>Selecciona un cliente...</option>
                            <?php
                            if ($res_clientes && $res_clientes->num_rows > 0) {
                                while ($cliente = $res_clientes->fetch_assoc()) {
                                    echo "<option value='" . $cliente['id_cliente'] . "'>" . $cliente['nombre_cliente'] . "</option>";
                                }
                            } else {
                                echo "<option value='' disabled>No hay clientes registrados</option>";
                            }
                            ?>
                        </select>
                        <button type="submit" class="btn-siguiente">Continuar</button>
                    </form>
                </div>
                
                <button type="button" class="btn-añadir" style="background: #9b59b6;" onclick="abrirModalCliente()">
                    <span class="material-symbols-outlined">person_add</span> Registrar Nuevo Cliente
                </button>
            </div>
            <?php endif; ?>

            <?php if ($paso_actual == 1): // Solo mostramos esto si estamos en la pantalla inicial ?>
            <div class="paso-container">
                <h3><span class="material-symbols-outlined" style="vertical-align: middle;">schedule</span> Clientes con Películas Pendientes</h3>
                <div class="table-wrapper">
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                        <thead>
                            <tr style="background: #f8f9fa;">
                                <th style="padding: 10px; text-align: left;">Cliente</th>
                                <th style="padding: 10px; text-align: left;">Fecha Límite</th>
                                <th style="padding: 10px; text-align: center;">Recibir</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql_activas = "SELECT r.id_renta, c.nombre_cliente, r.fecha_entrada 
                                            FROM tb_rentanew r 
                                            JOIN clientes c ON r.id_cliente = c.id_cliente 
                                            WHERE r.estado = 'En renta' OR r.estado = 'Atrasado'";
                            $res_activas = $conexion->query($sql_activas);
                            
                            if ($res_activas && $res_activas->num_rows > 0):
                                while($renta = $res_activas->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid #eee;">
                                    <td style="padding: 10px;"><?php echo $renta['nombre_cliente']; ?></td>
                                    <td style="padding: 10px;"><?php echo $renta['fecha_entrada']; ?></td>
                                    <td style="padding: 10px; text-align: center;">
                                        <a href="procesar_devolucion.php?id_renta=<?php echo $renta['id_renta']; ?>" 
                                           style="text-decoration: none; background: #e67e22; color: white; padding: 5px 12px; border-radius: 4px; font-size: 12px;">
                                           Recibir
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile;
                            else: ?>
                                <tr><td colspan="3" style="padding: 15px; text-align: center;">No hay devoluciones pendientes.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($paso_actual == 2): ?>
            <div class="paso-container">
                <div class="carrito-resumen">
                    <strong>Cliente Seleccionado:</strong> ID #<?php echo $_SESSION['renta_cliente_id']; ?> 
                    <a href="rentas.php?accion=limpiar" style="color: #e74c3c; margin-left: 15px; font-size: 13px; text-decoration: none; font-weight: bold;">(Cambiar Cliente o Cancelar)</a>
                </div>

                <h3>Paso 2: Catálogo de Películas</h3>
                <p>Busca y agrega las películas al ticket. Películas en carrito: <strong><?php echo count($_SESSION['renta_carrito_pelis']); ?></strong></p>

                <div class="table-section" style="margin-top: 20px;">
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Título</th>
                                    <th>Año</th>
                                    <th>Género</th>
                                    <th>Precio</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($res_peliculas && $res_peliculas->num_rows > 0) {
                                    while ($peli = $res_peliculas->fetch_assoc()) {
                                        // 1. Validar si la película ya está en el carrito temporal
                                        $en_carrito = in_array($peli['id_peli'], $_SESSION['renta_carrito_pelis']);
                                        
                                        // 2. NUEVO: Validar si el cliente ya tiene esta película rentada en su casa
                                        $ya_rentada = in_array($peli['id_peli'], $pelis_pendientes_cliente);
                                        
                                        echo "<tr>";
                                        echo "<td class='col-title'><strong>" . $peli['nombre_peli'] . "</strong></td>";
                                        echo "<td>" . $peli['year_peli'] . "</td>";
                                        echo "<td><span class='badge badge-time'>" . $peli['categoria'] . "</span></td>";
                                        echo "<td class='col-price'>$" . number_format((float)$peli['precio'], 2, '.', '') . "</td>";
                                        echo "<td>";
                                        
                                        // 3. Lógica de botones
                                        if ($ya_rentada) {
                                            // Si la tiene en casa, mostramos advertencia y no dejamos rentar
                                            echo "<span style='color: #e67e22; font-weight: bold; font-size: 13px;'><span class='material-symbols-outlined' style='vertical-align: middle; font-size: 18px;'>warning</span> En préstamo</span>";
                                        } elseif ($en_carrito) {
                                            // Si ya la agregó al carrito actual
                                            echo "<span style='color: #2ecc71; font-weight: bold; font-size: 13px;'><span class='material-symbols-outlined' style='vertical-align: middle; font-size: 18px;'>check_circle</span> Agregada</span>";
                                        } else {
                                            // Si está libre para rentar
                                            echo "<form action='procesar_renta_temp.php' method='POST' style='margin:0;'>
                                                    <input type='hidden' name='accion' value='agregar_peli'>
                                                    <input type='hidden' name='id_peli' value='" . $peli['id_peli'] . "'>
                                                    <button type='submit' class='btn-siguiente' style='padding: 6px 12px; font-size: 13px; background-color: #3498db;'><span class='material-symbols-outlined' style='font-size: 16px; vertical-align: middle;'>add_shopping_cart</span> Agregar</button>
                                                  </form>";
                                        }
                                        
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='5' class='table-empty-msg'>No hay películas en el catálogo.</td></tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <div style="margin-top: 30px; text-align: right;">
                    <?php if(count($_SESSION['renta_carrito_pelis']) > 0): ?>
                        <a href="rentas.php?checkout=true" class="btn-siguiente" style="font-size: 16px; padding: 12px 25px;">Ir a Cobrar (Paso 3) <span class="material-symbols-outlined" style="vertical-align: middle;">arrow_forward</span></a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($paso_actual == 3): ?>
            <div class="paso-container">
                <h3>Paso 3: Confirmación de Renta</h3>
                
                <?php
                // 1. Obtener nombre del cliente
                $id_cliente = $_SESSION['renta_cliente_id'];
                $res_cliente = $conexion->query("SELECT nombre_cliente FROM clientes WHERE id_cliente = $id_cliente");
                $nombre_cliente = $res_cliente->fetch_assoc()['nombre_cliente'];

                // 2. Traer los datos de las películas seleccionadas y sumar el total
                $ids_pelis = implode(",", $_SESSION['renta_carrito_pelis']);
                $sql_resumen = "SELECT nombre_peli, precio FROM peliculas WHERE id_peli IN ($ids_pelis)";
                $res_resumen = $conexion->query($sql_resumen);
                
                $total_pagar = 0;
                $fecha_hoy = date('Y-m-d');
                // Sugerimos 3 días por defecto, pero ahora será editable
                $fecha_sugerida = date('Y-m-d', strtotime($fecha_hoy. ' + 3 days')); 
                ?>

                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 20px;">
                    <h4 style="margin-top:0; border-bottom: 2px solid #3498db; padding-bottom: 10px;">Resumen del Ticket</h4>
                    <p><strong>Cliente:</strong> <?php echo $nombre_cliente; ?></p>
                    <p><strong>Fecha de Salida:</strong> <?php echo $fecha_hoy; ?></p>
                    
                    <ul style="list-style-type: none; padding-left: 0; margin-top: 15px;">
                        <?php 
                        if ($res_resumen) {
                            while ($peli = $res_resumen->fetch_assoc()) {
                                echo "<li style='padding: 5px 0; border-bottom: 1px dashed #ccc;'>
                                        <span class='material-symbols-outlined' style='font-size: 14px; vertical-align: middle;'>movie</span> 
                                        " . $peli['nombre_peli'] . " 
                                        <span style='float: right;'>$" . number_format((float)$peli['precio'], 2, '.', '') . "</span>
                                      </li>";
                                $total_pagar += (float)$peli['precio'];
                            }
                        }
                        ?>
                    </ul>
                    
                    <div style="text-align: right; font-size: 20px; margin-top: 15px;">
                        <strong>Total a Cobrar: <span style="color: #2ecc71;">$<?php echo number_format($total_pagar, 2, '.', ''); ?></span></strong>
                    </div>
                </div>

                <form action="finalizar_renta.php" method="POST" style="background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #e0e0e0;">
                    
                    <div style="margin-bottom: 20px; text-align: right;">
                        <label for="fecha_entrada" style="font-size: 16px; font-weight: bold; margin-right: 10px;">¿Cuándo debe devolver las películas?</label>
                        <input type="date" id="fecha_entrada" name="fecha_entrada" value="<?php echo $fecha_sugerida; ?>" min="<?php echo $fecha_hoy; ?>" required style="padding: 10px; font-size: 16px; border-radius: 5px; border: 1px solid #ccc; cursor: pointer;">
                    </div>

                    <div style="text-align: right;">
                        <a href="rentas.php" class="btn-cancelar-renta" style="font-size: 15px;">Volver al Catálogo</a>
                        
                        <input type="hidden" name="total_pagar" value="<?php echo $total_pagar; ?>">
                        <input type="hidden" name="fecha_salida" value="<?php echo $fecha_hoy; ?>">
                        
                        <button type="submit" class="btn-siguiente" style="font-size: 16px; padding: 12px 25px;">
                            <span class="material-symbols-outlined" style="vertical-align: middle;">done_all</span> Confirmar Transacción
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <?php if ($paso_actual == 4): ?>
            <div class="paso-container">
                <h3>Devoluciones Pendientes</h3>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Fecha Límite</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Consulta para ver solo rentas activas
                        $sql_activas = "SELECT r.id_renta, c.nombre_cliente, r.fecha_entrada 
                                        FROM tb_renta r 
                                        JOIN clientes c ON r.id_cliente = c.id_cliente 
                                        WHERE r.estado = 'En renta'";
                        $res_activas = $conexion->query($sql_activas);
                        
                        while($renta = $res_activas->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $renta['nombre_cliente']; ?></td>
                            <td><?php echo $renta['fecha_entrada']; ?></td>
                            <td>
                                <a href="procesar_devolucion.php?id_renta=<?php echo $renta['id_renta']; ?>" class="btn-siguiente">Recibir</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <div class="modal-overlay" id="modalOverlayCliente" onclick="cerrarModalCliente()"></div>
    <div class="modal-box" id="modalBoxCliente">
        <div class="modal-header">
            <h3>Registrar Nuevo Cliente</h3>
            <span class="material-symbols-outlined btn-cerrar-modal" onclick="cerrarModalCliente()">close</span>
        </div>
        
        <form action="guardar_cliente.php" method="POST" class="modal-form">
            <div class="form-group">
                <label for="nombre_cliente">Nombre Completo</label>
                <input type="text" id="nombre_cliente" name="nombre_cliente" placeholder="Ej. Juan Pérez" required maxlength="50">
            </div>

            <div class="form-group">
                <label for="telefono">Teléfono</label>
                <input type="number" id="telefono" name="telefono" placeholder="Ej. 5512345678" required>
            </div>

            <div class="form-group">
                <label for="direccion_cliente">Dirección</label>
                <input type="text" id="direccion_cliente" name="direccion_cliente" placeholder="Ej. Calle Falsa 123, Col. Centro" required maxlength="120">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancelar" onclick="cerrarModalCliente()">Cancelar</button>
                <button type="submit" class="btn-guardar" style="background: #9b59b6;">Guardar y Seleccionar</button>
            </div>
        </form>
    </div>

    <script>
        // Funciones para abrir y cerrar el modal del cliente
        function abrirModalCliente() {
            document.getElementById('modalOverlayCliente').classList.add('active');
            document.getElementById('modalBoxCliente').classList.add('active');
        }
        function cerrarModalCliente() {
            document.getElementById('modalOverlayCliente').classList.remove('active');
            document.getElementById('modalBoxCliente').classList.remove('active');
        }

        // Si hay un mensaje de éxito, lo ocultamos después de 3 segundos
        setTimeout(function() {
            var alert = document.querySelector('.bg-success'); // O el div que creamos arriba
            if (alert) {
                alert.style.display = 'none';
            }
        }, 3000);
    </script>
</body>
</html>