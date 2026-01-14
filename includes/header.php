<?php
// Evitar incluir el header más de una vez
if (defined('HEADER_INCLUDED')) return;
define('HEADER_INCLUDED', true);

// Determina la ruta base de los assets (Imágenes, CSS)
$base_path = isset($is_subdir) && $is_subdir ? '../' : '';

// Variable para el título dinámico
$page_title = $page_title ?? 'Danta 11 | Odontología';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/Style.css">
    <link rel="icon" href="<?php echo $base_path; ?>Imagens/logo/logo.png" type="image/x-icon">
    
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/calendar.css">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $base_path; ?>css/auth.css">
</head>

<body>

    <header>
        <div class="container__header">
            <div class="log">
                <a href="<?php echo $base_path; ?>index.php">
                    <img src="<?php echo $base_path; ?>Imagens/logo/Imagotipo_Danta11_RGB (1) (2).png" alt="Logo Danta 11 Orthodontics">
                </a>
            </div>

            <div class="menu">
                <nav>
                    <ul>
                        <li><a href="<?php echo $base_path; ?>index.php">Inicio</a></li>
                        <li><a href="<?php echo $base_path; ?>info.php">Sobre</a></li>
                        <li><a href="<?php echo $base_path; ?>index.php#services">Servicios</a></li>
                        <li><a href="<?php echo $base_path; ?>index.php#ubicacion">Ubicación</a></li>
                    </ul>
                </nav>

                <a href="<?php echo $base_path; ?>index.php#schedule" class="btn__quote">Agenda Cita</a>

                <div class="SocialMedia">
                    <a href="https://www.instagram.com/danta11.orthodontics" target="_blank">
                        <img src="<?php echo $base_path; ?>Imagens/Social/instagram (1).png" alt="Instagram">
                    </a>

                    <a href="#">
                        <img src="<?php echo $base_path; ?>Imagens/Social/facebook.png" alt="Facebook">
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main>