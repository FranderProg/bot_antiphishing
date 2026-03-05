<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Verificar autenticación (básica)
iniciarSesion();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$db = getDB();
$añoId = isset($_GET['año_id']) ? intval($_GET['año_id']) : 0;

if ($añoId > 0) {
    try {
        $stmt = $db->prepare("SELECT id, nombre FROM materias WHERE año_id = ? AND activo = 1 ORDER BY nombre");
        $stmt->execute([$añoId]);
        $materias = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $materias]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error de base de datos']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'ID de año inválido']);
}
?>
