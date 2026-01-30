/**
 * Consultar Asistencias - Lógica de Negocio Profesional
 * Incluye reportes PDF, Excel con colores y logo
 */

let asistenciasActuales = [];
let logoBase64 = '';
let logoSenaBase64 = '';

const COLORES = {
    presente: { hex: '#7ed321', text: '#ffffff', class: 'badge-temprano' }, // Verde biche
    ausente: { hex: '#e53e3e', text: '#ffffff', class: 'badge-ausente' },   // Rojo
    retardo: { hex: '#c05621', text: '#ffffff', class: 'badge-retardo' },   // Naranja oscuro
    justificado: { hex: '#d97706', text: '#ffffff', class: 'badge-warning' }
};

document.addEventListener('DOMContentLoaded', async () => {
    cargarFichas();
    cargarLogos(); // Pre-cargar logos

    // Establecer fechas por defecto (último mes)
    const hoy = new Date();
    const haceUnMes = new Date(hoy);
    haceUnMes.setMonth(haceUnMes.getMonth() - 1);

    const fechaHoySt = hoy.toISOString().split('T')[0];
    const fechaInicioSt = fechaHoySt; // Default: Solo hoy (para evitar confusión con acumulados)

    const inputInicio = document.getElementById('filtroFechaInicio');
    const inputFin = document.getElementById('filtroFechaFin');

    if (inputInicio && inputFin) {
        inputInicio.value = fechaInicioSt;
        inputFin.value = fechaHoySt;
        inputInicio.max = fechaHoySt;
        inputFin.max = fechaHoySt;

        inputInicio.addEventListener('change', validarFechas);
        inputFin.addEventListener('change', validarFechas);
    }

    document.getElementById('filtroBuscar')?.addEventListener('input', debounce(filtrarLocal, 300));

    // Configurar botón de exportar para menú desplegable si se desea, o botones individuales
    const container = document.querySelector('.card-header');
    if (container) {
        // Reemplazar botón simple con grupo de botones
        const actionDiv = container.querySelector('button')?.parentNode || container;
        const oldBtn = container.querySelector('button');
        if (oldBtn && oldBtn.textContent.includes('Exportar')) oldBtn.remove();

        const btnGroup = document.createElement('div');
        btnGroup.style.display = 'flex';
        btnGroup.style.gap = '10px';
        btnGroup.innerHTML = `
            <button onclick="exportarExcel()" class="btn-primary" style="padding: 8px 15px; background: #217346;"><i class="fas fa-file-excel"></i> Excel</button>
            <button onclick="exportarPDF()" class="btn-primary" style="padding: 8px 15px; background: #b30b00;"><i class="fas fa-file-pdf"></i> PDF</button>
            <button onclick="exportarCSV()" class="btn-primary" style="padding: 8px 15px; background: #2c3e50;"><i class="fas fa-file-csv"></i> CSV</button>
        `;
        container.appendChild(btnGroup);
    }
});

// Agregar robustez a cargarFichas
window.addEventListener('load', () => {
    // Si por alguna razón DOMContentLoaded falló
    if (!document.getElementById('filtroFicha').options.length > 1) {
        console.log('Reintentando carga de fichas en window.load');
        cargarFichas();
    }
});

async function cargarLogos() {
    try {
        logoBase64 = await getBase64FromUrl('asi.png');
        logoSenaBase64 = await getBase64FromUrl('logosena.png');
    } catch (e) {
        console.warn('No se pudieron cargar los logos:', e);
    }
}

function getBase64FromUrl(url) {
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'Anonymous';
        img.src = url;
        img.onload = () => {
            const canvas = document.createElement('canvas');
            canvas.width = img.width;
            canvas.height = img.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(img, 0, 0);
            resolve(canvas.toDataURL('image/png'));
        };
        img.onerror = () => resolve('');
    });
}

function validarFechas() {
    const inicio = document.getElementById('filtroFechaInicio');
    const fin = document.getElementById('filtroFechaFin');

    if (inicio.value && fin.value && inicio.value > fin.value) {
        mostrarNotificacion('La fecha de inicio no puede ser mayor a la fecha fin', 'error');
        inicio.value = fin.value;
    }
}

