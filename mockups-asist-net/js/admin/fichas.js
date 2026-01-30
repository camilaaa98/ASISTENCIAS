/**
 * Gestión de Fichas - Admin
 */

let todasFichas = [];
let paginaActual = 1;
let totalPaginas = 1;
const ITEMS_POR_PAGINA = 50;

document.addEventListener('DOMContentLoaded', () => {
    cargarProgramas();
    cargarInstructores();
    cargarFichas();

    // Event listeners para filtros
    document.getElementById('filtroSearch')?.addEventListener('input', debounce(aplicarFiltros, 500));
    document.getElementById('filtroPrograma')?.addEventListener('change', aplicarFiltros);
    document.getElementById('filtroEstado')?.addEventListener('change', aplicarFiltros);
});

async function cargarProgramas() {
    try {
        const response = await fetch('api/programas.php');
        const result = await response.json();

        if (result.success) {
            const select = document.getElementById('programa');
            const filtroSelect = document.getElementById('filtroPrograma');

            select.innerHTML = '<option value="">Seleccione...</option>';
            if (filtroSelect) filtroSelect.innerHTML = '<option value="">Todos los Programas</option>';

            result.data.forEach(p => {
                const option = document.createElement('option');
                option.value = p.nombre_programa;
                option.textContent = p.nombre_programa;
                select.appendChild(option);

                if (filtroSelect) {
                    const filterOption = option.cloneNode(true);
                    filtroSelect.appendChild(filterOption);
                }
            });
        }
    } catch (error) {
        console.error('Error cargando programas:', error);
    }
}

let todosInstructores = []; // Variable global para almacenar instructores

async function cargarInstructores() {
    try {
        const response = await fetch('api/usuarios.php?rol=instructor&limit=-1');
        const result = await response.json();

        if (result.success) {
            todosInstructores = result.data; // Guardar globalmente

            const select = document.getElementById('instructorLider');
            select.innerHTML = '<option value="">Seleccione...</option>';

            result.data.forEach(i => {
                const option = document.createElement('option');
                option.value = i.id_usuario;
                option.textContent = `${i.nombre} ${i.apellido}`;
                select.appendChild(option);
            });
        }
    } catch (error) {
        console.error('Error cargando instructores:', error);
    }
}

async function cargarFichas(pagina = 1) {
    try {
        const search = document.getElementById('filtroSearch')?.value || '';
        const programa = document.getElementById('filtroPrograma')?.value || '';
        const estado = document.getElementById('filtroEstado')?.value || '';
        const response = await fetch('api/fichas.php?limit=-1');
        const result = await response.json();

        if (result.success) {
            let fichas = result.data;

            // Filtrado en cliente
            if (search) {
                fichas = fichas.filter(f => f.numero_ficha.toString().includes(search));
            }
            if (programa) {
                fichas = fichas.filter(f => f.nombre_programa === programa);
            }
            if (estado) {
                fichas = fichas.filter(f => f.estado === estado);
            }

            // Paginación en cliente
            const total = fichas.length;
            totalPaginas = Math.ceil(total / ITEMS_POR_PAGINA);
            paginaActual = pagina;

            const start = (pagina - 1) * ITEMS_POR_PAGINA;
            const end = start + ITEMS_POR_PAGINA;
            const fichasPaginadas = fichas.slice(start, end);

            todasFichas = fichas; // Guardar para exportar
            mostrarFichas(fichasPaginadas);
            actualizarPaginacion(pagina, totalPaginas, total);
        }
    } catch (error) {
        console.error('Error cargando fichas:', error);
        mostrarNotificacion('Error al cargar fichas', 'error');
    }
}

function aplicarFiltros() {
    cargarFichas(1);
}

function cambiarPagina(pagina) {
    if (pagina < 1 || pagina > totalPaginas) return;
    cargarFichas(pagina);
}

function actualizarPaginacion(pagina, paginas, total) {
    const paginacionDiv = document.getElementById('paginacion');
    if (!paginacionDiv) return;

    let html = '<div class="pagination" style="display: flex; gap: 5px; align-items: center;">';

    html += `<button onclick="cambiarPagina(${pagina - 1})" 
             ${pagina === 1 ? 'disabled' : ''} class="btn-sm btn-primary" style="opacity: ${pagina === 1 ? 0.5 : 1}">Anterior</button>`;

    html += `<span style="margin: 0 10px;">Página ${pagina} de ${paginas}</span>`;

    html += `<button onclick="cambiarPagina(${pagina + 1})" 
             ${pagina === paginas ? 'disabled' : ''} class="btn-sm btn-primary" style="opacity: ${pagina === paginas ? 0.5 : 1}">Siguiente</button>`;

    html += `<span style="margin-left: 15px;">Total: ${total} registros</span>`;
    html += '</div>';

    paginacionDiv.innerHTML = html;
}

function mostrarFichas(fichas) {
    const tbody = document.getElementById('tablaFichas');

    if (!fichas || fichas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No hay fichas registradas</td></tr>';
        return;
    }

    tbody.innerHTML = fichas.map(f => `
        <tr>
            <td>${f.numero_ficha}</td>
            <td>${f.nombre_programa || 'N/A'}</td>
            <td>${f.jornada || 'N/A'}</td>
            <td>
                <select onchange="cambiarInstructorLider('${f.numero_ficha}', this.value)" 
                        class="form-control" 
                        style="padding: 5px; font-size: 0.9rem; width: 100%; max-width: 250px;">
                    <option value="">Sin asignar</option>
                    ${todosInstructores.map(i => `
                        <option value="${i.id_usuario}" ${f.instructor_lider == i.id_usuario ? 'selected' : ''}>
                            ${i.nombre} ${i.apellido}
                        </option>
                    `).join('')}
                </select>
            </td>
            <td>
                <select onchange="cambiarEstadoFicha('${f.numero_ficha}', this.value)" class="form-control" style="padding: 5px; font-size: 0.9rem;">
                    <option value="Activa" ${f.estado === 'Activa' ? 'selected' : ''}>Activa</option>
                    <option value="Finalizada" ${f.estado === 'Finalizada' ? 'selected' : ''}>Finalizada</option>
                    <option value="Cancelada" ${f.estado === 'Cancelada' ? 'selected' : ''}>Cancelada</option>
                </select>
            </td>
        </tr>
    `).join('');
}

