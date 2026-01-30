/**
 * Generar Reportes - Lógica de Negocio
 */

document.addEventListener('DOMContentLoaded', () => {
    cargarFichasReportes();
    establecerFechasDefecto();
});

// ... (funciones de carga y validación de fechas iguales a las anteriores) ...

async function cargarFichasReportes() {
    try {
        const user = authSystem.getCurrentUser();
        const response = await fetch(`api/instructor-fichas.php?id_usuario=${user.id_usuario}`);
        const result = await response.json();

        if (result.success) {
            const fichaOptions = result.data.map(f =>
                `<option value="${f.numero_ficha}">${f.numero_ficha} - ${f.nombre_programa || 'Sin programa'}</option>`
            ).join('');

            document.getElementById('reporteFichaSelect').innerHTML = '<option value="">Seleccione una ficha...</option>' + fichaOptions;
            document.getElementById('reporteAlertaFicha').innerHTML = '<option value="">Todas las fichas</option>' + fichaOptions;
        }
    } catch (error) {
        console.error('Error cargando fichas:', error);
    }
}

function establecerFechasDefecto() {
    const hoy = new Date();
    const hace30Dias = new Date(hoy);
    hace30Dias.setDate(hace30Dias.getDate() - 30);

    const fechaInicio = hace30Dias.toISOString().split('T')[0];
    const fechaFin = hoy.toISOString().split('T')[0];

    const inputsInicio = ['reporteFechaInicio1', 'reporteFechaInicio2', 'reporteFechaInicio3'];
    const inputsFin = ['reporteFechaFin1', 'reporteFechaFin2', 'reporteFechaFin3'];

    inputsInicio.forEach(id => {
        const input = document.getElementById(id);
        if (input) {
            input.value = fechaInicio;
            input.max = fechaFin;
            input.addEventListener('change', function () {
                validarRangoFechas(this, document.getElementById(id.replace('Inicio', 'Fin')));
            });
        }
    });

    inputsFin.forEach(id => {
        const input = document.getElementById(id);
        if (input) {
            input.value = fechaFin;
            input.max = fechaFin;
            input.addEventListener('change', function () {
                validarRangoFechas(document.getElementById(id.replace('Fin', 'Inicio')), this);
            });
        }
    });
}

function validarRangoFechas(inputInicio, inputFin) {
    const fechaInicio = new Date(inputInicio.value);
    const fechaFin = new Date(inputFin.value);
    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);

    const fechaInicioAjustada = new Date(fechaInicio.getTime() + fechaInicio.getTimezoneOffset() * 60000);
    const fechaFinAjustada = new Date(fechaFin.getTime() + fechaFin.getTimezoneOffset() * 60000);

    if (fechaInicioAjustada > hoy) {
        mostrarNotificacion('La fecha de inicio no puede ser futura', 'error');
        inputInicio.value = hoy.toISOString().split('T')[0];
        return false;
    }

    if (fechaFinAjustada > hoy) {
        mostrarNotificacion('La fecha fin no puede ser futura', 'error');
        inputFin.value = hoy.toISOString().split('T')[0];
        return false;
    }

    if (fechaInicio > fechaFin) {
        mostrarNotificacion('La fecha de inicio no puede ser mayor que la fecha fin', 'error');
        inputInicio.value = inputFin.value;
        return false;
    }

    inputFin.min = inputInicio.value;
    inputInicio.max = inputFin.value;

    return true;
}

// --- Generación de Reportes con Múltiples Formatos ---

