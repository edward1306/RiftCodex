<?php
require_once __DIR__ . '/servicios/sesion.php';

// Reporte completo de errores
error_reporting(E_ALL);
ini_set('display_errors', RIFTCODEX_IS_LOCAL ? '1' : '0');
ini_set('log_errors', 1);

// Configurar sesiones

include 'servicios/autorizacion.php';
include 'conexion.php';

// Función para loguear
function debug_log($message) {
    $logFile = __DIR__ . '/error_log.txt';
    file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] " . $message . "\n", FILE_APPEND);
}

debug_log("=== INICIO DE PROCESAR LOGIN DEBUG ===");
debug_log("REQUEST METHOD: " . $_SERVER['REQUEST_METHOD']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // 1. Verificar variables POST
        debug_log("Usuario recibido: " . (isset($_POST['usuario']) ? "SÍ" : "NO"));
        debug_log("Contraseña recibida: " . (isset($_POST['contrasena']) ? "SÍ" : "NO"));

        $usuario_correo = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
        $contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

        debug_log("Usuario (trimmed): " . $usuario_correo);
        debug_log("Contraseña length: " . strlen($contrasena));

        // 2. Validación básica
        if (empty($usuario_correo) || empty($contrasena)) {
            debug_log("ERROR: Usuario o contraseña vacíos");
            $_SESSION['error'] = 'Usuario/correo y contraseña son requeridos.';
            header("Location: diagnostico.php");
            exit();
        }

        // 3. Verificar conexión
        if (!isset($conn) || !($conn instanceof mysqli)) {
            debug_log("ERROR: Conexión no inicializada");
            $_SESSION['error'] = 'Error de conexión a la base de datos.';
            header("Location: diagnostico.php");
            exit();
        }

        debug_log("Conexión OK: " . $conn->server_info);

        // 4. Verificar tabla usuarios
        $tableCheck = $conn->query("SHOW TABLES LIKE 'usuarios'");
        if (!$tableCheck || $tableCheck->num_rows == 0) {
            debug_log("ERROR: Tabla usuarios no existe");
            $_SESSION['error'] = 'Tabla de usuarios no existe en la base de datos.';
            header("Location: diagnostico.php");
            exit();
        }

        debug_log("Tabla usuarios verificada");

        // 5. Verificar estructura de tabla
        $usaColumnaRol = false;
        $checkRol = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'rol'");
        if ($checkRol && $checkRol->num_rows > 0) {
            $usaColumnaRol = true;
            debug_log("Columna 'rol' existe");
        } else {
            debug_log("Columna 'rol' no existe, intentando crear...");
            $addRolQuery = "ALTER TABLE usuarios ADD COLUMN rol VARCHAR(20) NOT NULL DEFAULT 'user'";
            if (!$conn->query($addRolQuery)) {
                debug_log("ADVERTENCIA: No se pudo agregar columna rol: " . $conn->error);
            } else {
                $usaColumnaRol = true;
                debug_log("Columna 'rol' agregada exitosamente");
            }
        }

        // 6. Preparar y ejecutar consulta
        $sqlLogin = $usaColumnaRol
            ? "SELECT id, usuario, correo, contrasena, rol FROM usuarios WHERE usuario = ? OR correo = ?"
            : "SELECT id, usuario, correo, contrasena FROM usuarios WHERE usuario = ? OR correo = ?";

        debug_log("SQL: " . $sqlLogin);

        $stmt = $conn->prepare($sqlLogin);
        if (!$stmt) {
            debug_log("ERROR en prepare: " . $conn->error);
            $_SESSION['error'] = 'Error en la búsqueda del usuario: ' . $conn->error;
            header("Location: diagnostico.php");
            exit();
        }

        debug_log("Statement preparado OK");

        $stmt->bind_param("ss", $usuario_correo, $usuario_correo);
        debug_log("Parámetros vinculados");

        if (!$stmt->execute()) {
            debug_log("ERROR en execute: " . $stmt->error);
            $_SESSION['error'] = 'Error al ejecutar búsqueda: ' . $stmt->error;
            header("Location: diagnostico.php");
            exit();
        }

        debug_log("Execute OK");

        $result = $stmt->get_result();
        debug_log("Resultado obtenido. Filas encontradas: " . $result->num_rows);

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            debug_log("Usuario encontrado: ID=" . $user['id'] . ", Usuario=" . $user['usuario']);

            // Validar contraseña
            if (empty($user['contrasena'])) {
                debug_log("ERROR: Hash de contraseña vacío en BD");
                $_SESSION['error'] = 'Contraseña no configurada. Contacta al administrador.';
                header("Location: diagnostico.php");
                exit();
            }

            debug_log("Hash de contraseña encontrado, verificando...");
            debug_log("Hash length: " . strlen($user['contrasena']));
            
            // Verificar contraseña
            if (password_verify($contrasena, $user['contrasena'])) {
                debug_log("✓ Contraseña verificada correctamente");

                // Actualizar sesión
                if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] !== (int) $user['id']) {
                    $_SESSION['sesion_anterior'] = $_SESSION['usuario'] ?? 'usuario anterior';
                    debug_log("Sesión anterior guardada");
                }

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['usuario'] = $user['usuario'];
                
                if ($usaColumnaRol && isset($user['rol'])) {
                    $_SESSION['rol'] = strtolower(trim((string) $user['rol']));
                    debug_log("Rol asignado: " . $_SESSION['rol']);
                } else {
                    unset($_SESSION['rol']);
                    debug_log("Rol no disponible");
                }

                session_regenerate_id(true);
                debug_log("Session regenerada");

                debug_log("✓ LOGIN EXITOSO para usuario: " . $user['usuario']);
                header("Location: index.php");
                exit();
            } else {
                debug_log("✗ Contraseña incorrecta");
                $_SESSION['error'] = "Contraseña incorrecta.";
            }
        } else if ($result->num_rows == 0) {
            debug_log("✗ Usuario/correo no encontrado: " . $usuario_correo);
            $_SESSION['error'] = "Usuario o correo no encontrado.";
        } else {
            debug_log("✗ Múltiples registros encontrados: " . $result->num_rows);
            $_SESSION['error'] = "Error: múltiples registros encontrados.";
        }

        $stmt->close();

    } catch (Exception $e) {
        debug_log("EXCEPCIÓN: " . $e->getMessage());
        $_SESSION['error'] = 'Error: ' . htmlspecialchars($e->getMessage());
    }

    debug_log("=== FIN DE PROCESAR LOGIN - Redirigiendo a diagnostico ===");
    header("Location: diagnostico.php");
    exit();
} else {
    debug_log("ERROR: No es POST");
    header("Location: diagnostico.php");
    exit();
}
?>
