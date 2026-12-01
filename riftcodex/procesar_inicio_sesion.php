<?php
require_once __DIR__ . '/servicios/sesion.php';

// Habilitar reporte de errores
error_reporting(E_ALL);
ini_set('display_errors', RIFTCODEX_IS_LOCAL ? '1' : '0');
ini_set('log_errors', 1);

// Configurar sesiones antes de iniciar

// Iniciar sesión con configuración mejorada
include 'servicios/autorizacion.php';
include 'conexion.php';

// Verificar que la conexión está activa
if (!isset($conn) || !($conn instanceof mysqli)) {
    $_SESSION['error'] = 'Error de conexión a la base de datos.';
    header("Location: iniciarSesion.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $usuario_correo = isset($_POST['usuario']) ? trim($_POST['usuario']) : '';
        $contrasena = isset($_POST['contrasena']) ? $_POST['contrasena'] : '';

        // Validación básica
        if (empty($usuario_correo) || empty($contrasena)) {
            $_SESSION['error'] = 'Usuario/correo y contraseña son requeridos.';
            header("Location: iniciarSesion.php");
            exit();
        }

        $adminId = (int) ADMIN_USER_ID;
        $conn->query("UPDATE usuarios SET rol = 'admin' WHERE id = {$adminId} AND rol <> 'admin'");

        // Buscar usuario por usuario o correo.
        $sqlLogin = "SELECT id, usuario, correo, contrasena, rol FROM usuarios WHERE usuario = ? OR correo = ?";

        $stmt = $conn->prepare($sqlLogin);
        
        if (!$stmt) {
            error_log("Error en prepare: " . $conn->error);
            $_SESSION['error'] = 'Error en la búsqueda del usuario.';
            header("Location: iniciarSesion.php");
            exit();
        }

        $stmt->bind_param("ss", $usuario_correo, $usuario_correo);
        
        if (!$stmt->execute()) {
            error_log("Error en execute: " . $stmt->error);
            $_SESSION['error'] = 'Error en la búsqueda del usuario.';
            header("Location: iniciarSesion.php");
            exit();
        }

        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Validar que tenga contraseña
            if (empty($user['contrasena'])) {
                $_SESSION['error'] = 'Contraseña no configurada. Contacta al administrador.';
                header("Location: iniciarSesion.php");
                exit();
            }
            
            if (password_verify($contrasena, $user['contrasena'])) {
                if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] !== (int) $user['id']) {
                    $_SESSION['sesion_anterior'] = $_SESSION['usuario'] ?? 'usuario anterior';
                }
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['usuario'] = $user['usuario'];
                if (isset($user['rol'])) {
                    $_SESSION['rol'] = strtolower(trim((string) $user['rol']));
                } else {
                    unset($_SESSION['rol']);
                }
                session_regenerate_id(true);
                header("Location: index.php");
                exit();
            } else {
                $_SESSION['error'] = "Contraseña incorrecta.";
            }
        } else {
            $_SESSION['error'] = "Usuario o correo no encontrado.";
        }

        $stmt->close();

    } catch (Exception $e) {
        error_log("Excepción en login: " . $e->getMessage());
        $_SESSION['error'] = 'Error al procesar el login: ' . htmlspecialchars($e->getMessage());
    }

    header("Location: iniciarSesion.php");
    exit();
}

$conn->close();
?>