async function generarReporteFicha(formato = 'excel') {
    const ficha = document.getElementById('reporteFichaSelect').value;
    const fechaInicio = document.getElementById('reporteFechaInicio1').value;
    const fechaFin = document.getElementById('reporteFechaFin1').value;

    if (!ficha || !fechaInicio || !fechaFin) {
        mostrarNotificacion('Complete todos los campos', 'error');
        return;
    }

    try {
        const url = `api/asistencias.php?ficha=${ficha}&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`;
        const response = await fetch(url);
        const result = await response.json();

        if (result.success && result.data.length > 0) {
            const estadisticas = calcularEstadisticasPorAprendiz(result.data);

            if (formato === 'excel') exportarExcelFicha(ficha, fechaInicio, fechaFin, estadisticas, result.data);
            else if (formato === 'csv') exportarCSVFicha(ficha, fechaInicio, fechaFin, estadisticas, result.data);
            else if (formato === 'pdf') exportarPDFFicha(ficha, fechaInicio, fechaFin, estadisticas, result.data);

            mostrarNotificacion(`Reporte generado en ${formato.toUpperCase()}`, 'success');
        } else {
            mostrarNotificacion('No hay datos para generar el reporte', 'warning');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error al generar reporte', 'error');
    }
}

// Funciones de Exportación

function exportarExcelFicha(ficha, inicio, fin, datos, detalles) {
    let table = `
        <table border="1">
            <tr style="background-color: #39A900; color: white;">
                <td colspan="7" style="text-align: center; font-weight: bold;">RESUMEN DE ASISTENCIA - FICHA ${ficha}</td>
            </tr>
            <tr><td colspan="7">Período: ${inicio} al ${fin}</td></tr>
            <tr style="background-color: #eee; font-weight: bold;">
                <th>Documento</th><th>Apellidos</th><th>Nombres</th><th>Total</th><th>Presentes</th><th>Ausentes</th><th>%</th>
            </tr>
    `;
    datos.forEach(d => {
        table += `<tr>
            <td>${d.documento}</td><td>${d.apellido}</td><td>${d.nombre}</td>
            <td>${d.total}</td><td>${d.presentes}</td><td>${d.ausentes}</td><td>${d.porcentaje}%</td>
        </tr>`;
    });

    // Agregar sección detallada
    table += `
        <tr><td colspan="7"></td></tr>
        <tr style="background-color: #39A900; color: white;">
            <td colspan="7" style="text-align: center; font-weight: bold;">DETALLE DE ASISTENCIAS</td>
        </tr>
        <tr style="background-color: #eee; font-weight: bold;">
            <th>Fecha</th><th>Hora</th><th>Documento</th><th>Aprendiz</th><th>Estado</th><th>Observaciones</th><th></th>
        </tr>
    `;

    detalles.forEach(d => {
        const fechaObj = new Date(d.creado_en || d.fecha); // Usar creado_en si existe, sino fecha
        const hora = d.creado_en ? fechaObj.toLocaleTimeString() : 'N/A';
        const fecha = d.fecha;

        table += `<tr>
            <td>${fecha}</td>
            <td>${hora}</td>
            <td>${d.documento_aprendiz}</td>
            <td>${d.apellido} ${d.nombre}</td>
            <td>${d.estado}</td>
            <td>${d.observaciones || ''}</td>
            <td></td>
        </tr>`;
    });

    table += '</table>';
    downloadFile(table, `Reporte_Ficha_${ficha}.xls`, 'application/vnd.ms-excel');
}

function exportarCSVFicha(ficha, inicio, fin, datos) {
    let csv = `REPORTE DE ASISTENCIA - FICHA ${ficha}\nPeríodo: ${inicio} al ${fin}\n\n`;
    csv += "Documento,Apellidos,Nombres,Total,Presentes,Ausentes,Porcentaje\n";

    datos.forEach(d => {
        csv += `${d.documento},"${d.apellido}","${d.nombre}",${d.total},${d.presentes},${d.ausentes},${d.porcentaje}%\n`;
    });

    downloadFile(csv, `Reporte_Ficha_${ficha}.csv`, 'text/csv');
}

function exportarPDFFicha(ficha, inicio, fin, datos) {
    // Simulación de PDF usando ventana de impresión o librería simple
    // Para una implementación real se requeriría jsPDF
    const ventana = window.open('', 'PRINT', 'height=600,width=800');
    ventana.document.write(`
        <html><head><title>Reporte PDF</title>
        <style>table {width:100%; border-collapse: collapse;} th, td {border: 1px solid black; padding: 8px; text-align: left;}</style>
        </head><body>
        <h1>Reporte de Asistencia - Ficha ${ficha}</h1>
        <p>Período: ${inicio} al ${fin}</p>
        <table>
            <thead><tr><th>Documento</th><th>Nombre</th><th>Total</th><th>Presentes</th><th>Ausentes</th><th>%</th></tr></thead>
            <tbody>
                ${datos.map(d => `<tr><td>${d.documento}</td><td>${d.apellido} ${d.nombre}</td><td>${d.total}</td><td>${d.presentes}</td><td>${d.ausentes}</td><td>${d.porcentaje}%</td></tr>`).join('')}
            </tbody>
        </table>
        </body></html>
    `);
    ventana.document.close();
    ventana.focus();
    setTimeout(() => { ventana.print(); ventana.close(); }, 1000);
}

// Utilidades
function downloadFile(content, fileName, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = fileName;
    link.click();
}

function calcularEstadisticasPorAprendiz(datos) {
    const porAprendiz = {};
    datos.forEach(d => {
        const key = d.documento_aprendiz;
        if (!porAprendiz[key]) {
            porAprendiz[key] = {
                documento: d.documento_aprendiz,
                nombre: d.nombre,
                apellido: d.apellido,
                total: 0, presentes: 0, ausentes: 0, justificados: 0
            };
        }
        porAprendiz[key].total++;
        if (d.estado === 'Presente') porAprendiz[key].presentes++;
        if (d.estado === 'Ausente') porAprendiz[key].ausentes++;
        if (d.estado === 'Justificado') porAprendiz[key].justificados++;
    });
    return Object.values(porAprendiz).map(a => ({
        ...a,
        porcentaje: a.total > 0 ? ((a.presentes / a.total) * 100).toFixed(1) : 0
    })).sort((a, b) => b.porcentaje - a.porcentaje);
}

function mostrarNotificacion(mensaje, tipo = 'info') {
    const toast = document.createElement('div');
    toast.textContent = mensaje;
    toast.style.cssText = `
        position: fixed; top: 20px; right: 20px; padding: 15px 20px;
        background: ${tipo === 'success' ? '#10b981' : tipo === 'error' ? '#ef4444' : '#3b82f6'};
        color: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); z-index: 10000;
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
