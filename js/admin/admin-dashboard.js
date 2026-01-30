/**
 * Admin Dashboard Script
 */

// Cargar datos reales del dashboard
async function loadDashboardData() {
    try {
        const stats = await api.getDashboardStats();
        document.querySelector('.stat-card:nth-child(1) .stat-value').textContent = stats.total_aprendices || '0';
        document.querySelector('.stat-card:nth-child(2) .stat-value').textContent = (stats.asistencia_promedio || 0) + '%';
        document.querySelector('.stat-card:nth-child(3) .stat-value').textContent = stats.fichas_activas || '0';
        document.querySelector('.stat-card:nth-child(4) .stat-value').textContent = stats.total_programas || '0';

        console.log('✅ Datos cargados:', stats);
    } catch (error) {
        console.error('❌ Error cargando datos:', error);
    }
}

// Cargar actividad reciente
async function cargarActividadReciente() {
    const tbody = document.querySelector('.table-wrapper tbody');
    
    try {
        // Obtener todas las asistencias
        const response = await fetch('api/test-asistencias.php');
        const result = await response.json();
        
        if (!result.success || !result.data || result.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay asistencias registradas</td></tr>';
            return;
        }
        
        // Obtener la fecha de hoy y hace 7 días
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hoy = `${year}-${month}-${day}`;
        
        const hace7Dias = new Date(now);
        hace7Dias.setDate(hace7Dias.getDate() - 7);
        const year7 = hace7Dias.getFullYear();
        const month7 = String(hace7Dias.getMonth() + 1).padStart(2, '0');
        const day7 = String(hace7Dias.getDate()).padStart(2, '0');
        const fechaInicio = `${year7}-${month7}-${day7}`;
        
        // Filtrar asistencias de los últimos 7 días y agrupar por fecha y ficha
        const asistenciasPorSesion = {};
        
        result.data.forEach(asistencia => {
            if (asistencia.fecha >= fechaInicio && asistencia.fecha <= hoy) {
                const key = `${asistencia.fecha}_${asistencia.id_ficha}`;
                
                if (!asistenciasPorSesion[key]) {
                    asistenciasPorSesion[key] = {
                        fecha: asistencia.fecha,
                        ficha: asistencia.id_ficha,
                        presentes: 0,
                        ausentes: 0,
                        total: 0
                    };
                }
                
                asistenciasPorSesion[key].total++;
                if (asistencia.tipo === 'entrada' || asistencia.tipo === 'completa') {
                    asistenciasPorSesion[key].presentes++;
                } else {
                    asistenciasPorSesion[key].ausentes++;
                }
            }
        });
        
        // Convertir a array y ordenar por fecha descendente
        const actividadReciente = Object.values(asistenciasPorSesion)
            .sort((a, b) => b.fecha.localeCompare(a.fecha))
            .slice(0, 10); // Mostrar las 10 más recientes
        
        if (actividadReciente.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay asistencias registradas en los últimos 7 días</td></tr>';
            return;
        }
        
        // Renderizar tabla
        tbody.innerHTML = actividadReciente.map(a => {
            const porcentaje = ((a.presentes / a.total) * 100).toFixed(1);
            const estado = porcentaje >= 80 ? 'Excelente' : porcentaje >= 60 ? 'Bueno' : 'Bajo';
            const colorEstado = porcentaje >= 80 ? '#10b981' : porcentaje >= 60 ? '#f59e0b' : '#ef4444';
            
            return `
                <tr>
                    <td>${a.fecha}</td>
                    <td><span class="badge badge-info">${a.ficha}</span></td>
                    <td>-</td>
                    <td>-</td>
                    <td>${porcentaje}%</td>
                    <td style="color: ${colorEstado}; font-weight: bold;">${estado}</td>
                </tr>
            `;
        }).join('');
        
    } catch (error) {
        console.error('Error cargando actividad reciente:', error);
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Error al cargar datos</td></tr>';
    }
}

// Inicializar
setTimeout(() => {
    loadDashboardData();
    cargarActividadReciente();
}, 500);
