/**
 * Dashboard del Instructor - Carga datos de la BD
 */

document.addEventListener('DOMContentLoaded', () => {
    mostrarInformacionUsuario();
    cargarEstadisticas();
    cargarActividadReciente();
});

function mostrarInformacionUsuario() {
    const currentUser = authSystem.getCurrentUser();
    if (currentUser && currentUser.name) {
        const sidebarSubtitle = document.querySelector('.sidebar-subtitle');
        if (sidebarSubtitle) {
            sidebarSubtitle.textContent = currentUser.name;
            // Add title attribute for full name on hover if it's too long
            sidebarSubtitle.title = currentUser.name;
        }
    }
}

async function cargarEstadisticas() {
    try {
        // Obtener usuario actual
        const currentUser = authSystem.getCurrentUser();

        if (!currentUser) {
            console.error('No hay usuario autenticado');
            return;
        }

        let id_instructor = currentUser.id_instructor;

        // Si no tiene id_instructor, intentar obtenerlo
        if (!id_instructor && currentUser.id) {
            console.log('Buscando id_instructor para el usuario...');
            const response = await fetch(`api/get-instructor-id.php?id_usuario=${currentUser.id}`);
            const result = await response.json();

            if (result.success && result.id_instructor) {
                id_instructor = result.id_instructor;
                // Actualizar localStorage
                currentUser.id_instructor = id_instructor;
                localStorage.setItem('asistnet_user', JSON.stringify(currentUser));
                console.log('id_instructor actualizado:', id_instructor);
            }
        }

        if (!id_instructor) {
            console.error('No se pudo obtener id_instructor');
            document.querySelector('.stat-value').textContent = '0';
            document.querySelectorAll('.stat-value')[2].textContent = '0';
            return;
        }

        // Obtener fichas asignadas desde la base de datos
        const responseFichas = await fetch(`api/instructor-asignaciones.php?id_instructor=${id_instructor}`);
        const resultFichas = await responseFichas.json();

        if (resultFichas.success) {
            const fichasAsignadas = resultFichas.data || [];

            // Actualizar contador de fichas
            document.querySelector('.stat-value').textContent = fichasAsignadas.length;

            // Cargar aprendices
            const responseAprendices = await fetch('api/test-aprendices.php?limit=1000');
            const resultAprendices = await responseAprendices.json();

            if (resultAprendices.success) {
                // Obtener IDs de fichas asignadas (usar numero_ficha para comparar)
                const numerosFichasAsignadas = fichasAsignadas.map(f => f.numero_ficha);

                // Filtrar aprendices que pertenecen a las fichas asignadas
                const aprendicesAsignados = resultAprendices.data.filter(a => numerosFichasAsignadas.includes(a.id_ficha));

                document.querySelectorAll('.stat-value')[2].textContent = aprendicesAsignados.length;
            }
        } else {
            console.error('Error al cargar fichas:', resultFichas.message);
            document.querySelector('.stat-value').textContent = '0';
            document.querySelectorAll('.stat-value')[2].textContent = '0';
        }
    } catch (error) {
        console.error('Error cargando estadísticas:', error);
        // Mostrar 0 si falla
        document.querySelector('.stat-value').textContent = '0';
        document.querySelectorAll('.stat-value')[2].textContent = '0';
    }
}

