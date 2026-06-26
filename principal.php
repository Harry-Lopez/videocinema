<?php
// 1. Incluimos archivo de conexión existente
include("conexion.php");

session_start();

// Si la variable de sesión está vacía, significa que no ha pasado por el login
if (!isset($_SESSION['id_usuario'])) {
    // Lo expulsamos directo al login para que no pueda ver los datos
    header("Location: seccion.php");
    exit();
}

// ==========================================
// 2. CONSULTAS PARA LAS TARJETAS (KPIs)
// ==========================================

// KPI 1: Rentados Hoy (Filtrado por empleado)
$query_hoy = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM tb_renta WHERE fecha_salida = CURDATE() AND id_empleado = " . $_SESSION['id_usuario']);
$data_hoy = mysqli_fetch_assoc($query_hoy);
$rentados_hoy = $data_hoy['total'] ?? 0;

// KPI 2: Retrasados (Filtrado por empleado)
$query_atrasados = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM tb_renta WHERE estado = 'Atrasado' AND id_empleado = " . $_SESSION['id_usuario']);
$data_atrasados = mysqli_fetch_assoc($query_atrasados);
$retrasados = $data_atrasados['total'] ?? 0;

// KPI 3: Nuevos Clientes (Filtrado por empleado)
$query_clientes = mysqli_query($conexion, "SELECT COUNT(DISTINCT nombre_cliente) AS total FROM tb_renta WHERE fecha_salida = CURDATE() AND id_empleado = " . $_SESSION['id_usuario']);
$data_clientes = mysqli_fetch_assoc($query_clientes);
$nuevos_clientes = $data_clientes['total'] ?? 0;

// KPI 4: Total Inventario (Este NO cambia, porque el inventario de películas es el mismo para toda la tienda)
$query_inventario = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM peliculas");
$data_inventario = mysqli_fetch_assoc($query_inventario);
$total_inventario = $data_inventario['total'] ?? 0;


// ==========================================
// 3. CONSULTA: ACTIVIDAD RECIENTE (TABLA)
// Añadimos la condición WHERE para filtrar por empleado
// ==========================================
$query_actividad = "SELECT r.id_renta, r.nombre_cliente, p.nombre_peli, r.fecha_salida, r.estado 
                    FROM tb_renta r
                    INNER JOIN peliculas p ON r.id_pelicula = p.id_peli
                    WHERE r.id_empleado = " . $_SESSION['id_usuario'] . "
                    ORDER BY r.id_renta DESC LIMIT 6";
$result_actividad = mysqli_query($conexion, $query_actividad);


// ==========================================
// 4. CONSULTA: PRÓXIMAS DEVOLUCIONES
// Usamos AND porque ya existía un WHERE antes
// ==========================================
$query_devoluciones = "SELECT r.id_renta, p.nombre_peli, r.fecha_entrada 
                    FROM tb_renta r
                    INNER JOIN peliculas p ON r.id_pelicula = p.id_peli
                    WHERE r.estado = 'En renta' AND r.id_empleado = " . $_SESSION['id_usuario'] . "
                    ORDER BY r.fecha_entrada ASC LIMIT 3";
$result_devoluciones = mysqli_query($conexion, $query_devoluciones);


// ==========================================
// 5. CONSULTA: ALERTAS DE RETRASO
// Usamos AND también para sumar el filtro
// ==========================================
$query_alertas = "SELECT r.id_renta, p.nombre_peli, r.fecha_entrada 
                FROM tb_renta r
                INNER JOIN peliculas p ON r.id_pelicula = p.id_peli
                WHERE r.estado = 'Atrasado' AND r.id_empleado = " . $_SESSION['id_usuario'] . "
                ORDER BY r.fecha_entrada DESC LIMIT 3";
$result_alertas = mysqli_query($conexion, $query_alertas);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control</title>
    <link rel="icon" type="image/png" href="img/logito-removeb.png">
    <link rel="stylesheet" href="css/principal.css">
    <link rel="stylesheet" href="css/iconos.css" />
</head>

<body>

    <div class="container">
        <aside class="sidebar">


            <div class="logo">
                <span class="material-symbols-outlined">movie</span>
                <h2>CINECLIC</h2>
            </div>
            <div class="menu">
    <a href="principal.php" class="menu-link">
        <span class="material-symbols-outlined">dashboard</span> Principal
    </a>

    <?php if ($_SESSION['puesto'] == 'Gerente'): ?>
        
        <a href="empleados.php" class="menu-link">
            <span class="material-symbols-outlined">group</span> Empleados
        </a>
        
        <a href="proveedores.php" class="menu-link">
            <span class="material-symbols-outlined">local_shipping</span> Proveedores
        </a>

        <a href="inventario.php" class="menu-link">
            <span class="material-symbols-outlined">inventory_2</span> Inventario (Ver)
        </a>

    <?php elseif ($_SESSION['puesto'] == 'Ventas' || $_SESSION['puesto'] == 'Cajero'): ?>
        
        <a href="rentas.php" class="menu-link">
            <span class="material-symbols-outlined">point_of_sale</span> Rentar Película
        </a>

        <a href="inventario.php" class="menu-link">
            <span class="material-symbols-outlined">inventory_2</span> Inventario
        </a>

    <?php endif; ?>
    
    <a href="cerrar_sesion.php" class="menu-link la-ultima">
        <span class="material-symbols-outlined">logout</span> Cerrar Sesión
    </a>
