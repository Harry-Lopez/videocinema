<?php
include("conexion.php");
session_start();

// Validar que el usuario tenga una sesión activa
if (!isset($_SESSION['nombre'])) {
    header("Location: index.php");
    exit();
}

$accion = isset($_GET['accion']) ? $_GET['accion'] : '';

// Recolección y saneamiento de datos reales del formulario de empleados.php
$nombre_empleado = $conexion->real_escape_string($_POST['nombre_empleado']);
$edad            = intval($_POST['edad']);
$telefono        = $conexion->real_escape_string($_POST['telefono']); // Se maneja como string por si ponen espacios/guiones
$salario         = floatval($_POST['salario']); // Float por si lleva decimales
$puesto          = $conexion->real_escape_string($_POST['puesto']);
$horario         = $conexion->real_escape_string($_POST['horario']);

// Datos opcionales del sistema (manejo correcto de nulos)
$usuario  = !empty($_POST['usuario']) ? "'" . $conexion->real_escape_string($_POST['usuario']) . "'" : "NULL";
$password = !empty($_POST['password']) ? "'" . $conexion->real_escape_string($_POST['password']) . "'" : "NULL";

// ==========================================
// ACCIÓN: GUARDAR NUEVO EMPLEADO
// ==========================================
if ($accion == 'guardar') {
    
    // Insertamos solo los campos que existen actualmente en tu formulario HTML de empleados.php
    $sql_insert = "INSERT INTO empleados (nombre_empleado, edad, telefono, puesto, salario, horario, usuario, password) 
                VALUES ('$nombre_empleado', $edad, '$telefono', '$puesto', $salario, '$horario', $usuario, $password)";
    
    if ($conexion->query($sql_insert) === TRUE) {
        header("Location: empleados.php?msg=agregado");
        exit();
    } else {
        echo "Error al registrar en la Base de Datos: " . $conexion->error;
    }

// ==========================================
// ACCIÓN: EDITAR EMPLEADO EXISTENTE
// ==========================================
} elseif ($accion == 'editar') {
    $id_empleado = intval($_POST['id_empleado']);

    $sql_update = "UPDATE empleados SET 
                    nombre_empleado = '$nombre_empleado', 
                    edad = $edad, 
                    telefono = '$telefono', 
                    puesto = '$puesto', 
                    salario = $salario, 
                    horario = '$horario', 
                    usuario = $usuario, 
                    password = $password 
                    WHERE id_empleado = $id_empleado";

    if ($conexion->query($sql_update) === TRUE) {
        header("Location: empleados.php?msg=actualizado");
        exit();
    } else {
        echo "Error al actualizar en la Base de Datos: " . $conexion->error;
    }
}

$conexion->close();
?>