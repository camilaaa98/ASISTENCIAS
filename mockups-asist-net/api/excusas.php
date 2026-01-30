<?php
/**
 * API de Excusas
 * Gestiona excusas de asistencia con validación temporal (3 días)
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/config/Database.php';

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $method = $_SERVER['REQUEST_METHOD'];
    
    // ==================== VERIFICAR SI PUEDE SUBIR EXCUSA ====================
    if ($action === 'puede_subir' && $method === 'GET') {
        $documento = isset($_GET['documento']) ? $_GET['documento'] : '';
        $fechaFalta = isset($_GET['fecha_falta']) ? $_GET['fecha_falta'] : '';
        
        if (empty($documento) || empty($fechaFalta)) {
            throw new Exception('Parámetros incompletos');
        }
        
        // Calcular días transcurridos
        $fechaFaltaObj = new DateTime($fechaFalta);
        $fechaActual = new DateTime();
        $diferencia = $fechaActual->diff($fechaFaltaObj);
        $diasTranscurridos = $diferencia->days;
        
        // Validar que la fecha de falta no sea futura
        if ($fechaFaltaObj > $fechaActual) {
            echo json_encode([
                'success' => false,
                'puede_subir' => false,
                'mensaje' => 'La fecha de falta no puede ser futura',
                'dias_transcurridos' => 0
            ]);
            exit;
        }
        
        // Validar ventana de 3 días
        $puedeSubir = $diasTranscurridos <= 3;
        
        echo json_encode([
            'success' => true,
            'puede_subir' => $puedeSubir,
            'dias_transcurridos' => $diasTranscurridos,
            'dias_restantes' => max(0, 3 - $diasTranscurridos),
            'mensaje' => $puedeSubir ? 
                "Puede subir excusa ({$diasTranscurridos} día(s) transcurrido(s))" : 
                "Plazo vencido (han pasado {$diasTranscurridos} días)"
        ]);
        exit;
    }
    
    // ==================== SUBIR EXCUSA ====================
    if ($action === 'subir' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['documento']) || empty($data['numero_ficha']) || 
            empty($data['fecha_falta']) || empty($data['motivo'])) {
            throw new Exception('Parámetros incompletos');
        }
        
        $documento = $data['documento'];
        $numeroFicha = $data['numero_ficha'];
        $fechaFalta = $data['fecha_falta'];
        $motivo = $data['motivo'];
        $archivoAdjunto = isset($data['archivo_adjunto']) ? $data['archivo_adjunto'] : null;
        
        // Validar ventana de 3 días
        $fechaFaltaObj = new DateTime($fechaFalta);
        $fechaActual = new DateTime();
        $diferencia = $fechaActual->diff($fechaFaltaObj);
        $diasTranscurridos = $diferencia->days;
        
        if ($diasTranscurridos > 3) {
            throw new Exception("Plazo vencido. Han pasado {$diasTranscurridos} días (máximo: 3 días)");
        }
        
        // VERIFICAR SI YA EXISTE UNA EXCUSA PARA ESTE APRENDIZ, FICHA Y FECHA
        $sqlCheck = "SELECT id_excusa, estado FROM excusas_asistencia 
                     WHERE documento = :documento 
                     AND numero_ficha = :ficha 
                     AND fecha_falta = :fecha";
        
        $stmtCheck = $conn->prepare($sqlCheck);
        $stmtCheck->execute([
            ':documento' => $documento,
            ':ficha' => $numeroFicha,
            ':fecha' => $fechaFalta
        ]);
        $excusaExistente = $stmtCheck->fetch(PDO::FETCH_ASSOC);
        
        if ($excusaExistente) {
            // Ya existe una excusa
            $estadoActual = $excusaExistente['estado'];
            
            if ($estadoActual === 'APROBADA') {
                throw new Exception('Ya existe una excusa APROBADA para esta fecha. No se puede modificar.');
            }
            
            if ($estadoActual === 'RECHAZADA') {
                throw new Exception('Ya existe una excusa RECHAZADA para esta fecha. Contacte al administrador si necesita apelar.');
            }
            
            // Si está PENDIENTE, actualizamos
            // Guardar archivo si existe
            $rutaArchivo = null;
            if ($archivoAdjunto) {
                $directorioExcusas = __DIR__ . '/../uploads/excusas';
                if (!file_exists($directorioExcusas)) {
                    mkdir($directorioExcusas, 0777, true);
                }
                
                $extension = 'pdf';
                if (strpos($archivoAdjunto, 'data:image/jpeg') === 0) $extension = 'jpg';
                if (strpos($archivoAdjunto, 'data:image/png') === 0) $extension = 'png';
                
                $nombreArchivo = $documento . '_' . $fechaFalta . '_' . time() . '.' . $extension;
                $rutaCompleta = $directorioExcusas . '/' . $nombreArchivo;
                
                $archivoData = explode(',', $archivoAdjunto)[1];
                file_put_contents($rutaCompleta, base64_decode($archivoData));
                
                $rutaArchivo = 'uploads/excusas/' . $nombreArchivo;
            }
            
            // Actualizar excusa existente
            $sqlUpdate = "UPDATE excusas_asistencia SET 
                          motivo = :motivo,
                          archivo_adjunto = COALESCE(:archivo, archivo_adjunto),
                          fecha_registro = CURRENT_TIMESTAMP
                          WHERE id_excusa = :id";
            
            $stmtUpdate = $conn->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':motivo' => $motivo,
                ':archivo' => $rutaArchivo,
                ':id' => $excusaExistente['id_excusa']
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Excusa actualizada exitosamente. Será evaluada por un administrador.'
            ]);
            exit;
        }
        
        // Si no existe, insertar nueva excusa
        // Guardar archivo si existe
        $rutaArchivo = null;
        if ($archivoAdjunto) {
            // Crear directorio si no existe
            $directorioExcusas = __DIR__ . '/../uploads/excusas';
            if (!file_exists($directorioExcusas)) {
                mkdir($directorioExcusas, 0777, true);
            }
            
            // Generar nombre único
            $extension = 'pdf'; // Por defecto PDF
            if (strpos($archivoAdjunto, 'data:image/jpeg') === 0) $extension = 'jpg';
            if (strpos($archivoAdjunto, 'data:image/png') === 0) $extension = 'png';
            
            $nombreArchivo = $documento . '_' . $fechaFalta . '_' . time() . '.' . $extension;
            $rutaCompleta = $directorioExcusas . '/' . $nombreArchivo;
            
            // Decodificar y guardar
            $archivoData = explode(',', $archivoAdjunto)[1];
            file_put_contents($rutaCompleta, base64_decode($archivoData));
            
            $rutaArchivo = 'uploads/excusas/' . $nombreArchivo;
        }
        
        // Insertar excusa
        $sql = "INSERT INTO excusas_asistencia 
                (documento, numero_ficha, fecha_falta, motivo, archivo_adjunto) 
                VALUES (:documento, :ficha, :fecha, :motivo, :archivo)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':documento' => $documento,
            ':ficha' => $numeroFicha,
            ':fecha' => $fechaFalta,
            ':motivo' => $motivo,
            ':archivo' => $rutaArchivo
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Excusa subida exitosamente. Será evaluada por un administrador.'
        ]);
        exit;
    }
    
    // ==================== LISTAR EXCUSAS ====================
    if ($action === 'listar' && $method === 'GET') {
        $estado = isset($_GET['estado']) ? $_GET['estado'] : '';
        $documento = isset($_GET['documento']) ? $_GET['documento'] : '';
        
        $where = [];
        $params = [];
        
        if (!empty($estado)) {
            $where[] = "e.estado = :estado";
            $params[':estado'] = $estado;
        }
        
        if (!empty($documento)) {
            $where[] = "e.documento = :documento";
            $params[':documento'] = $documento;
        }
        
        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT e.*, 
                       a.nombre || ' ' || a.apellido as nombre_aprendiz,
                       u.nombre || ' ' || u.apellido as nombre_evaluador
                FROM excusas_asistencia e
                LEFT JOIN aprendices a ON e.documento = a.documento
                LEFT JOIN usuarios u ON e.evaluado_por = u.id_usuario
                $whereClause
                ORDER BY e.fecha_registro DESC";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $excusas = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $excusas
        ]);
        exit;
    }
    
    // ==================== EVALUAR EXCUSA ====================
    if ($action === 'evaluar' && $method === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (empty($data['id_excusa']) || empty($data['estado']) || 
            empty($data['observaciones']) || empty($data['evaluado_por'])) {
            throw new Exception('Parámetros incompletos');
        }
        
        $idExcusa = $data['id_excusa'];
        $estado = $data['estado']; // APROBADA o RECHAZADA
        $observaciones = $data['observaciones'];
        $evaluadoPor = $data['evaluado_por'];
        
        if (!in_array($estado, ['APROBADA', 'RECHAZADA'])) {
            throw new Exception('Estado inválido. Debe ser APROBADA o RECHAZADA');
        }
        
        $sql = "UPDATE excusas_asistencia SET 
                estado = :estado,
                evaluado_por = :evaluador,
                fecha_evaluacion = CURRENT_TIMESTAMP,
                observaciones_admin = :observaciones
                WHERE id_excusa = :id";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':estado' => $estado,
            ':evaluador' => $evaluadoPor,
            ':observaciones' => $observaciones,
            ':id' => $idExcusa
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => "Excusa {$estado} exitosamente"
        ]);
        exit;
    }
    
    // ==================== OBTENER ESTADÍSTICAS ====================
    if ($action === 'estadisticas' && $method === 'GET') {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN estado = 'PENDIENTE' THEN 1 ELSE 0 END) as pendientes,
                    SUM(CASE WHEN estado = 'APROBADA' THEN 1 ELSE 0 END) as aprobadas,
                    SUM(CASE WHEN estado = 'RECHAZADA' THEN 1 ELSE 0 END) as rechazadas
                FROM excusas_asistencia";
        
        $stmt = $conn->query($sql);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $stats
        ]);
        exit;
    }
    
    // Acción no reconocida
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Acción no reconocida'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>
