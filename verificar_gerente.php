<?php
include("conexion.php");
session_start();

// 1. Verificar que se haya enviado una contraseña y exista una sesión activa
if (!isset($_POST['pass_gerente']) || !isset($_SESSION['id_usuario'])) {
    header("Location: empleados.php");
    exit();
}

$pass_ingresada = $_POST['pass_gerente'];
$id_gerente = intval($_SESSION['id_usuario']); // Convertimos a entero por seguridad

// 2. Buscar la contraseña real del usuario que está intentando hacer la acción
$stmt = $conexion->prepare("SELECT password FROM empleados WHERE id_empleado = ?");
$stmt->bind_param("i", $id_gerente);
$stmt->execute();
$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    // 3. Comparación estricta de la contraseña de la BD con la ingresada
    if ($row['password'] === $pass_ingresada) {
        $tipo = $_POST['tipo_accion'];
        $id = isset($_POST['id_destino']) ? intval($_POST['id_destino']) : 0;
        
        // Si todo coincide, le damos acceso al formulario correspondiente
        if ($tipo == 'editar' && $id > 0) {
            header("Location: empleados.php?auth_success=true&editar_id=$id");
        } else {
            header("Location: empleados.php?auth_success=true&nuevo=true");
        }
        exit();
    } else {
        // Contraseña incorrecta -> Mandamos alerta por la URL
        header("Location: empleados.php?msg=error_pass");
        exit();
    }
} else {
    header("Location: empleados.php?msg=error_pass");
    exit();
}
?>