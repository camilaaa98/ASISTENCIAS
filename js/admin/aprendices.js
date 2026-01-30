/**
 * Gestión de Aprendices
 */

let todosAprendices = [];

document.addEventListener('DOMContentLoaded', () => {
    cargarFichas();
    cargarAprendices();
});

async function cargarFichas() {
    try {
        const response = await fetch('api/fichas.php');
        const fichas = await response.json();
        
        const select = document.getElementById('ficha');
        select.innerHTML = '<option value="">Seleccione...</option>';
        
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

async function cargarAprendices() {
    try {
        const response = await fetch('api/aprendices.php');
        const result = await response.json();

        // Si la API devuelve un array directo o un objeto con data
        todosAprendices = Array.isArray(result) ? result : (result.data || []);
        mostrarAprendices(todosAprendices);
    } catch (error) {
        console.error('Error cargando aprendices:', error);
        todosAprendices = [];
        mostrarAprendices(todosAprendices);
    }
}

function mostrarAprendices(aprendices) {
    const tbody = document.getElementById('tablaAprendices');

    if (!aprendices || aprendices.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No hay aprendices registrados</td></tr>';
        return;
    }

    tbody.innerHTML = aprendices.map(a => `
        <tr>
            <td>${a.documento}</td>
            <td>${a.nombre} ${a.apellido}</td>
            <td>${a.correo}</td>
            <td>${a.numero_ficha}</td>
            <td>
                <span class="badge ${obtenerClaseEstado(a.estado)}">${a.estado}</span>
            </td>
        </tr>
    `).join('');
}

function obtenerClaseEstado(estado) {
    switch(estado) {
        case 'En formación': return 'badge-success';
        case 'Cancelado': return 'badge-danger';
        case 'Retirado': return 'badge-warning';
        default: return 'badge-info';
    }
}

function nuevoAprendiz() {
    document.getElementById('modalTitle').textContent = 'Nuevo Aprendiz';
    document.getElementById('formAprendiz').reset();
    document.getElementById('modalAprendiz').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modalAprendiz').style.display = 'none';
}

async function guardarAprendiz(event) {
    event.preventDefault();

    const formData = {
        tipo_identificacion: document.getElementById('tipoDocumento').value,
        documento: document.getElementById('documento').value,
        nombre: document.getElementById('nombres').value,
        apellido: document.getElementById('apellidos').value,
        correo: document.getElementById('correo').value,
        celular: document.getElementById('celular').value,
        numero_ficha: document.getElementById('ficha').value,
        estado: document.getElementById('estado').value
    };

    try {
        const response = await fetch('api/aprendices.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const result = await response.json();

        if (result.success) {
            alert('✅ Aprendiz guardado exitosamente');
            cerrarModal();
            cargarAprendices();
        } else {
            alert('❌ Error: ' + (result.message || 'Error desconocido'));
        }
    } catch (error) {
        console.error('Error:', error);
        alert('❌ Error al guardar aprendiz');
    }
}

function exportarAprendices() {
    if (todosAprendices.length === 0) {
        alert('No hay datos para exportar');
        return;
    }

    let table = `
        <table border="1">
            <thead>
                <tr style="background-color: #39A900; color: white;">
                    <th>Tipo Doc</th>
                    <th>Documento</th>
                    <th>Nombres</th>
                    <th>Apellidos</th>
                    <th>Correo</th>
                    <th>Celular</th>
                    <th>Ficha</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
    `;

    todosAprendices.forEach(a => {
        table += `
            <tr>
                <td>${a.tipo_identificacion}</td>
                <td>${a.documento}</td>
                <td>${a.nombre}</td>
                <td>${a.apellido}</td>
                <td>${a.correo}</td>
                <td>${a.celular}</td>
                <td>${a.numero_ficha}</td>
                <td>${a.estado}</td>
            </tr>
        `;
    });

    table += '</tbody></table>';

    const blob = new Blob([table], { type: 'application/vnd.ms-excel' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `Reporte_Aprendices_${new Date().toISOString().split('T')[0]}.xls`;
    link.click();
}
