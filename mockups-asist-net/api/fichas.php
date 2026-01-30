<?php
/**
 * Fichas API - Complete CRUD con Instructor Líder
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
    
    // GET - Listar fichas con paginación y filtros
    if ($method === 'GET') {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
        $offset = ($page - 1) * $limit;
        
        $search = isset($_GET['search']) ? $_GET['search'] : '';
        $programa = isset($_GET['programa']) ? $_GET['programa'] : '';
        $estado = isset($_GET['estado']) ? $_GET['estado'] : '';
        $jornada = isset($_GET['jornada']) ? $_GET['jornada'] : '';
        
        // Construir query con filtros
        $where = [];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "f.numero_ficha LIKE :search";
            $params[':search'] = "%$search%";
        }
        
        if (!empty($programa)) {
            $where[] = "f.nombre_programa = :programa";
            $params[':programa'] = $programa;
        }
        
        if (!empty($estado)) {
            $where[] = "f.estado = :estado";
            $params[':estado'] = $estado;
        }
        
        if (!empty($jornada)) {
            $where[] = "f.jornada = :jornada";
            $params[':jornada'] = $jornada;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        // Contar total
        $countSql = "SELECT COUNT(*) as total FROM fichas f $whereClause";
        $countStmt = $conn->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];
        
        // Obtener datos paginados con JOIN para instructor líder
        // Obtener datos paginados con JOIN para instructor líder
        if ($limit === -1) {
            $sql = "SELECT f.*, 
                           COALESCE(p.nombre_programa, f.nombre_programa) as nombre_programa,
                           u.nombre || ' ' || u.apellido as nombre_instructor
                    FROM fichas f 
                    LEFT JOIN programas_formacion p ON f.nombre_programa = p.nombre_programa 
                    LEFT JOIN usuarios u ON f.instructor_lider = u.id_usuario
                    $whereClause
                    ORDER BY f.numero_ficha DESC";
            $stmt = $conn->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
        } else {
            $sql = "SELECT f.*, 
                           COALESCE(p.nombre_programa, f.nombre_programa) as nombre_programa,
                           u.nombre || ' ' || u.apellido as nombre_instructor
                    FROM fichas f 
                    LEFT JOIN programas_formacion p ON f.nombre_programa = p.nombre_programa 
                    LEFT JOIN usuarios u ON f.instructor_lider = u.id_usuario
                    $whereClause
                    ORDER BY f.numero_ficha DESC 
                    LIMIT :limit OFFSET :offset";
            $stmt = $conn->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();
        
        $fichas = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'data' => $fichas,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ]
        ]);
        exit;
    }
    
    // POST - Crear ficha
    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Verificar si la columna instructor_lider existe, si no, agregarla
        try {
            $checkColumn = $conn->query("PRAGMA table_info(fichas)");
            $columns = $checkColumn->fetchAll(PDO::FETCH_ASSOC);
            $hasInstructorLider = false;
            foreach ($columns as $col) {
                if ($col['name'] === 'instructor_lider') {
                    $hasInstructorLider = true;
                    break;
                }
            }
            
            if (!$hasInstructorLider) {
                $conn->exec("ALTER TABLE fichas ADD COLUMN instructor_lider TEXT");
            }
        } catch (Exception $e) {
            // Columna ya existe o error, continuar
        }
        
        $sql = "INSERT INTO fichas (numero_ficha, nombre_programa, jornada, estado, instructor_lider) 
                VALUES (:numero, :programa, :jornada, :estado, :instructor)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':numero' => $data['numero_ficha'],
            ':programa' => $data['nombre_programa'],
            ':jornada' => $data['jornada'] ?? 'Diurna',
            ':estado' => $data['estado'] ?? 'Activa',
            ':instructor' => $data['instructor_lider'] ?? null
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Ficha creada exitosamente'
        ]);
        exit;
    }
    
    // PUT - Actualizar ficha (principalmente para cambiar estado)
    if ($method === 'PUT') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['numero_ficha'])) {
            throw new Exception('Número de ficha requerido');
        }
        
        // Construcción dinámica de la consulta UPDATE
        $fields = [];
        $params = [':numero' => $data['numero_ficha']];

        if (isset($data['nombre_programa'])) {
            $fields[] = "nombre_programa = :programa";
            $params[':programa'] = $data['nombre_programa'];
        }
        if (isset($data['jornada'])) {
            $fields[] = "jornada = :jornada";
            $params[':jornada'] = $data['jornada'];
        }
        if (isset($data['estado'])) {
            $fields[] = "estado = :estado";
            $params[':estado'] = $data['estado'];
        }
        if (array_key_exists('instructor_lider', $data)) { // Permite null
            $fields[] = "instructor_lider = :instructor";
            $params[':instructor'] = $data['instructor_lider'];
        }

        if (empty($fields)) {
            throw new Exception('No se enviaron campos para actualizar');
        }

        $sql = "UPDATE fichas SET " . implode(', ', $fields) . " WHERE numero_ficha = :numero";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode([
            'success' => true,
            'message' => 'Ficha actualizada exitosamente'
        ]);
        exit;
    }
    
    // DELETE - Eliminar ficha
    if ($method === 'DELETE') {
        $numero = isset($_GET['numero']) ? $_GET['numero'] : '';
        
        if (empty($numero)) {
            throw new Exception('Número de ficha requerido');
        }
        
        $sql = "DELETE FROM fichas WHERE numero_ficha = :numero";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':numero' => $numero]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Ficha eliminada exitosamente'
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
