<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

iniciarSesion();

// Si ya está autenticado, redirigir según rol
if (estaAutenticado()) {
    $rol = $_SESSION['rol'];
    switch ($rol) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'profesor':
            header('Location: profesor/dashboard.php');
            break;
        case 'alumno':
            header('Location: alumno/dashboard.php');
            break;
        default:
            cerrarSesion();
    }
    exit;
}

$error = '';

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = limpiar($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Por favor, complete todos los campos';
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("
                SELECT u.*, 
                       CASE 
                           WHEN u.rol = 'alumno' THEN a.nombre_completo
                           WHEN u.rol = 'profesor' THEN p.nombre_completo
                           ELSE 'Administrador'
                       END as nombre_completo
                FROM usuarios u
                LEFT JOIN alumnos a ON u.rol = 'alumno' AND u.referencia_id = a.id
                LEFT JOIN profesores p ON u.rol = 'profesor' AND u.referencia_id = p.id
                WHERE u.username = ? AND u.activo = 1
            ");
            $stmt->execute([$username]);
            $usuario = $stmt->fetch();
            
            if ($usuario && password_verify($password, $usuario['password'])) {
                // Login exitoso
                $_SESSION['user_id'] = $usuario['id'];
                $_SESSION['username'] = $usuario['username'];
                $_SESSION['rol'] = $usuario['rol'];
                $_SESSION['referencia_id'] = $usuario['referencia_id'];
                $_SESSION['nombre'] = $usuario['nombre_completo'];
                
                // Actualizar último acceso
                $updateStmt = $db->prepare("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id = ?");
                $updateStmt->execute([$usuario['id']]);
                
                // Redirigir según rol
                switch ($usuario['rol']) {
                    case 'admin':
                        header('Location: admin/dashboard.php');
                        break;
                    case 'profesor':
                        header('Location: profesor/dashboard.php');
                        break;
                    case 'alumno':
                        header('Location: alumno/dashboard.php');
                        break;
                }
                exit;
            } else {
                $error = 'Usuario o contraseña incorrectos';
            }
        } catch (PDOException $e) {
            $error = 'Error de conexión. Intente nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SotilloNotas</title>
    
    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <i class="fas fa-graduation-cap fa-3x mb-3"></i>
                <h1>SotilloNotas</h1>
                <p>Complejo Educativo "Antonio José Sotillo"</p>
            </div>
            
            <div class="login-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate>
                    <div class="form-floating mb-3">
                        <input type="text" class="form-control" id="username" name="username" 
                               placeholder="Usuario" required autofocus>
                        <label for="username">
                            <i class="fas fa-user me-2"></i>Usuario
                        </label>
                        <div class="invalid-feedback">
                            Por favor ingrese su usuario
                        </div>
                    </div>
                    
                    <div class="form-floating mb-4">
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Contraseña" required>
                        <label for="password">
                            <i class="fas fa-lock me-2"></i>Contraseña
                        </label>
                        <div class="invalid-feedback">
                            Por favor ingrese su contraseña
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-login w-100">
                        <i class="fas fa-sign-in-alt me-2"></i>Iniciar Sesión
                    </button>
                </form>
                
                <div class="mt-4 text-center">
                    <small class="text-muted">
                        <i class="fas fa-info-circle me-1"></i>
                        Credenciales de prueba: <strong>admin</strong> / <strong>sotillo2024</strong>
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Validación de formulario
        (function() {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
</body>
</html>
