/**
 * Gestión de Asistencias - Admin
 */

let todasAsistencias = [];

document.addEventListener('DOMContentLoaded', () => {
    cargarFichas();
});

async function cargarFichas() {
    try {
        const response = await fetch('api/fichas.php');
        const fichas = await response.json();

        const select = document.getElementById('filtroFicha');
        select.innerHTML = '<option value="">Todas las fichas</option>';

        fichas.forEach(f => {
            const option = document.createElement('option');
            option.value = f.numero_ficha;
            option.textContent = `${f.numero_ficha} - ${f.nombre_programa || 'Programa sin nombre'}`;
            select.appendChild(option);
        });
    } catch (error) {
        console.error('Error cargando fichas:', error);
    }
}

async function aplicarFiltros() {
    const ficha = document.getElementById('filtroFicha').value;
    const fechaInicio = document.getElementById('filtroFechaInicio').value;
    const fechaFin = document.getElementById('filtroFechaFin').value;

    try {
        let url = 'api/test-asistencias.php?';
        if (ficha) url += `ficha=${ficha}&`;
        if (fechaInicio) url += `fecha_inicio=${fechaInicio}&`;
        if (fechaFin) url += `fecha_fin=${fechaFin}&`;

        const response = await fetch(url);
        const result = await response.json();

        todasAsistencias = result.data || [];
        mostrarAsistencias(todasAsistencias);
    } catch (error) {
        console.error('Error cargando asistencias:', error);
        todasAsistencias = [];
        mostrarAsistencias(todasAsistencias);
    }
}

function mostrarAsistencias(asistencias) {
    const tbody = document.getElementById('tablaAsistencias');

    if (!asistencias || asistencias.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No se encontraron registros</td></tr>';
        return;
    }

    tbody.innerHTML = asistencias.map(a => `
        <tr>
            <td>${a.fecha || 'N/A'}</td>
            <td>${a.numero_ficha || 'N/A'}</td>
            <td>${a.nombre_aprendiz || 'N/A'}</td>
            <td>${a.nombre_instructor || 'N/A'}</td>
            <td>
                <span class="badge ${a.estado === 'Presente' ? 'badge-success' : a.estado === 'Ausente' ? 'badge-danger' : 'badge-warning'}">
                    ${a.estado || 'N/A'}
                </span>
            </td>
        </tr>
    `).join('');
}

function exportarAsistencias() {
    if (todasAsistencias.length === 0) {
        alert('No hay datos para exportar');
        return;
    }

    let table = `
        <table border="1">
            <thead>
                <tr style="background-color: #39A900; color: white;">
                    <th>Fecha</th>
                    <th>Ficha</th>
                    <th>Aprendiz</th>
                    <th>Instructor</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
    `;

    todasAsistencias.forEach(a => {
        table += `
            <tr>
                <td>${a.fecha}</td>
                <td>${a.numero_ficha}</td>
                <td>${a.nombre_aprendiz}</td>
                <td>${a.nombre_instructor}</td>
                <td>${a.estado}</td>
            </tr>
        `;
    });

    table += '</tbody></table>';

    const blob = new Blob([table], { type: 'application/vnd.ms-excel' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `Reporte_Asistencias_${new Date().toISOString().split('T')[0]}.xls`;
    link.click();
}