async function cargarFichas() {
    try {
        const user = authSystem.getCurrentUser();
        // Lógica simplificada probada en reportes.js
        const idUsuario = user ? user.id_usuario : '';
        const url = `api/instructor-fichas.php?id_usuario=${idUsuario}`;

        const response = await fetch(url);
        const result = await response.json();

        if (result.success) {
            const select = document.getElementById('filtroFicha');
            if (select) {
                const fichaOptions = result.data.map(f =>
                    `<option value="${f.numero_ficha}">${f.numero_ficha} - ${f.nombre_programa || 'Sin programa'}</option>`
                ).join('');

                select.innerHTML = '<option value="">Todas las fichas</option>' + fichaOptions;
            }
        }
    } catch (error) {
        console.error('Error cargando fichas:', error);
    }
}

async function consultarAsistencias() {
    try {
        const ficha = document.getElementById('filtroFicha').value;
        const fechaInicio = document.getElementById('filtroFechaInicio').value;
        const fechaFin = document.getElementById('filtroFechaFin').value;

        let url = 'api/asistencias.php?limit=-1';
        if (ficha) url += `&ficha=${ficha}`;
        if (fechaInicio) url += `&fecha_inicio=${fechaInicio}`;
        if (fechaFin) url += `&fecha_fin=${fechaFin}`;

        const response = await fetch(url);
        const result = await response.json();

        if (result.success) {
            asistenciasActuales = result.data;
            filtrarLocal();
            mostrarResumen();
            mostrarNotificacion(`${asistenciasActuales.length} registros encontrados`, asistenciasActuales.length > 0 ? 'success' : 'warning');
        } else {
            mostrarNotificacion('Error: ' + (result.message || 'Desconocido'), 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error al consultar asistencias', 'error');
    }
}

function filtrarLocal() {
    const busqueda = document.getElementById('filtroBuscar')?.value.toLowerCase() || '';
    let datos = asistenciasActuales;

    if (busqueda) {
        datos = asistenciasActuales.filter(a =>
            (a.nombre && a.nombre.toLowerCase().includes(busqueda)) ||
            (a.apellido && a.apellido.toLowerCase().includes(busqueda)) ||
            (a.documento_aprendiz && a.documento_aprendiz.toString().includes(busqueda))
        );
    }
    mostrarResultados(datos);
}

function mostrarResultados(datos) {
    const tbody = document.getElementById('tablaResultados');
    if (!tbody) return;

    if (!datos || datos.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 40px; color: #666;">No se encontraron resultados</td></tr>';
        const resumen = document.getElementById('resumenContainer');
        if (resumen) resumen.style.display = 'none';
        return;
    }

    tbody.innerHTML = datos.map(a => {
        const estadoBadge = getEstadoBadge(a.estado);
        return `
            <tr>
                <td>${formatearFecha(a.fecha)}</td>
                <td>${a.numero_ficha || '-'}</td>
                <td>${a.documento_aprendiz || '-'}</td>
                <td>${a.apellido || ''} ${a.nombre || ''}</td>
                <td>${estadoBadge}</td>
                <td>${a.observaciones || '-'}</td>
            </tr>
        `;
    }).join('');
}

function mostrarResumen() {
    if (asistenciasActuales.length === 0) {
        const resumen = document.getElementById('resumenContainer');
        if (resumen) resumen.style.display = 'none';
        return;
    }

    const presentes = asistenciasActuales.filter(a => a.estado === 'Presente').length;
    const ausentes = asistenciasActuales.filter(a => a.estado === 'Ausente').length;
    const justificados = asistenciasActuales.filter(a => a.estado === 'Justificado').length;
    const total = asistenciasActuales.length;
    const porcentaje = total > 0 ? ((presentes / total) * 100).toFixed(1) : 0;

    const elPresentes = document.getElementById('totalPresentes');
    const elAusentes = document.getElementById('totalAusentes');
    const elJustificados = document.getElementById('totalJustificados');
    const elPorcentaje = document.getElementById('porcentajeAsistencia');
    const elResumen = document.getElementById('resumenContainer');

    if (elPresentes) elPresentes.textContent = presentes;
    if (elAusentes) elAusentes.textContent = ausentes;
    if (elJustificados) elJustificados.textContent = justificados;
    if (elPorcentaje) elPorcentaje.textContent = porcentaje + '%';
    if (elResumen) elResumen.style.display = 'grid';
}

function getEstadoBadge(estado) {
    if (!estado) return '-';

    let clase = 'badge';
    let icono = '';

    // Normalizar estado
    const estadoLower = estado.toLowerCase();

    if (estadoLower.includes('presente') || estadoLower.includes('temprano')) {
        clase = `badge ${COLORES.presente.class}`;
        icono = '✓ ';
    } else if (estadoLower.includes('ausente')) {
        clase = `badge ${COLORES.ausente.class}`;
        icono = '✗ ';
    } else if (estadoLower.includes('retardo') || estadoLower.includes('retardado')) {
        clase = `badge ${COLORES.retardo.class}`;
        icono = '⏱ ';
    } else if (estadoLower.includes('justificado')) {
        clase = `badge ${COLORES.justificado.class}`;
        icono = '! ';
    }

    return `<span class="${clase}">${icono}${estado}</span>`;
}

function formatearFecha(fecha) {
    if (!fecha) return '-';
    // Manejar fecha con o sin zona horaria
    const d = new Date(fecha.includes('T') ? fecha : fecha + 'T00:00:00');
    return d.toLocaleDateString('es-CO', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

function limpiarFiltros() {
    document.getElementById('filtroFicha').value = '';
    document.getElementById('filtroFechaInicio').value = '';
    document.getElementById('filtroFechaFin').value = '';
    document.getElementById('filtroBuscar').value = '';
    asistenciasActuales = [];

    document.getElementById('tablaResultados').innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 40px; color: #666;">Seleccione filtros y haga clic en Buscar</td></tr>';
    document.getElementById('resumenContainer').style.display = 'none';
}

// ========== EXPORTACIÓN PROFESIONAL ==========

function exportarExcel() {
    if (asistenciasActuales.length === 0) return mostrarNotificacion('No hay datos', 'error');

    let table = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <!--[if gte mso 9]>
            <xml>
                <x:ExcelWorkbook>
                    <x:ExcelWorksheets>
                        <x:ExcelWorksheet>
                            <x:Name>Asistencias</x:Name>
                            <x:WorksheetOptions>
                                <x:DisplayGridlines/>
                            </x:WorksheetOptions>
                        </x:ExcelWorksheet>
                    </x:ExcelWorksheets>
                </x:ExcelWorkbook>
            </xml>
            <![endif]-->
            <style>
                th { background-color: #39A900; color: white; font-weight: bold; border: 1px solid #ddd; }
                td { border: 1px solid #ddd; padding: 5px; }
            </style>
        </head>
        <body>
            <table>
                <tr>
                    <td colspan="7" style="text-align: center; height: 50px; background-color: #ffffff; border: none;">
                        <h2 style="color: #39A900; margin: 0;">REPORTE DE ASISTENCIAS - ASISTNET</h2>
                    </td>
                </tr>
                <tr>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">FECHA</th>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">FICHA</th>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">DOCUMENTO</th>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">APELLIDOS</th>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">NOMBRES</th>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">ESTADO</th>
                    <th style="background-color: #39A900; color: #ffffff; font-weight: bold; border: 1px solid #ddd; padding: 10px;">OBSERVACIONES</th>
                </tr>
    `;

    asistenciasActuales.forEach(a => {
        let bgColor = '#ffffff';
        let color = '#000000';

        const est = a.estado.toLowerCase();
        if (est.includes('ausente')) { bgColor = '#ffe4e6'; color = '#e53e3e'; }
        else if (est.includes('retardo') || est.includes('retardado')) { bgColor = '#ffedd5'; color = '#c05621'; }
        else if (est.includes('presente') || est.includes('temprano')) { bgColor = '#ecfccb'; color = '#4da00a'; }

        table += `
            <tr>
                <td>${formatearFecha(a.fecha)}</td>
                <td>${a.numero_ficha || ''}</td>
                <td>${a.documento_aprendiz || ''}</td>
                <td>${a.apellido || ''}</td>
                <td>${a.nombre || ''}</td>
                <td style="background-color: ${bgColor}; color: ${color}; font-weight: bold;">${a.estado}</td>
                <td>${a.observaciones || ''}</td>
            </tr>
        `;
    });

    table += '</table></body></html>';

    const blob = new Blob([table], { type: 'application/vnd.ms-excel' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `Asistencias_SENA_${new Date().toISOString().split('T')[0]}.xls`;
    link.click();
}

function exportarPDF() {
    if (asistenciasActuales.length === 0) return mostrarNotificacion('No hay datos', 'error');

    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    // Logos
    if (logoBase64) doc.addImage(logoBase64, 'PNG', 15, 15, 30, 15);
    if (logoSenaBase64) doc.addImage(logoSenaBase64, 'PNG', 170, 10, 25, 25);

    // Título
    doc.setFont("helvetica", "bold");
    doc.setFontSize(16);
    doc.setTextColor(57, 169, 0); // SENA Green
    doc.text("REPORTE DE ASISTENCIAS", 105, 25, { align: "center" });

    doc.setFontSize(10);
    doc.setTextColor(100);
    doc.text(`Generado: ${new Date().toLocaleDateString()}`, 105, 32, { align: "center" });

    // Tabla
    const columns = ["Fecha", "Ficha", "Documento", "Apellidos", "Nombres", "Estado", "Obs"];
    const rows = asistenciasActuales.map(a => [
        formatearFecha(a.fecha),
        a.numero_ficha || '',
        a.documento_aprendiz || '',
        a.apellido || '',
        a.nombre || '',
        a.estado || '',
        a.observaciones || ''
    ]);

    doc.autoTable({
        head: [columns],
        body: rows,
        startY: 40,
        styles: { fontSize: 8, cellPadding: 2 },
        headStyles: { fillColor: [57, 169, 0], textColor: 255 },
        didParseCell: function (data) {
            if (data.section === 'body' && data.column.index === 5) {
                const est = data.cell.raw.toLowerCase();
                if (est.includes('ausente')) {
                    data.cell.styles.textColor = [229, 62, 62]; // Rojo
                    data.cell.styles.fontStyle = 'bold';
                } else if (est.includes('retardo') || est.includes('retardado')) {
                    data.cell.styles.textColor = [192, 86, 33]; // Naranja Oscuro
                    data.cell.styles.fontStyle = 'bold';
                } else if (est.includes('presente') || est.includes('temprano')) {
                    data.cell.styles.textColor = [77, 160, 10]; // Verde Biche Oscuro
                    data.cell.styles.fontStyle = 'bold';
                }
            }
        }
    });

    doc.save(`Reporte_Asistencia_${new Date().toISOString().split('T')[0]}.pdf`);
}

function exportarCSV() {
    if (asistenciasActuales.length === 0) return mostrarNotificacion('No hay datos', 'error');

    let csv = "FECHA,FICHA,DOCUMENTO,APELLIDOS,NOMBRES,ESTADO,OBSERVACIONES\n";

    asistenciasActuales.forEach(a => {
        csv += [
            formatearFecha(a.fecha),
            a.numero_ficha,
            a.documento_aprendiz,
            a.apellido,
            a.nombre,
            a.estado,
            `"${a.observaciones || ''}"`
        ].join(",") + "\n";
    });

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `Asistencias_${new Date().toISOString().split('T')[0]}.csv`;
    link.click();
}

function mostrarNotificacion(mensaje, tipo = 'info') {
    const toast = document.createElement('div');
    toast.textContent = mensaje;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${tipo === 'success' ? '#10b981' : tipo === 'error' ? '#ef4444' : '#3b82f6'};
        color: white;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        z-index: 10000;
        font-weight: 500;
    `;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// Utility debounce
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}
