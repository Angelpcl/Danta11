<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';

session_start();
$auth = new Auth();
$auth->checkAdmin(); // Verifica autenticación y rol admin

$db = new Database();
$conn = $db->connect();

// --- Obtener datos para el dashboard ---
try {
    // Total de Pacientes (rol_id diferente de 1)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM usuarios WHERE rol_id != 1");
    $total_users = $stmt->fetch()['total'];

    // Total de Citas Programadas (Futuras)
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM citas WHERE estado = 'programada' AND fecha >= CURDATE()");
    $stmt->execute();
    $total_appointments = $stmt->fetch()['total'];

    // Últimos 5 Usuarios Registrados (solo pacientes)
    $stmt = $conn->query("SELECT id, username, nombre_completo, creado_en FROM usuarios WHERE rol_id != 1 ORDER BY creado_en DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();

} catch (PDOException $e) {
    // Si la conexión o consulta falla, muestra un error en el dashboard
    $error = "Error al cargar datos del dashboard: " . $e->getMessage();
    $total_users = 0;
    $total_appointments = 0;
    $recent_users = [];
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Danta 11</title>
    <link rel="stylesheet" href="../../css/user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="../../Imagens/logo/logo.png" type="image/x-icon">
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Danta 11</h2>
                <p>Panel de Administración</p>
            </div>
            <nav>
                <ul>
                    <li class="active"><a href="#"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="patients.php"><i class="fas fa-users"></i> Pacientes</a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                    <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
                    <li><a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>Bienvenido, <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
            </header>
            
            <?php if (isset($error) && $error): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="stats">
                <div class="stat-card">
                    <h3><?php echo $total_users; ?></h3>
                    <p>Pacientes Registrados</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $total_appointments; ?></h3>
                    <p>Citas Programadas</p>
                </div>
            </div>

            <section class="content-section">
                <h2>Usuarios Recientes</h2>
                <div style="overflow-x: auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Usuario</th>
                                <th>Fecha Registro</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recent_users) > 0): ?>
                                <?php foreach ($recent_users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['nombre_completo'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($user['creado_en'])); ?></td>
                                    <td>
                                        <a href="view_patient.php?id=<?php echo $user['id']; ?>" class="btn-action" style="background-color: #3498db; padding: 6px 10px;">Ver Historial</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5">No hay usuarios recientes para mostrar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>