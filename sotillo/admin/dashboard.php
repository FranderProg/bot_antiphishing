<?php
$pageTitle = 'Dashboard Administración';
require_once '../includes/header.php';
verificarRol(['admin']);

// Obtener estadísticas
$db = getDB();

// Total de alumnos activos
$stmt = $db->query("SELECT COUNT(*) as total FROM alumnos WHERE activo = 1");
$totalAlumnos = $stmt->fetch()['total'];

// Total de profesores activos
$stmt = $db->query("SELECT COUNT(*) as total FROM profesores WHERE activo = 1");
$totalProfesores = $stmt->fetch()['total'];

// Total de materias activas
$stmt = $db->query("SELECT COUNT(*) as total FROM materias WHERE activo = 1");
$totalMaterias = $stmt->fetch()['total'];

// Total de asignaciones del año actual
$añoEscolar = getAñoEscolarActual();
$stmt = $db->prepare("SELECT COUNT(*) as total FROM asignaciones WHERE año_escolar = ?");
$stmt->execute([$añoEscolar]);
$totalAsignaciones = $stmt->fetch()['total'];

// Últimas actividades (últimos alumnos registrados)
$stmt = $db->query("
    SELECT a.nombre_completo, a.cedula, año.nombre as año_nombre, s.nombre as seccion, a.created_at
    FROM alumnos a
    JOIN años_academicos año ON a.año_id = año.id
    JOIN secciones s ON a.seccion_id = s.id
    WHERE a.activo = 1
    ORDER BY a.created_at DESC
    LIMIT 5
");
$ultimosAlumnos = $stmt->fetchAll();
?>

<div class="dashboard-wrapper">
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-graduation-cap me-2"></i>SotilloNotas</h4>
            <p>Panel de Administración</p>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="active">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="alumnos.php">
                    <i class="fas fa-user-graduate"></i>
                    <span>Alumnos</span>
                </a>
            </li>
            <li>
                <a href="profesores.php">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Profesores</span>
                </a>
            </li>
            <li>
                <a href="materias.php">
                    <i class="fas fa-book"></i>
                    <span>Materias</span>
                </a>
            </li>
            <li>
                <a href="años.php">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Años Académicos</span>
                </a>
            </li>
            <li>
                <a href="secciones.php">
                    <i class="fas fa-layer-group"></i>
                    <span>Secciones</span>
                </a>
            </li>
            <li>
                <a href="asignaciones.php">
                    <i class="fas fa-tasks"></i>
                    <span>Asignaciones</span>
                </a>
            </li>
            <li>
                <a href="notas.php">
                    <i class="fas fa-chart-line"></i>
                    <span>Notas</span>
                </a>
            </li>
            <li>
                <a href="promocion.php">
                    <i class="fas fa-level-up-alt"></i>
                    <span>Promoción</span>
                </a>
            </li>
        </ul>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="user-details">
                    <h6><?php echo $usuario['nombre']; ?></h6>
                    <p>Administrador</p>
                </div>
            </div>
            <a href="../logout.php" class="btn btn-danger btn-sm w-100">
                <i class="fas fa-sign-out-alt me-2"></i>Cerrar Sesión
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="top-navbar">
            <h1 class="page-title">Dashboard</h1>
            <div>
                <span class="text-muted">Año Escolar: <strong><?php echo $añoEscolar; ?></strong></span>
            </div>
        </div>
        
        <div class="content-area">
            <!-- Estadísticas -->
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="icon bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h3><?php echo $totalAlumnos; ?></h3>
                        <p>Alumnos Activos</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #10b981;">
                        <div class="icon bg-success bg-opacity-10 text-success">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h3><?php echo $totalProfesores; ?></h3>
                        <p>Profesores Activos</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #f59e0b;">
                        <div class="icon bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-book"></i>
                        </div>
                        <h3><?php echo $totalMaterias; ?></h3>
                        <p>Materias Registradas</p>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="stat-card" style="border-left-color: #8b5cf6;">
                        <div class="icon bg-info bg-opacity-10 text-info">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h3><?php echo $totalAsignaciones; ?></h3>
                        <p>Asignaciones Activas</p>
                    </div>
                </div>
            </div>
            
            <!-- Últimos Alumnos Registrados -->
            <div class="row">
                <div class="col-12">
                    <div class="table-card fade-in">
                        <div class="table-card-header">
                            <h5><i class="fas fa-clock me-2"></i>Últimos Alumnos Registrados</h5>
                            <a href="alumnos.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye me-2"></i>Ver Todos
                            </a>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Nombre Completo</th>
                                        <th>Cédula</th>
                                        <th>Año</th>
                                        <th>Sección</th>
                                        <th>Fecha de Registro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ultimosAlumnos)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                                No hay alumnos registrados
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($ultimosAlumnos as $alumno): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-user-circle text-primary me-2"></i>
                                                    <strong><?php echo $alumno['nombre_completo']; ?></strong>
                                                </td>
                                                <td><?php echo $alumno['cedula']; ?></td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo $alumno['año_nombre']; ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary">Sección <?php echo $alumno['seccion']; ?></span>
                                                </td>
                                                <td>
                                                    <i class="fas fa-calendar me-2 text-muted"></i>
                                                    <?php echo formatearFecha($alumno['created_at'], 'd/m/Y H:i'); ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Accesos Rápidos -->
            <div class="row mt-4">
                <div class="col-12">
                    <h5 class="mb-3"><i class="fas fa-bolt me-2"></i>Accesos Rápidos</h5>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="alumnos.php" class="text-decoration-none">
                        <div class="stat-card text-center">
                            <div class="icon bg-primary bg-opacity-10 text-primary mx-auto">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <h6 class="mt-3 mb-0">Registrar Alumno</h6>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="asignaciones.php" class="text-decoration-none">
                        <div class="stat-card text-center">
                            <div class="icon bg-success bg-opacity-10 text-success mx-auto">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                            <h6 class="mt-3 mb-0">Asignar Materias</h6>
                        </div>
                    </a>
                </div>
                <div class="col-md-4 mb-3">
                    <a href="notas.php" class="text-decoration-none">
                        <div class="stat-card text-center">
                            <div class="icon bg-warning bg-opacity-10 text-warning mx-auto">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <h6 class="mt-3 mb-0">Ver Notas</h6>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>

<?php require_once '../includes/footer.php'; ?>
