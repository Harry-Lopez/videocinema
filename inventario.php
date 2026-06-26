<?php
include("conexion.php");
session_start();

if (!isset($_SESSION['nombre'])) {
    header("Location: index.php");
    exit();
}

// 1. Consulta principal para listar todas las películas en la tabla
$sql = "SELECT * FROM peliculas";
$resultado = $conexion->query($sql);

// 2. LÓGICA DE EDICIÓN: Detectar ID en la URL para abrir el modal de modificar
$mostrar_modal_editar = false;
$peli_editar = [];

if (isset($_GET['editar_id'])) {
    $id_editar = intval($_GET['editar_id']);
    $sql_buscar = "SELECT * FROM peliculas WHERE id_peli = $id_editar";
    $res_buscar = $conexion->query($sql_buscar);
    
    if ($res_buscar->num_rows > 0) {
        $peli_editar = $res_buscar->fetch_assoc();
        $mostrar_modal_editar = true;
    }
}

// 3. LÓGICA DE ELIMINACIÓN: Detectar ID en la URL para abrir el modal flotante personalizado de confirmación
$mostrar_modal_eliminar = false;
$id_eliminar = 0;
$nombre_eliminar = "";

if (isset($_GET['eliminar_id'])) {
    $id_eliminar = intval($_GET['eliminar_id']);
    $sql_borrar_info = "SELECT nombre_peli FROM peliculas WHERE id_peli = $id_eliminar";
    $res_borrar_info = $conexion->query($sql_borrar_info);
    
    if ($res_borrar_info->num_rows > 0) {
        $peli_borrar = $res_borrar_info->fetch_assoc();
        $nombre_eliminar = $peli_borrar['nombre_peli'];
        $mostrar_modal_eliminar = true; // Activamos bandera para abrir el modal de confirmación personalizado
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario de Películas - CineClic</title>
    <link rel="stylesheet" href="css/inventario.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="css/iconos.css" />
</head>
<body>

    <?php if (isset($_GET['msg'])): ?>
        <div class="toast-notification" id="toastMsg">
            <?php 
                if($_GET['msg'] == 'agregada') echo "¡Película añadida con éxito!";
                if($_GET['msg'] == 'actualizada') echo "¡Cambios guardados correctamente!";
                if($_GET['msg'] == 'eliminada') echo "¡Película eliminada del sistema!";
            ?>
        </div>
        <script>
            setTimeout(() => {
                const toast = document.getElementById('toastMsg');
                if(toast) toast.style.display = 'none';
                window.history.replaceState({}, document.title, "inventario.php");
            }, 3000);
        </script>
    <?php endif; ?>

    <div class="container">
        
        <aside class="sidebar" id="sidebarMenu">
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

        <div class="main-content">
            
            <header class="header">
                <div class="header-left">
                    <span class="material-symbols-outlined menu-toggle">menu</span>
                    <div class="search-bar">
                        <span class="material-symbols-outlined">search</span>
                        <input type="text" placeholder="Buscar Cliente, Película o Ticket...">
                    </div>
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

            <div class="inventory-headline-block">
                <div class="headline-text">
                    <h2>Inventario de Catálogo</h2>
                    <p>Consulta, edita o añade títulos al sistema.</p>
                </div>
                <button class="btn-añadir" onclick="abrirModalAdd()">
                    <span class="material-symbols-outlined">add</span>
                    Nueva Película
                </button>
            </div>

            <div class="table-section">
                <h3>Películas Registradas</h3>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Año</th>
                                <th>Género / Categoría</th>
                                <th>Clasificación</th>
                                <th>Idioma</th>
                                <th>Precio Renta</th>
                                <th>Director</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            if ($resultado->num_rows > 0) {
                                while ($row = $resultado->fetch_assoc()) {
                                    if (!$row || !isset($row['id_peli'])) {
                                        continue; 
                                    }

                                    echo "<tr>";
                                    echo "<td class='col-id'>#<strong>" . $row['id_peli'] . "</strong></td>";
                                    echo "<td class='col-title'>" . $row['nombre_peli'] . "</td>";
                                    echo "<td>" . $row['year_peli'] . "</td>";
                                    echo "<td><span class='badge badge-time'>" . $row['categoria'] . "</span></td>";
                                    echo "<td>" . $row['clasificacion'] . "</td>";
                                    echo "<td>" . $row['idioma'] . "</td>";
                                    echo "<td class='col-price'>$" . number_format((float)$row['precio'], 2, '.', '') . "</td>";
                                    echo "<td>" . $row['director'] . "</td>";
                                    echo "<td>
                                            <div class='actions-container'>
                                                <a href='inventario.php?editar_id=" . $row['id_peli'] . "' class='btn-action-edit' title='Editar'>
                                                    <span class='material-symbols-outlined'>edit</span>
                                                </a>
                                                <a href='inventario.php?eliminar_id=" . $row['id_peli'] . "' class='btn-action-delete' title='Eliminar'>
                                                    <span class='material-symbols-outlined'>delete</span>
                                                </a>
                                            </div>
                                            </td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='9' class='table-empty-msg'>No hay películas registradas en el inventario actualmente.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <div class="modal-overlay" id="modalOverlayAdd" onclick="cerrarModalAdd()"></div>
    <div class="modal-box" id="modalBoxAdd">
        <div class="modal-header">
            <h3>Añadir Nueva Película</h3>
            <span class="material-symbols-outlined btn-cerrar-modal" onclick="cerrarModalAdd()">close</span>
        </div>
        
        <form action="guardar_pelicula.php" method="POST" class="modal-form">
            <div class="form-group">
                <label for="nombre_peli">Título de la Película</label>
                <input type="text" id="nombre_peli" name="nombre_peli" placeholder="Ej. Interstellar" required maxlength="50">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="year_peli">Año de Estreno</label>
                    <input type="number" id="year_peli" name="year_peli" placeholder="Ej. 2014" required min="1800" max="2030">
                </div>
                <div class="form-group">
                    <label for="precio">Precio de Renta ($)</label>
                    <input type="number" id="precio" name="precio" placeholder="Ej. 45.00" required step="0.01" min="0">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="categoria">Género / Categoría</label>
                    <select id="categoria" name="categoria" required>
                        <option value="" disabled selected>Selecciona uno...</option>
                        <option value="Sci-Fi">Sci-Fi</option>
                        <option value="Crimen">Crimen</option>
                        <option value="Animación">Animación</option>
                        <option value="Drama">Drama</option>
                        <option value="Terror">Terror</option>
                        <option value="Acción">Acción</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="clasificacion">Clasificación</label>
                    <select id="clasificacion" name="clasificacion" required>
                        <option value="" disabled selected>Selecciona...</option>
                        <option value="AA">AA</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="B15">B15</option>
                        <option value="C">C</option>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="idioma">Idioma</label>
                    <input type="text" id="idioma" name="idioma" placeholder="Ej. Español" required maxlength="20">
                </div>
                <div class="form-group">
                    <label for="id_proveedor">ID Proveedor</label>
                    <input type="number" id="id_proveedor" name="id_proveedor" placeholder="Ej. 1" required min="1">
                </div>
            </div>

            <div class="form-group">
                <label for="director">Director</label>
                <input type="text" id="director" name="director" placeholder="Ej. Christopher Nolan" required maxlength="50">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancelar" onclick="cerrarModalAdd()">Cancelar</button>
                <button type="submit" class="btn-guardar">Guardar Película</button>
            </div>
        </form>
    </div>


    <div class="modal-overlay <?php if($mostrar_modal_editar) echo 'active'; ?>" id="modalOverlayEdit" onclick="cerrarModalPlano()"></div>
    <div class="modal-box <?php if($mostrar_modal_editar) echo 'active'; ?>" id="modalBoxEdit">
        <div class="modal-header">
            <h3>Modificar Datos de la Película #<?php echo isset($peli_editar['id_peli']) ? $peli_editar['id_peli'] : ''; ?></h3>
            <span class="material-symbols-outlined btn-cerrar-modal" onclick="cerrarModalPlano()">close</span>
        </div>
        
        <form action="editar_peli.php" method="POST" class="modal-form">
            <input type="hidden" name="id_peli" value="<?php echo isset($peli_editar['id_peli']) ? $peli_editar['id_peli'] : ''; ?>">

            <div class="form-group">
                <label>Título de la Película</label>
                <input type="text" name="nombre_peli" value="<?php echo isset($peli_editar['nombre_peli']) ? $peli_editar['nombre_peli'] : ''; ?>" required maxlength="50">
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Año de Estreno</label>
                    <input type="number" name="year_peli" value="<?php echo isset($peli_editar['year_peli']) ? $peli_editar['year_peli'] : ''; ?>" required min="1800" max="2030">
                </div>
                <div class="form-group">
                    <label>Precio de Renta ($)</label>
                    <input type="number" name="precio" value="<?php echo isset($peli_editar['precio']) ? number_format((float)$peli_editar['precio'], 2, '.', '') : ''; ?>" required step="0.01" min="0">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Género / Categoría</label>
                    <select name="categoria" required>
                        <?php $cat = isset($peli_editar['categoria']) ? $peli_editar['categoria'] : ''; ?>
                        <option value="Sci-Fi" <?php if($cat == 'Sci-Fi') echo 'selected'; ?>>Sci-Fi</option>
                        <option value="Crimen" <?php if($cat == 'Crimen') echo 'selected'; ?>>Crimen</option>
                        <option value="Animación" <?php if($cat == 'Animación') echo 'selected'; ?>>Animación</option>
                        <option value="Drama" <?php if($cat == 'Drama') echo 'selected'; ?>>Drama</option>
                        <option value="Terror" <?php if($cat == 'Terror') echo 'selected'; ?>>Terror</option>
                        <option value="Acción" <?php if($cat == 'Acción') echo 'selected'; ?>>Acción</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Clasificación</label>
                    <select name="clasificacion" required>
                        <?php $clas = isset($peli_editar['clasificacion']) ? $peli_editar['clasificacion'] : ''; ?>
                        <option value="AA" <?php if($clas == 'AA') echo 'selected'; ?>>AA</option>
                        <option value="A" <?php if($clas == 'A') echo 'selected'; ?>>A</option>
                        <option value="B" <?php if($clas == 'B') echo 'selected'; ?>>B</option>
                        <option value="B15" <?php if($clas == 'B15') echo 'selected'; ?>>B15</option>
                        <option value="C" <?php if($clas == 'C') echo 'selected'; ?>>C</option>
                    </select>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>Idioma</label>
                    <input type="text" name="idioma" value="<?php echo isset($peli_editar['idioma']) ? $peli_editar['idioma'] : ''; ?>" required maxlength="20">
                </div>
                <div class="form-group">
                    <label>ID Proveedor</label>
                    <input type="number" name="id_proveedor" value="<?php echo isset($peli_editar['id_proveedor']) ? $peli_editar['id_proveedor'] : ''; ?>" required min="1">
                </div>
            </div>

            <div class="form-group">
                <label>Director</label>
                <input type="text" name="director" value="<?php echo isset($peli_editar['director']) ? $peli_editar['director'] : ''; ?>" required maxlength="50">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancelar" onclick="cerrarModalPlano()">Cancelar</button>
                <button type="submit" class="btn-guardar" style="background-color: #3498db;">Actualizar Cambios</button>
            </div>
        </form>
    </div>


    <div class="modal-overlay <?php if($mostrar_modal_eliminar) echo 'active'; ?>" id="modalOverlayDelete" onclick="cerrarModalPlano()"></div>
    <div class="modal-box <?php if($mostrar_modal_eliminar) echo 'active'; ?>" id="modalBoxDelete">
        <div class="modal-header-delete">
            <span class="material-symbols-outlined icon-alert-modal">warning</span>
            <h3>¿Confirmar Eliminación?</h3>
        </div>
        <div class="modal-body-delete">
            <p>Estás a punto de borrar la película: <strong>"<?php echo $nombre_eliminar; ?>"</strong> (ID #<?php echo $id_eliminar; ?>).</p>
            <p class="text-warning-sub">Esta acción alterará permanentemente el catálogo y no se puede deshacer.</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn-cancelar" onclick="cerrarModalPlano()">No, Cancelar</button>
            <a href="eliminar_peli.php?id=<?php echo $id_eliminar; ?>" class="btn-confirmar-delete">Sí, Eliminar</a>
        </div>
    </div>


    <script>
        // Ventana Añadir
        function abrirModalAdd() {
            document.getElementById('modalOverlayAdd').classList.add('active');
            document.getElementById('modalBoxAdd').classList.add('active');
        }
        function cerrarModalAdd() {
            document.getElementById('modalOverlayAdd').classList.remove('active');
            document.getElementById('modalBoxAdd').classList.remove('active');
        }

        // Para cerrar Editar o Eliminar, reiniciamos la URL limpiando los parámetros GET
        function cerrarModalPlano() {
            window.location.href = 'inventario.php';
        }
    </script>

</body>
</html>