async function cargarActividadReciente() {
    const tbody = document.getElementById('tablaActividadReciente');

    try {
        // Obtener usuario actual
        const currentUser = authSystem.getCurrentUser();
        
        if (!currentUser) {
            console.error('No hay usuario autenticado');
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay datos disponibles</td></tr>';
            return;
        }

        let id_instructor = currentUser.id_instructor;

        // Si no tiene id_instructor, intentar obtenerlo
        if (!id_instructor && currentUser.id) {
            const response = await fetch(`api/get-instructor-id.php?id_usuario=${currentUser.id}`);
            const result = await response.json();

            if (result.success && result.id_instructor) {
                id_instructor = result.id_instructor;
            }
        }

        if (!id_instructor) {
            console.error('No se pudo obtener id_instructor');
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay datos disponibles</td></tr>';
            return;
        }

        // Obtener fichas asignadas al instructor
        const responseFichas = await fetch(`api/instructor-asignaciones.php?id_instructor=${id_instructor}`);
        const resultFichas = await responseFichas.json();

        if (!resultFichas.success || !resultFichas.data || resultFichas.data.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay asistencias registradas</td></tr>';
            return;
        }

        const fichasAsignadas = resultFichas.data.map(f => f.numero_ficha);

        // Cargar todas las asistencias
        const responseAsistencias = await fetch('api/test-asistencias.php');
        const resultAsistencias = await responseAsistencias.json();

        if (!resultAsistencias.success || !resultAsistencias.data) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay asistencias registradas</td></tr>';
            return;
        }

        // Obtener la fecha de hoy y hace 7 días
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hoy = `${year}-${month}-${day}`;
        
        // Fecha de hace 7 días
        const hace7Dias = new Date(now);
        hace7Dias.setDate(hace7Dias.getDate() - 7);
        const year7 = hace7Dias.getFullYear();
        const month7 = String(hace7Dias.getMonth() + 1).padStart(2, '0');
        const day7 = String(hace7Dias.getDate()).padStart(2, '0');
        const fechaInicio = `${year7}-${month7}-${day7}`;

        console.log('Mostrando asistencias desde:', fechaInicio, 'hasta:', hoy);
        console.log('Fichas asignadas:', fichasAsignadas);

        // Filtrar asistencias por fichas asignadas, últimos 7 días, y agrupar por fecha y ficha
        const asistenciasPorSesion = {};
        
        resultAsistencias.data.forEach(asistencia => {
            // Convertir a string para asegurar comparación correcta
            const idFichaStr = String(asistencia.id_ficha);
            const fichasAsignadasStr = fichasAsignadas.map(f => String(f));

            // Solo incluir asistencias de los últimos 7 días
            if (fichasAsignadasStr.includes(idFichaStr) && asistencia.fecha >= fechaInicio && asistencia.fecha <= hoy) {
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
                
                if (asistencia.tipo === 'entrada' || asistencia.tipo === 'completa') {
                    asistenciasPorSesion[key].presentes++;
                } else {
                    asistenciasPorSesion[key].ausentes++;
                }
                asistenciasPorSesion[key].total++;
            }
        });

        // Convertir a array y ordenar por ficha
        const actividadReciente = Object.values(asistenciasPorSesion)
            .sort((a, b) => a.ficha.localeCompare(b.ficha));

        if (actividadReciente.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">No hay asistencias registradas en los últimos 7 días</td></tr>';
            return;
        }

        tbody.innerHTML = actividadReciente.map(a => {
            const total = a.total > 0 ? a.total : 1; // Evitar división por cero
            const porcentaje = ((a.presentes / total) * 100).toFixed(1);
            const colorPorcentaje = porcentaje >= 90 ? '#10b981' : porcentaje >= 75 ? '#f59e0b' : '#ef4444';

            return `
                <tr onclick="actualizarEstadistica('${porcentaje}', '${a.ficha}', this)" style="cursor: pointer; transition: background-color 0.2s;">
                    <td>${a.fecha}</td>
                    <td><span class="badge badge-info">${a.ficha}</span></td>
                    <td style="color: #10b981; font-weight: bold;">${a.presentes}</td>
                    <td style="color: #ef4444; font-weight: bold;">${a.ausentes}</td>
                    <td>${a.total}</td>
                    <td style="color: ${colorPorcentaje}; font-weight: bold;" title="${a.presentes} de ${a.total} aprendices">${porcentaje}%</td>
                </tr>
            `;
        }).join('');

        // Si hay datos, actualizar la tarjeta con el promedio general o el primero
        if (actividadReciente.length > 0) {
            // Calcular promedio general de hoy
            let totalPresentes = 0;
            let totalGeneral = 0;
            actividadReciente.forEach(a => {
                totalPresentes += a.presentes;
                totalGeneral += a.total;
            });
            const promedioGeneral = totalGeneral > 0 ? ((totalPresentes / totalGeneral) * 100).toFixed(1) : 0;
            
            document.getElementById('statAsistencia').textContent = `${promedioGeneral}%`;
            document.getElementById('statAsistencia').nextElementSibling.textContent = 'Promedio Hoy';
        }

    } catch (error) {
        console.error('Error cargando actividad reciente:', error);
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center;">Error al cargar datos</td></tr>';
    }
}

// Variables para manejar el estado de la selección
let filaSeleccionada = null;
let datosGenerales = { porcentaje: '0', texto: 'Asistencia Hoy' };

// Función para actualizar la tarjeta de estadística al hacer clic en una fila
window.actualizarEstadistica = function(porcentaje, ficha, elementoTr) {
    const statElement = document.getElementById('statAsistencia');
    const labelElement = statElement.nextElementSibling;
    
    // Si es la primera vez, guardar el estado general
    if (datosGenerales.porcentaje === '0' && !filaSeleccionada) {
        datosGenerales.porcentaje = statElement.textContent.replace('%', '');
        datosGenerales.texto = labelElement.textContent;
    }

    // Si hace clic en la misma fila, resetear
    if (filaSeleccionada === elementoTr) {
        statElement.style.opacity = '0';
        setTimeout(() => {
            statElement.textContent = `${datosGenerales.porcentaje}%`;
            labelElement.textContent = datosGenerales.texto;
            statElement.style.opacity = '1';
        }, 200);
        
        // Limpiar estilos de selección
        if (filaSeleccionada) filaSeleccionada.style.backgroundColor = '';
        filaSeleccionada = null;
        return;
    }

    // Limpiar selección anterior
    if (filaSeleccionada) filaSeleccionada.style.backgroundColor = '';
    
    // Marcar nueva selección
    filaSeleccionada = elementoTr;
    elementoTr.style.backgroundColor = 'rgba(0,0,0,0.05)';
    
    // Animación simple y actualización
    statElement.style.opacity = '0';
    setTimeout(() => {
        statElement.textContent = `${porcentaje}%`;
        labelElement.textContent = `Asistencia Ficha ${ficha}`;
        statElement.style.opacity = '1';
    }, 200);
};