function generarOpcionesInstructor(instructorActual, opcionesBase) {
    // Crear un elemento temporal para manipular las opciones
    const div = document.createElement('div');
    div.innerHTML = `<select>${opcionesBase}</select>`;
    const select = div.firstChild;

    // Marcar la opción seleccionada
    if (instructorActual) {
        const option = select.querySelector(`option[value="${instructorActual}"]`);
        if (option) option.selected = true;
    }

    return select.innerHTML;
}

async function cambiarInstructorLider(numeroFicha, idInstructor) {
    try {
        const response = await fetch('api/fichas.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                numero_ficha: numeroFicha,
                instructor_lider: idInstructor || null
            })
        });

        const result = await response.json();

        if (result.success) {
            mostrarNotificacion('Instructor líder actualizado', 'success');
            mostrarNotificacion(result.message, 'error');
            cargarFichas(paginaActual); // Revertir cambio visual
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error al asignar instructor', 'error');
        cargarFichas(paginaActual);
    }
}

function nuevaFicha() {
    document.getElementById('modalTitle').textContent = 'Nueva Ficha';
    document.getElementById('formFicha').reset();
    document.getElementById('modalFicha').style.display = 'flex';
}

function cerrarModal() {
    document.getElementById('modalFicha').style.display = 'none';
}

async function guardarFicha(event) {
    event.preventDefault();

    const formData = {
        numero_ficha: document.getElementById('numeroFicha').value,
        nombre_programa: document.getElementById('programa').value,
        jornada: document.getElementById('jornada').value,
        estado: document.getElementById('estadoFicha').value,
        instructor_lider: document.getElementById('instructorLider').value
    };

    try {
        const response = await fetch('api/fichas.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(formData)
        });

        const result = await response.json();

        if (result.success) {
            mostrarNotificacion('Ficha guardada exitosamente', 'success');
            cerrarModal();
            cargarFichas();
        } else {
            mostrarNotificacion(result.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error al guardar ficha', 'error');
    }
}

async function eliminarFicha(numero) {
    if (!confirm('¿Está seguro de eliminar esta ficha?')) return;

    try {
        const response = await fetch(`api/fichas.php?numero=${numero}`, {
            method: 'DELETE'
        });

        const result = await response.json();

        if (result.success) {
            mostrarNotificacion('Ficha eliminada', 'success');
            cargarFichas();
        } else {
            mostrarNotificacion(result.message, 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error al eliminar ficha', 'error');
    }
}

async function cambiarEstadoFicha(numeroFicha, nuevoEstado) {
    try {
        const response = await fetch('api/fichas.php', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                numero_ficha: numeroFicha,
                estado: nuevoEstado
            })
        });

        const result = await response.json();

        if (result.success) {
            mostrarNotificacion('Estado actualizado', 'success');
            cargarFichas();
        } else {
            mostrarNotificacion(result.message, 'error');
            cargarFichas(); // Recargar para revertir el cambio visual
        }
    } catch (error) {
        console.error('Error:', error);
        mostrarNotificacion('Error al actualizar estado', 'error');
        cargarFichas();
    }
}

async function exportarFichas() {
    try {
        mostrarNotificacion('Generando reporte...', 'info');

        // Obtener filtros actuales
        const search = document.getElementById('filtroSearch')?.value || '';
        const programa = document.getElementById('filtroPrograma')?.value || '';
        const estado = document.getElementById('filtroEstado')?.value || '';

        // Solicitar TODOS los datos (limit=-1)
        let url = `api/fichas.php?limit=-1`;
        if (search) url += `&search=${encodeURIComponent(search)}`;
        if (programa) url += `&programa=${encodeURIComponent(programa)}`;
        if (estado) url += `&estado=${encodeURIComponent(estado)}`;

        const response = await fetch(url);
        const result = await response.json();

        if (!result.success || !result.data || result.data.length === 0) {
            mostrarNotificacion('No hay datos para exportar', 'warning');
            return;
        }

        let table = `
            <table border="1">
                <thead>
                    <tr style="background-color: #39A900; color: white;">
                        <th>Número Ficha</th>
                        <th>Programa</th>
                        <th>Jornada</th>
                        <th>Instructor Líder</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
        `;

        result.data.forEach(f => {
            table += `
                <tr>
                    <td>${f.numero_ficha}</td>
                    <td>${f.nombre_programa}</td>
                    <td>${f.jornada}</td>
                    <td>${f.nombre_instructor || 'Sin asignar'}</td>
                    <td>${f.estado}</td>
                </tr>
            `;
        });

        table += '</tbody></table>';

        const blob = new Blob(['\uFEFF' + table], { type: 'application/vnd.ms-excel;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `Fichas_${new Date().toISOString().split('T')[0]}.xls`;
        link.click();

        mostrarNotificacion('Archivo exportado exitosamente', 'success');
    } catch (error) {
        console.error('Error exportando:', error);
        mostrarNotificacion('Error al exportar datos', 'error');
    }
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
    `;

    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}
