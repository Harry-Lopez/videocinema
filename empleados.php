<?php

include("conexion.php");
session_start();

// Candado 1: Que tenga sesión activa
if (!isset($_SESSION['nombre'])) {
    header("Location: index.php");
    exit();
}

// Candado 2: Seguridad de Rol. Si NO es Gerente, lo expulsamos a la página principal
if ($_SESSION['puesto'] !== 'Gerente') {
    header("Location: principal.php?error=no_autorizado");
    exit();
}

// 1. Consulta para la tabla original
$sql = "SELECT e.*, 
        (SELECT COUNT(*) FROM tb_renta r 
        WHERE r.id_empleado = e.id_empleado 
        AND r.fecha_salida >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AS ventas_mes 
        FROM empleados e";
$resultado = $conexion->query($sql);

// --- LÓGICA DE CONTROL DE VENTANAS (REPARADA E INTEGRADA) ---
$ver_candado_edit = false;
$ver_candado_add = false;
$ver_formulario_edit = false;
$ver_formulario_add = false; 
$id_auth = 0; 

// Caso 1: El gerente ya pasó la prueba de contraseña con éxito en verificar_gerente.php
if (isset($_GET['auth_success'])) {
    if (isset($_GET['editar_id'])) {
        $id_editar = intval($_GET['editar_id']);
        $res_p = $conexion->query("SELECT * FROM empleados WHERE id_empleado = $id_editar");
        if ($res_p && $res_p->num_rows > 0) {
            $emp_editar = $res_p->fetch_assoc();
            $ver_formulario_edit = true;
        }
    }
    if (isset($_GET['nuevo']) && $_GET['nuevo'] == 'true') {
        $ver_formulario_add = true;
    }
} 
// Caso 2: Apenas dieron clic en los botones de la interfaz, levantamos el candado
else {
    if (isset($_GET['pedir_auth_edit'])) {
        $id_auth = intval($_GET['pedir_auth_edit']);
        $ver_candado_edit = true;
    }
    if (isset($_GET['pedir_auth_add'])) {
        $ver_candado_add = true;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Personal - CineClic</title>
    <link rel="stylesheet" href="css/iconos.css" />
    <link rel="stylesheet" href="css/empleados.css">
</head>
<body>

    <?php if (isset($_GET['msg'])): ?>
        <div class="toast-notification" id="toastMsg">
            <?php 
                if($_GET['msg'] == 'agregado') echo "✅ Empleado registrado correctamente.";
                if($_GET['msg'] == 'actualizado') echo "✅ Información actualizada.";
                if($_GET['msg'] == 'error_pass') echo "❌ Contraseña de Gerente INCORRECTA.";
            ?>
        </div>
        <script>
            setTimeout(() => { 
                document.getElementById('toastMsg').style.display = 'none'; 
                window.history.replaceState({}, document.title, "empleados.php"); 
            }, 3000);
        </script>
    <?php endif; ?>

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

        <div class="main-content">
            <header class="header">
                <div class="header-left">
                    <span class="material-symbols-outlined menu-toggle">menu</span>
                    <div class="search-bar">
                        <span class="material-symbols-outlined">search</span>
                        <input type="text" placeholder="Buscar empleado...">
                    </div>
                </div>
                <div class="user-info-box">
                    <div class="user-avatar"><span class="material-symbols-outlined">account_circle</span></div>
                    <div class="user-details">
                        <span class="user-name"><?php echo $_SESSION['nombre']; ?></span>
                        <small class="user-role"><?php echo $_SESSION['puesto']; ?></small>
                    </div>
                </div>
            </header>

            <div class="inventory-headline-block">
                <div class="headline-text">
                    <h2>Gestión de Recursos Humanos</h2>
                    <p>Acceso restringido. Solo el Gerente puede modificar estos registros.</p>
                </div>
                <a href="empleados.php?pedir_auth_add=true" class="btn-añadir-link">
                    <span class="material-symbols-outlined">person_add</span> Registrar Empleado
                </a>
            </div>

            <div class="table-section">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Puesto</th>
                                <th>Salario</th>
                                <th>Usuario</th>
                                <th>Contraseña</th>
                                <th>Ventas Mes</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td>#<strong><?php echo $row['id_empleado']; ?></strong></td>
                                    <td><?php echo $row['nombre_empleado']; ?><br><small><?php echo $row['telefono']; ?></small></td>
                                    <td><span class="badge-puesto"><?php echo $row['puesto']; ?></span></td>
                                    <td class="col-price">$<?php echo number_format($row['salario'], 2); ?></td>
                                    <td><?php echo (!empty($row['usuario'])) ? $row['usuario'] : '---'; ?></td>
                                    <td><?php echo (!empty($row['password'])) ? '<span class="pass-mask">••••••••</span>' : '<span class="no-auth">No Autorizado</span>'; ?></td>
                                    <td>
                                        <div class="sales-bubble">
                                            <span><?php echo $row['ventas_mes']; ?></span>
                                            <small>Rentas</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="actions-container">
                                            <a href="empleados.php?pedir_auth_edit=<?php echo $row['id_empleado']; ?>" class="btn-action-edit">
                                                <span class="material-symbols-outlined">edit</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if ($ver_candado_edit || $ver_candado_add): ?>
    <div class="modal-overlay active">
        <div class="modal-box-auth">
            <div class="auth-header">
                <span class="material-symbols-outlined icon-shield">shield_person</span>
                <h3>Acceso Restringido</h3>
                <p>Por seguridad, ingresa tu clave de Gerente para continuar.</p>
            </div>
            <form action="verificar_gerente.php" method="POST" class="auth-form">
                <input type="hidden" name="id_destino" value="<?php echo ($ver_candado_edit) ? $id_auth : ''; ?>">
                <input type="hidden" name="tipo_accion" value="<?php echo ($ver_candado_edit) ? 'editar' : 'nuevo'; ?>">
                
                <input type="password" name="pass_gerente" placeholder="Escribe tu contraseña aquí..." required autofocus>
                
                <div class="modal-footer" style="padding:0; background:transparent; border:none; justify-content:center;">
                    <button type="button" class="btn-cancelar" onclick="window.location.href='empleados.php'">Cancelar</button>
                    <button type="submit" class="btn-confirmar-auth">Verificar</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($ver_formulario_add): ?>
    <div class="modal-overlay active">
        <div class="modal-box active big-modal">
            <div class="modal-header">
                <h3>Nuevo Registro de Empleado</h3>
                <span class="material-symbols-outlined btn-close" onclick="window.location.href='empleados.php'">close</span>
            </div>
            <form action="procesar_empleado.php?accion=guardar" method="POST" class="modal-form">
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre_empleado" required maxlength="50">
                </div>
                <div class="form-grid-3">
                    <div class="form-group"><label>Edad</label><input type="number" name="edad" required></div>
                    <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" required></div>
                    <div class="form-group"><label>Salario</label><input type="number" name="salario" required></div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Puesto</label>
                        <select name="puesto" required>
                            <option value="Cajero">Cajero</option>
                            <option value="Gerente">Gerente</option>
                            <option value="Limpieza">Limpieza</option>
                            <option value="Ventas">Ventas</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Horario</label><input type="text" name="horario" required></div>
                </div>
                <div class="credenciales-box">
                    <p>Acceso al Sistema (Opcional)</p>
                    <div class="form-grid-2">
                        <div class="form-group"><label>Usuario</label><input type="text" name="usuario"></div>
                        <div class="form-group"><label>Contraseña</label><input type="text" name="password"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancelar" onclick="window.location.href='empleados.php'">Cancelar</button>
                    <button type="submit" class="btn-guardar">Registrar Ahora</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($ver_formulario_edit): ?>
    <div class="modal-overlay active">
        <div class="modal-box active big-modal">
            <div class="modal-header">
                <h3>Editando a: <?php echo $emp_editar['nombre_empleado']; ?></h3>
                <span class="material-symbols-outlined btn-close" onclick="window.location.href='empleados.php'">close</span>
            </div>
            <form action="procesar_empleado.php?accion=editar" method="POST" class="modal-form">
                <input type="hidden" name="id_empleado" value="<?php echo $emp_editar['id_empleado']; ?>">
                
                <div class="form-group">
                    <label>Nombre Completo</label>
                    <input type="text" name="nombre_empleado" value="<?php echo $emp_editar['nombre_empleado']; ?>" required>
                </div>
                <div class="form-grid-3">
                    <div class="form-group"><label>Edad</label><input type="number" name="edad" value="<?php echo $emp_editar['edad']; ?>"></div>
                    <div class="form-group"><label>Teléfono</label><input type="text" name="telefono" value="<?php echo $emp_editar['telefono']; ?>"></div>
                    <div class="form-group"><label>Salario</label><input type="number" name="salario" value="<?php echo $emp_editar['salario']; ?>"></div>
                </div>
                <div class="form-grid-2">
                    <div class="form-group"><label>Puesto</label>
                        <select name="puesto">
                            <option value="Cajero" <?php if($emp_editar['puesto']=='Cajero') echo 'selected'; ?>>Cajero</option>
                            <option value="Gerente" <?php if($emp_editar['puesto']=='Gerente') echo 'selected'; ?>>Gerente</option>
                            <option value="Limpieza" <?php if($emp_editar['puesto']=='Limpieza') echo 'selected'; ?>>Limpieza</option>
                            <option value="Ventas" <?php if($emp_editar['puesto']=='Ventas') echo 'selected'; ?>>Ventas</option>
                        </select>
                    </div>
                    <div class="form-group"><label>Horario</label><input type="text" name="horario" value="<?php echo $emp_editar['horario']; ?>"></div>
                </div>
                <div class="credenciales-box">
                    <p>Credenciales (Visibles para el Gerente)</p>
                    <div class="form-grid-2">
                        <div class="form-group"><label>Usuario</label><input type="text" name="usuario" value="<?php echo $emp_editar['usuario']; ?>"></div>
                        <div class="form-group"><label>Contraseña</label><input type="text" name="password" value="<?php echo $emp_editar['password']; ?>"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancelar" onclick="window.location.href='empleados.php'">Cancelar</button>
                    <button type="submit" class="btn-guardar" style="background-color: #3498db;">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

</body>
</html>