</div>
        </aside>

        <main class="main-content">
            <header class="header">
                <span class="material-symbols-outlined menu-toggle">menu</span>
                <div class="search-bar">
                    <span class="material-symbols-outlined">search</span>
                    <input type="text" placeholder="Buscar Cliente, Película o Ticket...">
                </div>

                <div class="user-info-box">
                    <div class="user-avatar">
                        <span class="material-symbols-outlined">account_circle</span>
                    </div>
                    <div class="user-details">
                        <span class="user-name"><?php echo $_SESSION['nombre']; ?></span>
                        <small class="user-role"><?php echo $_SESSION['puesto']; ?></small>
                    </div>
                </div>
            </header>

            <h1 class="page-title">Panel de Control General</h1>

            <section class="kpi-container">
                <div class="kpi-card">
                    <span class="material-symbols-outlined icon blue">confirmation_number</span>
                    <div class="kpi-info">
                        <p>Rentados Hoy:</p>
                        <h3><?php echo $rentados_hoy; ?></h3>
                    </div>
                </div>
                <div class="kpi-card">
                    <span class="material-symbols-outlined icon red">schedule</span>
                    <div class="kpi-info">
                        <p>Retrasados:</p>
                        <h3><?php echo $retrasados; ?></h3>
                    </div>
                </div>
                <div class="kpi-card">
                    <span class="material-symbols-outlined icon green">person_add</span>
                    <div class="kpi-info">
                        <p>Nuevos Clientes:</p>
                        <h3><?php echo $nuevos_clientes; ?></h3>
                    </div>
                </div>
                <div class="kpi-card">
                    <span class="material-symbols-outlined icon dark-green">database</span>
                    <div class="kpi-info">
                        <p>Total Inventario:</p>
                        <h3><?php echo number_format($total_inventory ?? $total_inventario); ?></h3>
                    </div>
                </div>
            </section>

            <div class="dashboard-grid">

                <section class="table-section">
                    <h3>ACTIVIDAD RECIENTE</h3>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ticket</th>
                                    <th>Cliente</th>
                                    <th>Película</th>
                                    <th>Tipo</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result_actividad && mysqli_num_rows($result_actividad) > 0): ?>
                                    <?php while ($row = mysqli_fetch_assoc($result_actividad)): ?>
                                        <tr>
                                            <td><strong>#R<?php echo $row['id_renta']; ?></strong></td>
                                            <td><?php echo htmlspecialchars($row['nombre_cliente']); ?></td>
                                            <td><?php echo htmlspecialchars($row['nombre_peli']); ?></td>
                                            <td>Renta</td>
                                            <td><?php echo date('d/m/Y', strtotime($row['fecha_salida'])); ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = ($row['estado'] == 'Atrasado') ? 'badge-retro' : 'badge-time';
                                                ?>
                                                <span class="badge <?php echo $badgeClass; ?>">
                                                    <?php echo $row['estado']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" style="text-align:center;">No hay actividad registrada.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <aside class="right-panels">
                    <div class="side-panel-card">
                        <h3>PRÓXIMAS DEVOLUCIONES</h3>
                        <ul>
                            <?php if ($result_devoluciones && mysqli_num_rows($result_devoluciones) > 0): ?>
                                <?php while ($dev = mysqli_fetch_assoc($result_devoluciones)): ?>
                                    <li>
                                        <span><strong>#R<?php echo $dev['id_renta']; ?></strong> - <?php echo htmlspecialchars($dev['nombre_peli']); ?></span>
                                        <span class="date-text"><?php echo date('d/m/Y', strtotime($dev['fecha_entrada'])); ?></span>
                                    </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li><span class="date-text">Sin devoluciones pendientes.</span></li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <div class="side-panel-card">
                        <h3>ALERTAS DE RETRASO</h3>
                        <ul>
                            <?php if ($result_alertas && mysqli_num_rows($result_alertas) > 0): ?>
                                <?php while ($alert = mysqli_fetch_assoc($result_alertas)): ?>
                                    <li>
                                        <span><strong>#R<?php echo $alert['id_renta']; ?></strong> - <?php echo htmlspecialchars($alert['nombre_peli']); ?></span>
                                        <div class="action-alert">
                                            <span class="date-text text-red"><?php echo date('d/m/Y', strtotime($alert['fecha_entrada'])); ?></span>
                                            <a href="#" class="btn-avisar">Avisar</a>
                                        </div>
                                    </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li><span class="date-text">Sin alertas de retraso.</span></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </aside>

            </div>
        </main>
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const menuToggle = document.querySelector('.menu-toggle');
            const sidebar = document.querySelector('.sidebar');
            const menuLinks = document.querySelectorAll('.menu a');

            // 1. Abrir o cerrar el menú al presionar el botón de hamburguesa
            menuToggle.addEventListener('click', function(e) {
                e.stopPropagation(); // Evita que este clic cuente como "fuera" del menú
                sidebar.classList.toggle('open');
            });

            // 2. Cerrar automáticamente al dar clic en cualquier opción interna del menú
            menuLinks.forEach(link => {
                link.addEventListener('click', function() {
                    sidebar.classList.remove('open');
                });
            });

            // 3. CAPTURA DE CLIC FUERA (Tu nueva función estrella)
            document.addEventListener('click', function(e) {
                // Verificamos si la sidebar está abierta (pantallas chicas)
                if (sidebar.classList.contains('open')) {

                    // Si el clic NO fue dentro de la sidebar Y TAMPOCO en el botón de abrir...
                    if (!sidebar.contains(e.target) && !menuToggle.contains(e.target)) {

                        // Bloqueamos CUALQUIER otra acción (como clics en botones del fondo)
                        e.preventDefault();
                        e.stopPropagation();

                        // Cerramos el menú
                        sidebar.classList.remove('open');
                    }
                }
            }, true); // El 'true' activa la fase de captura, asegurando que interceptamos el clic antes que nadie más
        });
    </script>
</body>

</html>