<?php
/**
 * Funciones Auxiliares
 * Sistema SotilloNotas
 */

// Iniciar sesión si no está iniciada
function iniciarSesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Verificar si el usuario está autenticado
function estaAutenticado() {
    iniciarSesion();
    return isset($_SESSION['user_id']) && isset($_SESSION['rol']);
}

// Verificar rol del usuario
function verificarRol($rolesPermitidos) {
    iniciarSesion();
    
    if (!estaAutenticado()) {
        header('Location: /Sotillo/index.php');
        exit;
    }
    
    if (!in_array($_SESSION['rol'], $rolesPermitidos)) {
        header('Location: /Sotillo/index.php');
        exit;
    }
    
    return true;
}

// Obtener información del usuario actual
function getUsuarioActual() {
    iniciarSesion();
    
    if (!estaAutenticado()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'rol' => $_SESSION['rol'],
        'referencia_id' => $_SESSION['referencia_id'] ?? null,
        'nombre' => $_SESSION['nombre'] ?? ''
    ];
}

// Cerrar sesión
function cerrarSesion() {
    iniciarSesion();
    session_unset();
    session_destroy();
    header('Location: /Sotillo/index.php');
    exit;
}

// Sanitizar entrada de datos
function limpiar($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Formatear fecha
function formatearFecha($fecha, $formato = 'd/m/Y') {
    if (empty($fecha)) return '';
    $timestamp = strtotime($fecha);
    return date($formato, $timestamp);
}

// Calcular promedio de notas
function calcularPromedio($notas) {
    if (empty($notas)) return 0;
    return round(array_sum($notas) / count($notas), 2);
}

// Verificar si un alumno aprobó (todas las notas >= 10)
function verificarAprobacion($notas) {
    if (empty($notas)) return false;
    foreach ($notas as $nota) {
        if ($nota < 10) return false;
    }
    return true;
}

// Obtener nombre del turno según el año
function obtenerTurno($año) {
    return ($año >= 1 && $año <= 2) ? 'mañana' : 'tarde';
}

// Generar respuesta JSON
function jsonResponse($success, $message, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Validar cédula venezolana
function validarCedula($cedula) {
    // Formato: V-12345678 o E-12345678
    return preg_match('/^[VE]-\d{7,8}$/', $cedula);
}

// Obtener año escolar actual
function getAñoEscolarActual() {
    $mes = date('n');
    $año = date('Y');
    
    // Si estamos entre septiembre y diciembre, el año escolar es año-actual/año-siguiente
    if ($mes >= 9) {
        return $año . '-' . ($año + 1);
    } else {
        // Si estamos entre enero y agosto, el año escolar es año-anterior/año-actual
        return ($año - 1) . '-' . $año;
    }
}

// Generar nombre de usuario a partir del nombre completo
function generarUsername($nombreCompleto) {
    $partes = explode(' ', strtolower($nombreCompleto));
    if (count($partes) >= 2) {
        return $partes[0] . '.' . $partes[1];
    }
    return strtolower(str_replace(' ', '.', $nombreCompleto));
}

// Obtener clase de badge según la nota
function getNotaBadgeClass($nota) {
    if ($nota >= 18) return 'bg-success';
    if ($nota >= 14) return 'bg-primary';
    if ($nota >= 10) return 'bg-warning';
    return 'bg-danger';
}

// Obtener texto de estado según la nota
function getNotaEstado($nota) {
    if ($nota >= 10) return 'Aprobado';
    return 'Reprobado';
}
?>
