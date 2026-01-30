<?php
/**
 * Aprendices API - Complete CRUD with Pagination and Filters
 */
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    // GET - Listar aprendices con paginación y filtros
    if ($method === 'GET') {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $offset = ($page - 1) * $limit;
        
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $ficha = isset($_GET['ficha']) ? $_GET['ficha'] : '';
        $estado = isset($_GET['estado']) ? $_GET['estado'] : '';
        $poblacion = isset($_GET['poblacion']) ? $_GET['poblacion'] : '';
        
        // Construir query con filtros
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            // Búsqueda mejorada: incluye concatenación de nombre y apellido
            $where[] = "(nombre LIKE :search OR apellido LIKE :search OR documento LIKE :search OR correo LIKE :search OR (nombre || ' ' || apellido) LIKE :search)";
            $params[':search'] = "%$search%";
        }
        
        if (!empty($ficha)) {
            $where[] = "numero_ficha = :ficha";
            $params[':ficha'] = $ficha;
        }
        
        if (!empty($estado)) {
            $where[] = "estado = :estado";
            $params[':estado'] = $estado;
        }

        if (!empty($poblacion)) {
            // Filtro por población (maneja multi-selección almacenada como texto)
            $where[] = "tipo_poblacion LIKE :poblacion";
            $params[':poblacion'] = "%$poblacion%";
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Contar total
        $countSql = "SELECT COUNT(*) as total FROM aprendices $whereClause";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Obtener datos (paginados o todos)
        if ($limit === -1) {
            $sql = "SELECT * FROM aprendices $whereClause ORDER BY apellido, nombre";
            $stmt = $conn->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
        } else {
            $sql = "SELECT * FROM aprendices $whereClause ORDER BY apellido, nombre LIMIT :limit OFFSET :offset";
            $stmt = $conn->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        
        $aprendices = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $aprendices,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ]
        ]);
        exit;
    }
    
    // POST - Crear aprendiz
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $sql = "INSERT INTO aprendices (tipo_identificacion, documento, nombre, apellido, correo, celular, numero_ficha, estado, tipo_poblacion) 
                VALUES (:tipo, :doc, :nombre, :apellido, :correo, :celular, :ficha, :estado, :poblacion)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':tipo' => $data['tipo_identificacion'],
            ':doc' => $data['documento'],
            ':nombre' => $data['nombre'],
            ':apellido' => $data['apellido'],
            ':correo' => $data['correo'],
            ':celular' => $data['celular'] ?? null,
            ':ficha' => $data['numero_ficha'],
            ':estado' => $data['estado'] ?? 'En formación',
            ':poblacion' => $data['tipo_poblacion'] ?? ''
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Aprendiz creado exitosamente',
            'id' => $conn->lastInsertId()
        ]);
        exit;
    }
    
    // PUT - Actualizar aprendiz
    if ($method === 'PUT') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Obtener el documento del query parameter o del body
        $documento = isset($_GET['documento']) ? $_GET['documento'] : ($data['documento'] ?? null);
        
        if (empty($documento)) {
            throw new Exception('Documento requerido');
        }
        
        // Si solo se envía el estado, actualizar solo el estado (actualización parcial)
        if (count($data) === 1 && isset($data['estado'])) {
            $sql = "UPDATE aprendices SET estado = :estado WHERE documento = :doc";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':estado' => $data['estado'],
                ':doc' => $documento
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Estado actualizado exitosamente a: ' . $data['estado']
            ]);
            exit;
        }
        
        // Actualización completa (todos los campos)
        $sql = "UPDATE aprendices SET 
                tipo_identificacion = :tipo,
                nombre = :nombre,
                apellido = :apellido,
                correo = :correo,
                celular = :celular,
                numero_ficha = :ficha,
                estado = :estado,
                tipo_poblacion = :poblacion
                WHERE documento = :doc";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':tipo' => $data['tipo_identificacion'],
            ':nombre' => $data['nombre'],
            ':apellido' => $data['apellido'],
            ':correo' => $data['correo'],
            ':celular' => $data['celular'] ?? null,
            ':ficha' => $data['numero_ficha'],
            ':estado' => $data['estado'],
            ':poblacion' => $data['tipo_poblacion'] ?? '',
            ':doc' => $documento
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Aprendiz actualizado exitosamente'
        ]);
        exit;
    }
    
    // DELETE - Eliminar aprendiz
    if ($method === 'DELETE') {
        $documento = isset($_GET['documento']) ? $_GET['documento'] : '';
        
        if (empty($documento)) {
            throw new Exception('Documento requerido');
        }
        
        $sql = "DELETE FROM aprendices WHERE documento = :doc";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':doc' => $documento]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Aprendiz eliminado exitosamente'
        ]);
        exit;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
