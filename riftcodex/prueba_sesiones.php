<?php
require_once __DIR__ . '/servicios/sesion.php';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba de Sesiones</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h1 { color: #333; }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #1976d2;
            border-radius: 4px;
        }
        .success { color: #2e7d32; }
        .error { color: #c62828; }
        code {
            background: #f5f5f5;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Prueba de Sesiones - Rift Codex</h1>
        
        <div class="info-box">
            <strong>ID de Sesión:</strong><br>
            <code><?php echo session_id(); ?></code>
        </div>

        <?php
        // Establecer variable de prueba
        if (!isset($_SESSION['test_counter'])) {
            $_SESSION['test_counter'] = 0;
        }
        $_SESSION['test_counter']++;
        $_SESSION['test_time'] = date('H:i:s');
        $_SESSION['test_device'] = $_SERVER['HTTP_USER_AGENT'];
        ?>

        <div class="info-box">
            <strong>Contador de Sesión:</strong> <?php echo $_SESSION['test_counter']; ?><br>
            <strong>Última actualización:</strong> <?php echo $_SESSION['test_time']; ?><br>
            <strong>Dispositivo:</strong> <?php echo substr($_SESSION['test_device'], 0, 60); ?>...
        </div>

        <div class="info-box">
            <h3>Información del Servidor:</h3>
            <p><code>PHP Version:</code> <?php echo phpversion(); ?></p>
            <p><code>Session Handler:</code> <?php echo ini_get('session.save_handler'); ?></p>
            <p><code>Session Path:</code> <?php echo session_save_path(); ?></p>
            <p><code>Upload Temp Dir:</code> <?php echo ini_get('upload_tmp_dir') ?: 'Predeterminado'; ?></p>
        </div>

        <div class="info-box">
            <h3>Verificación de Cookies:</h3>
            <?php
            if (isset($_COOKIE[session_name()])) {
                echo '<p class="success">✓ Cookie de sesión detectada</p>';
                echo '<code>' . substr($_COOKIE[session_name()], 0, 30) . '...</code>';
            } else {
                echo '<p class="error">✗ Cookie de sesión NO detectada</p>';
            }
            ?>
        </div>

        <div class="info-box">
            <h3>Instrucciones:</h3>
            <ol>
                <li>Abre esta página desde tu PC y desde tu teléfono</li>
                <li>En ambos dispositivos, deberías ver <strong>diferentes IDs de sesión</strong></li>
                <li>Si el contador aumenta al recargar la página = <span class="success">✓ Sesión funciona</span></li>
                <li>Si el contador se reinicia = <span class="error">✗ Problema identificado</span></li>
                <li>Ahora intenta hacer login desde ambos dispositivos</li>
            </ol>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <button onclick="location.reload()" style="padding: 10px 20px; background: #1976d2; color: white; border: none; border-radius: 4px; cursor: pointer;">
                Recargar Página
            </button>
            <a href="iniciarSesion.php" style="margin-left: 10px; padding: 10px 20px; background: #388e3c; color: white; text-decoration: none; border-radius: 4px; display: inline-block;">
                Ir a Login
            </a>
        </div>
    </div>
</body>
</html>
