<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'conexion.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico de Login</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h1 { color: #333; }
        h2 { color: #1976d2; margin-top: 20px; }
        .info-box {
            background: #e3f2fd;
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #1976d2;
            border-radius: 4px;
        }
        .error-box {
            background: #ffebee;
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #c62828;
            border-radius: 4px;
            color: #c62828;
        }
        .success-box {
            background: #e8f5e9;
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #2e7d32;
            border-radius: 4px;
            color: #2e7d32;
        }
        code {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 3px;
            font-family: monospace;
            display: block;
            margin: 10px 0;
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        table th, table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        table th {
            background: #f5f5f5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Diagnóstico de Login</h1>

        <h2>1. Estado de la Conexión</h2>
        <?php
        if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
            echo '<div class="success-box">✓ Conexión a la base de datos: OK</div>';
            echo '<code>Host: ' . htmlspecialchars($conn->get_server_info()) . '</code>';
        } else {
            echo '<div class="error-box">✗ Error de conexión: ' . (isset($conn) ? $conn->connect_error : 'No definida') . '</div>';
        }
        ?>

        <h2>2. Tabla de Usuarios</h2>
        <?php
        if (isset($conn) && $conn instanceof mysqli) {
            $tablaExiste = $conn->query("SHOW TABLES LIKE 'usuarios'");
            if ($tablaExiste && $tablaExiste->num_rows > 0) {
                echo '<div class="success-box">✓ Tabla usuarios existe</div>';
                
                // Estructura de la tabla
                $struktur = $conn->query("DESCRIBE usuarios");
                if ($struktur) {
                    echo '<h3>Estructura:</h3>';
                    echo '<table>';
                    echo '<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th></tr>';
                    while ($row = $struktur->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['Field']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['Type']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['Null']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['Key']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['Default'] ?? 'N/A') . '</td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                }

                // Contar usuarios
                $countResult = $conn->query("SELECT COUNT(*) as total FROM usuarios");
                if ($countResult) {
                    $count = $countResult->fetch_assoc();
                    echo '<div class="info-box">Total de usuarios registrados: ' . $count['total'] . '</div>';
                }

                // Listar usuarios (sin contraseñas)
                $usuarios = $conn->query("SELECT id, usuario, correo, rol FROM usuarios LIMIT 10");
                if ($usuarios && $usuarios->num_rows > 0) {
                    echo '<h3>Usuarios (primeros 10):</h3>';
                    echo '<table>';
                    echo '<tr><th>ID</th><th>Usuario</th><th>Correo</th><th>Rol</th></tr>';
                    while ($row = $usuarios->fetch_assoc()) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($row['id']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['usuario']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['correo']) . '</td>';
                        echo '<td>' . htmlspecialchars($row['rol'] ?? 'N/A') . '</td>';
                        echo '</tr>';
                    }
                    echo '</table>';
                }
            } else {
                echo '<div class="error-box">✗ Tabla usuarios no existe</div>';
            }
        }
        ?>

        <h2>3. Prueba de Login Manual</h2>
        <div class="info-box">
            <form method="POST" action="depurar_inicio_sesion.php">
                <div style="margin: 10px 0;">
                    <label for="usuario">Usuario o Correo:</label><br>
                    <input type="text" id="usuario" name="usuario" style="width: 100%; padding: 8px;" placeholder="Ej: admin">
                </div>
                <div style="margin: 10px 0;">
                    <label for="contrasena">Contraseña:</label><br>
                    <input type="password" id="contrasena" name="contrasena" style="width: 100%; padding: 8px;">
                </div>
                <button type="submit" style="padding: 10px 20px; background: #1976d2; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    Probar Login
                </button>
            </form>
        </div>

        <h2>4. Configuración de Sesiones</h2>
        <?php
        $sessionConfig = array(
            'session.save_handler' => ini_get('session.save_handler'),
            'session.save_path' => ini_get('session.save_path'),
            'session.gc_maxlifetime' => ini_get('session.gc_maxlifetime'),
            'session.cookie_lifetime' => ini_get('session.cookie_lifetime'),
            'session.cookie_httponly' => ini_get('session.cookie_httponly'),
            'session.cookie_samesite' => ini_get('session.cookie_samesite'),
            'session.use_strict_mode' => ini_get('session.use_strict_mode'),
        );
        echo '<table>';
        echo '<tr><th>Parámetro</th><th>Valor</th></tr>';
        foreach ($sessionConfig as $param => $value) {
            echo '<tr><td><code>' . htmlspecialchars($param) . '</code></td><td><code>' . htmlspecialchars($value) . '</code></td></tr>';
        }
        echo '</table>';
        ?>

        <h2>5. Log de Errores</h2>
        <?php
        $logFile = __DIR__ . '/error_log.txt';
        if (file_exists($logFile)) {
            echo '<div class="success-box">✓ Archivo de log encontrado</div>';
            $logContent = file_get_contents($logFile);
            $lines = array_slice(explode("\n", $logContent), -20); // Últimas 20 líneas
            echo '<code>' . htmlspecialchars(implode("\n", $lines)) . '</code>';
        } else {
            echo '<div class="info-box">No hay log de errores aún (se creará cuando ocurra un error)</div>';
        }
        ?>

        <h2>6. Información del Servidor</h2>
        <?php
        echo '<table>';
        echo '<tr><th>Parámetro</th><th>Valor</th></tr>';
        echo '<tr><td>PHP Version</td><td>' . phpversion() . '</td></tr>';
        echo '<tr><td>MySQLi Version</td><td>' . (isset($conn) ? $conn->server_info : 'N/A') . '</td></tr>';
        echo '<tr><td>Sistema Operativo</td><td>' . php_uname() . '</td></tr>';
        echo '<tr><td>Directorio actual</td><td>' . __DIR__ . '</td></tr>';
        echo '</table>';
        ?>

        <div style="margin-top: 30px; text-align: center;">
            <a href="iniciarSesion.php" style="padding: 10px 20px; background: #388e3c; color: white; text-decoration: none; border-radius: 4px; display: inline-block;">
                Ir a Login Normal
            </a>
        </div>
    </div>
</body>
</html>
