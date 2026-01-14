<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';

session_start();
$auth = new Auth();
$auth->checkAdmin(); // Verifica rol admin

$db = new Database();
$conn = $db->connect();

$error = '';
$patients = [];

try {
    // Obtener todos los usuarios con rol de paciente (rol_id != 1)
    $stmt = $conn->query("SELECT id, username, nombre_completo, email, telefono, creado_en FROM usuarios WHERE rol_id != 1 ORDER BY nombre_completo ASC");
    $patients = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error al cargar la lista de pacientes: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Pacientes - Danta 11 Admin</title>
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
                    <li><a href="index.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li class="active"><a href="#"><i class="fas fa-users"></i> Pacientes</a></li>
                    <li><a href="appointments.php"><i class="fas fa-calendar-alt"></i> Citas</a></li>
                    <li><a href="#"><i class="fas fa-cog"></i> Configuración</a></li>
                    <li><a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>Gestión de Pacientes</h1>
            </header>

            <?php if ($error): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <section class="content-section">
                <h2>Lista de Pacientes (<?php echo count($patients); ?>)</h2>
                
                <?php if (count($patients) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre Completo</th>
                                    <th>Email</th>
                                    <th>Teléfono</th>
                                    <th>Registrado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($patients as $patient): ?>
                                <tr>
                                    <td><?php echo $patient['id']; ?></td>
                                    <td><?php echo htmlspecialchars($patient['nombre_completo']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['email']); ?></td>
                                    <td><?php echo htmlspecialchars($patient['telefono']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($patient['creado_en'])); ?></td>
                                    <td>
                                        <a href="view_patient.php?id=<?php echo $patient['id']; ?>" class="btn-action" style="background-color: #3498db;">
                                            Ver Historial y Fotos
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No hay pacientes registrados en el sistema.</p>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>