<?php
require_once '../../config/database.php';
require_once '../../config/auth.php';

session_start();

$auth = new Auth();
$auth->checkAuth(); // Verifica autenticación

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'] ?? 0;
$message = '';
$error = '';

if (!$user_id) {
    header("Location: ../../auth/login.php");
    exit();
}

// Mapeo de tratamientos (reutilizado de admin/appointments.php)
function getTreatmentName($key) {
    $treatments = [
        'brackets' => 'Ortodoncia con Brackets',
        'alineadores' => 'Alineadores Transparentes',
        'limpieza' => 'Limpieza Dental (Profilaxis)',
        'caries' => 'Tratamiento de Caries',
        'rehabilitacion' => 'Rehabilitación Oral',
        'endodoncia' => 'Tratamiento de Conductos (Endodoncia)',
        'extracciones' => 'Extracciones Dentales',
        'odontopediatria' => 'Odontopediatría',
        'consulta' => 'Consulta' 
    ];
    return $treatments[$key] ?? $key;
}
$status_map = ['programada' => 'Programada', 'cancelada' => 'Cancelada', 'completada' => 'Completada'];


// --- Lógica de CANCELACIÓN de Cita (REGLA DE 1 HORA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel_appointment') {
    $cita_id = filter_var($_POST['cita_id'], FILTER_SANITIZE_NUMBER_INT);
    
    try {
        // La condición clave es: TIMESTAMPDIFF(MINUTE, NOW(), CONCAT(fecha, ' ', hora)) >= 60
        $stmt_cancel = $conn->prepare("
            UPDATE citas 
            SET estado = 'cancelada' 
            WHERE 
                id = :id 
                AND paciente_id = :user_id 
                AND estado = 'programada' 
                AND TIMESTAMPDIFF(MINUTE, NOW(), CONCAT(fecha, ' ', hora)) >= 60
        ");
        $stmt_cancel->execute([
            ':id' => $cita_id,
            ':user_id' => $user_id
        ]);
        
        if ($stmt_cancel->rowCount() > 0) {
            $message = "Cita cancelada exitosamente. Se aplicó la política de 1 hora de anticipación.";
        } else {
            $error = " No se pudo cancelar la cita. Las cancelaciones deben hacerse con al menos una hora (60 minutos) de anticipación.";
        }
    } catch (PDOException $e) {
        $error = " Error al procesar la cancelación: " . $e->getMessage();
    }
}


// --- Obtener citas del usuario logueado (Actualizadas) ---
$citas = [];
try {
    $stmt = $conn->prepare("SELECT * FROM citas WHERE paciente_id = :id ORDER BY fecha DESC, hora DESC");
    $stmt->bindParam(':id', $user_id);
    $stmt->execute();
    $citas = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = (isset($error) && $error) ? $error : "Error al cargar citas.";
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Mis Citas - Danta 11</title>
    <link rel="stylesheet" href="../../css/user.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" href="../../Imagens/logo/logo.png" type="image/x-icon">
</head>

<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Danta 11</h2>
                <p>Mi Cuenta</p>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-user"></i> Perfil</a></li>
                    <li class="active"><a href="#"><i class="fas fa-calendar"></i> Mis Citas</a></li>
                    <li><a href="../../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <header>
                <h1>Mis Citas Programadas</h1>
            </header>
            
            <?php if ($message): ?>
                <div class="alert-dash alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert-dash alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <section class="content-section">
                <h2>Historial de Citas</h2>
                <p class="info-note">Las citas solo se pueden cancelar con **al menos 60 minutos de anticipación**.</p>
                
                <?php if (count($citas) > 0): ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Tratamiento</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $now_datetime = new DateTime();
                                foreach ($citas as $cita): 
                                    $cita_datetime = new DateTime($cita['fecha'] . ' ' . $cita['hora']);
                                    $interval = $now_datetime->diff($cita_datetime);
                                    
                                    // Calcula la diferencia total en minutos
                                    $diff_minutes = ($interval->days * 24 * 60) + ($interval->h * 60) + $interval->i;
                                    
                                    $can_cancel = $cita['estado'] === 'programada' && $cita_datetime > $now_datetime && $diff_minutes >= 60;
                                ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($cita['fecha'])); ?></td>
                                    <td><?php echo date('H:i A', strtotime($cita['hora'])); ?></td>
                                    <td><?php echo htmlspecialchars(getTreatmentName($cita['tratamiento'])); ?></td>
                                    <td><span class="status-<?php echo htmlspecialchars($cita['estado']); ?>">
                                        <?php echo htmlspecialchars($status_map[$cita['estado']] ?? $cita['estado']); ?>
                                    </span></td>
                                    <td>
                                        <?php if ($can_cancel): ?>
                                            <form action="appointments.php" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas cancelar esta cita? La política requiere 60 minutos de anticipación.');">
                                                <input type="hidden" name="action" value="cancel_appointment">
                                                <input type="hidden" name="cita_id" value="<?php echo $cita['id']; ?>">
                                                <button type="submit" class="btn-action btn-cancel">Cancelar Cita</button>
                                            </form>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No tienes citas registradas en tu historial.</p>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>