<?php

/**
 * Controlador del Dashboard
 * Provee estadísticas y actividad reciente
 */

require_once __DIR__ . '/../config/Database.php';

class DashboardController
{
    private $db;
    private $conn;

    public function __construct()
    {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    /**
     * Obtener estadísticas generales
     */
    public function getStats()
    {
        try {
            // Total de aprendices (sin filtro de estado ya que la columna no existe)
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM aprendices");
            $total_aprendices = $stmt->fetch()['total'];

            // Fichas activas (sin filtro de estado)
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM fichas");
            $fichas_activas = $stmt->fetch()['total'];

            // Total de programas
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM programas_formacion");
            $total_programas = $stmt->fetch()['total'];

            // Asistencia promedio (si no hay tabla asistencias, usar 0)
            // Asistencia promedio real
            $asistencia_promedio = 0;
            try {
                // 1. Calcular Total Esperado (Sumatoria de aprendices activos por cada sesión registrada)
                // Una sesión se define por fecha y ficha
                $sql_expected = "
                    SELECT SUM(ficha_counts.cnt) as total_expected
                    FROM (
                        SELECT DISTINCT a.fecha, ap.id_ficha
                        FROM asistencias a
                        JOIN aprendices ap ON a.id_aprendiz = ap.id_aprendiz
                    ) as sessions
                    JOIN (
                        SELECT id_ficha, COUNT(*) as cnt
                        FROM aprendices
                        WHERE estado = 1
                        GROUP BY id_ficha
                    ) as ficha_counts ON sessions.id_ficha = ficha_counts.id_ficha
                ";
                $stmt = $this->conn->query($sql_expected);
                $result_expected = $stmt->fetch();
                $total_expected = $result_expected ? $result_expected['total_expected'] : 0;

                // 2. Calcular Total Presentes (registros con tipo 'entrada' o 'completa')
                $sql_present = "SELECT COUNT(*) as total_present FROM asistencias WHERE tipo IN ('entrada', 'completa')";
                $stmt = $this->conn->query($sql_present);
                $result_present = $stmt->fetch();
                $total_present = $result_present ? $result_present['total_present'] : 0;

                if ($total_expected > 0) {
                    $asistencia_promedio = round(($total_present / $total_expected) * 100, 1);
                }
            } catch (Exception $e) {
                // Si hay error (ej. tabla no existe), mantener en 0
                error_log("Error calculando asistencia promedio: " . $e->getMessage());
                $asistencia_promedio = 0;
            }

            return [
                'success' => true,
                'data' => [
                    'total_aprendices' => $total_aprendices,
                    'fichas_activas' => $fichas_activas,
                    'total_programas' => $total_programas,
                    'asistencia_promedio' => $asistencia_promedio
                ]
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener estadísticas: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener actividad reciente
     */
    public function getRecentActivity()
    {
        try {
            // Verificar si existe la tabla asistencias
            $stmt = $this->conn->query("SELECT name FROM sqlite_master WHERE type='table' AND name='asistencias'");
            if (!$stmt->fetch()) {
                // Si no existe, retornar datos de ejemplo basados en fichas
                return $this->getActivityFromFichas();
            }

            $stmt = $this->conn->query("
                SELECT 
                    a.fecha,
                    f.numero_ficha,
                    f.nombre_programa,
                    'Instructor' as instructor,
                    COUNT(DISTINCT a.id_aprendiz) as asistentes,
                    (SELECT COUNT(*) FROM aprendices WHERE id_ficha = a.id_ficha) as total_ficha,
                    CASE 
                        WHEN COUNT(DISTINCT a.id_aprendiz) * 100.0 / (SELECT COUNT(*) FROM aprendices WHERE id_ficha = a.id_ficha) >= 80 THEN 'success'
                        WHEN COUNT(DISTINCT a.id_aprendiz) * 100.0 / (SELECT COUNT(*) FROM aprendices WHERE id_ficha = a.id_ficha) >= 60 THEN 'warning'
                        ELSE 'danger'
                    END as estado_class,
                    CASE 
                        WHEN COUNT(DISTINCT a.id_aprendiz) * 100.0 / (SELECT COUNT(*) FROM aprendices WHERE id_ficha = a.id_ficha) >= 80 THEN 'Completado'
                        WHEN COUNT(DISTINCT a.id_aprendiz) * 100.0 / (SELECT COUNT(*) FROM aprendices WHERE id_ficha = a.id_ficha) >= 60 THEN 'Pendiente'
                        ELSE 'Bajo'
                    END as estado
                FROM asistencias a
                INNER JOIN fichas f ON a.id_ficha = f.id_ficha
                GROUP BY a.fecha, f.id_ficha, f.nombre_programa
                ORDER BY a.fecha DESC
                LIMIT 10
            ");

            $activity = $stmt->fetchAll();

            // Formatear los datos
            $formatted_activity = array_map(function ($item) {
                return [
                    'fecha' => $item['fecha'],
                    'numero_ficha' => $item['numero_ficha'],
                    'nombre_programa' => $item['nombre_programa'],
                    'instructor' => $item['instructor'],
                    'asistencia' => $item['asistentes'] . '/' . $item['total_ficha'],
                    'estado' => $item['estado'],
                    'estado_class' => $item['estado_class']
                ];
            }, $activity);

            return [
                'success' => true,
                'data' => $formatted_activity
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error al obtener actividad reciente: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener actividad desde fichas (cuando no hay asistencias)
     */
    private function getActivityFromFichas()
    {
        try {
            $stmt = $this->conn->query("
                SELECT 
                    date('now') as fecha,
                    f.numero_ficha,
                    f.nombre_programa,
                    'Instructor' as instructor,
                    COUNT(a.id_aprendiz) as total_ficha
                FROM fichas f
                LEFT JOIN aprendices a ON f.numero_ficha = a.id_ficha
                GROUP BY f.numero_ficha, f.nombre_programa
                ORDER BY f.numero_ficha DESC
                LIMIT 5
            ");

            $activity = $stmt->fetchAll();

            $formatted_activity = array_map(function ($item) {
                return [
                    'fecha' => $item['fecha'],
                    'numero_ficha' => $item['numero_ficha'],
                    'nombre_programa' => $item['nombre_programa'],
                    'instructor' => $item['instructor'],
                    'asistencia' => '0/' . $item['total_ficha'],
                    'estado' => 'Pendiente',
                    'estado_class' => 'warning'
                ];
            }, $activity);

            return [
                'success' => true,
                'data' => $formatted_activity
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'data' => []
            ];
        }
    }
}
