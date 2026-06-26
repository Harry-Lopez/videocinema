<?php
// Iniciamos la sesión en el servidor antes de cualquier HTML
session_start();

include("conexion.php"); 

$error = ""; // Variable para guardar mensajes de error si se equivoca

// Verificamos si el usuario presionó el botón de ingresar
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Tomamos los datos enviados por el formulario (ajusta los 'name' si los llamaste diferente)
    $usuario = mysqli_real_escape_string($conexion, $_POST['usuario']);
    $password = mysqli_real_escape_string($conexion, $_POST['password']);
    
    // Hacemos la consulta para buscar al empleado por su usuario y contraseña
    $query = "SELECT id_empleado, nombre_empleado, puesto FROM empleados WHERE usuario = '$usuario' AND password = '$password'";
    $resultado = mysqli_query($conexion, $query);
    
    // Si encontró una coincidencia exacta (un registro)
    if (mysqli_num_rows($resultado) == 1) {
        $datos_empleado = mysqli_fetch_assoc($resultado);
        
        // Guardamos los datos clave dentro de la memoria de la sesión
        $_SESSION['id_usuario'] = $datos_empleado['id_empleado'];
        $_SESSION['nombre'] = $datos_empleado['nombre_empleado'];
        $_SESSION['puesto'] = $datos_empleado['puesto'];
        
        // Redirigimos de inmediato al panel de control
        header("Location: principal.php");
        exit();
    } else {
        // Si no coincide, preparamos un mensaje de error
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Inicio Seccion</title>
    <link rel="stylesheet" href="css/contrasena.css">
</head>

<body>
    <div class="contenedor-form">
        <h2>Inicio de sección</h2>

        <form action="seccion.php" method="POST">
            <div class="grupo-input">
                <label>Nombre:</label>
                <input type="text" name="usuario" required>
            </div>
            <div class="grupo-input">
                <label>Contraseña:</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit" class="btn-guardar">Ingresar</button>
            <a href="../index.html" class="btn-cancelar" style="display: block; text-align: center; margin-top: 10px; text-decoration: none;">Regresar al Inicio</a>
        </form>
    </div>
    <?php if(!empty($error)) { echo "<p style='color:red;'>$error</p>"; } ?>
</body>

</html>