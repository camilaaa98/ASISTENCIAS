<?php
/**
 * Authentication Controller
 * Handles user authentication and session management
 */
class AuthController {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function login($data) {
        try {
            if (empty($data['correo']) || empty($data['password'])) {
                return $this->response(400, 'Correo y contraseña son requeridos');
            }
            
            // Buscar usuario por correo
            $sql = "SELECT * FROM usuarios WHERE correo = :correo";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':correo' => $data['correo']]);
            
            $usuario = $stmt->fetch();

            if (!$usuario) {
                return $this->response(401, 'Credenciales inválidas');
            }

            // Validar estado
            $estadoValido = ($usuario['estado'] == 1 || $usuario['estado'] === '1' || strtolower($usuario['estado']) === 'activo');

            if (!$estadoValido) {
                return $this->response(401, 'Usuario inactivo');
            }

            // Verificar contraseña
            $passwordValido = password_verify($data['password'], $usuario['password_hash']) || 
                             ($data['password'] === $usuario['password_hash']);

            if (!$passwordValido) {
                return $this->response(401, 'Credenciales inválidas');
            }
            
            // Si es instructor, obtener datos adicionales
            $instructorData = null;
            if ($usuario['rol'] === 'instructor') {
                $sqlInstructor = "SELECT * FROM instructores WHERE id_usuario = :id";
                $stmtInstructor = $this->conn->prepare($sqlInstructor);
                $stmtInstructor->execute([':id' => $usuario['id_usuario']]);
                $instructorData = $stmtInstructor->fetch();
            }

            // Registrar login en logs (BD)
            $this->logAction($usuario['id_usuario'], 'Inicio de sesión');

            // Preparar respuesta
            $response = [
                'id_usuario' => $usuario['id_usuario'],
                'nombre' => $usuario['nombre'],
                'apellido' => $usuario['apellido'],
                'correo' => $usuario['correo'],
                'rol' => $usuario['rol'],
                'instructor_data' => $instructorData
            ];

            return $this->response(200, 'Login exitoso', $response);

        } catch (Exception $e) {
            error_log("Login Error: " . $e->getMessage());
            return $this->response(500, 'Error en el servidor');
        }
    }

    private function logAction($userId, $action) {
        try {
            $sql = "INSERT INTO logs (id_usuario, accion, fecha) VALUES (:id, :accion, datetime('now', 'localtime'))";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':id' => $userId,
                ':accion' => $action
            ]);
        } catch (Exception $e) {
            error_log("Log Error (Non-fatal): " . $e->getMessage());
        }
    }

    private function response($code, $message, $data = null) {
        http_response_code($code);
        $response = [
            'success' => ($code >= 200 && $code < 300),
            'message' => $message
        ];
        if ($data !== null) {
            $response['data'] = $data;
        }
        return json_encode($response);
    }
}
?>
