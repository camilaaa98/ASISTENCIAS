/**
 * Gestión de Aprendices - Professional Implementation
 * Features: Pagination, Filters, CRUD, Export, Submenus, Biometrics (Shared Lib)
 */

// ========== VARIABLES GLOBALES ==========
let todosAprendices = [];
let paginaActual = 1;
let totalPaginas = 1;
const ITEMS_POR_PAGINA = 50;
let filtroPoblacionActivo = '';

// ========== INICIALIZACIÓN ==========
document.addEventListener('DOMContentLoaded', () => {
    cargarFichas();
    cargarAprendices();

    // Filtros
    // CORRECCIÓN: Se asegura que aplicarFiltros esté definida antes de usarse
    document.getElementById('filtroSearch')?.addEventListener('input', debounce(aplicarFiltros, 500));
    document.getElementById('filtroFicha')?.addEventListener('change', aplicarFiltros);
    document.getElementById('filtroEstado')?.addEventListener('change', aplicarFiltros);
});

// Función de filtrado que faltaba y rompía los filtros
function aplicarFiltros() {
    cargarAprendices(1);
}

// ========== NAVEGACIÓN ==========
function toggleSubmenu(event, submenuId) {
    if (event) event.preventDefault();
    const submenu = document.getElementById(submenuId);
    const parent = submenu.closest('.menu-item');
    if (!submenu || !parent) return;

    if (submenu.classList.contains('show')) {
        submenu.classList.remove('show');
        parent.classList.remove('open');
    } else {
        submenu.classList.add('show');
        parent.classList.add('open');
    }
}

function mostrarSeccion(event, seccionNombre) {
    if (event) event.preventDefault();
    document.querySelectorAll('.content-section').forEach(s => s.classList.remove('active'));

    const seccion = document.getElementById(`seccion-${seccionNombre}`);
    if (seccion) seccion.classList.add('active');

    document.querySelectorAll('.submenu a').forEach(l => l.classList.remove('active'));
    if (event && event.target) event.target.classList.add('active');

    if (seccionNombre === 'poblacion') cargarEstadisticasPoblacion();
}

// ========== CARGA DATOS ==========
async function cargarFichas() {
    try {
        const res = await fetch('api/fichas.php?limit=-1');
        const result = await res.json();
        if (result.success) {
            const sel = document.getElementById('numeroFicha');
            const fil = document.getElementById('filtroFicha');
            if (sel) {
                sel.innerHTML = '<option value="">Seleccione...</option>';
                result.data.forEach(f => sel.insertAdjacentHTML('beforeend', `<option value="${f.numero_ficha}">${f.numero_ficha} - ${f.nombre_programa || ''}</option>`));
            }
            if (fil) {
                fil.innerHTML = '<option value="">Todas las fichas</option>';
                result.data.forEach(f => fil.insertAdjacentHTML('beforeend', `<option value="${f.numero_ficha}">${f.numero_ficha} - ${f.nombre_programa || ''}</option>`));
            }
        }
    } catch (e) { console.error(e); }
}

async function cargarAprendices(pagina = 1) {
    try {
        const search = document.getElementById('filtroSearch')?.value || '';
        const ficha = document.getElementById('filtroFicha')?.value || '';
        const estado = document.getElementById('filtroEstado')?.value || '';

        let url = `api/aprendices.php?page=${pagina}&limit=${ITEMS_POR_PAGINA}`;
        if (search) url += `&search=${encodeURIComponent(search)}`;
        if (ficha) url += `&ficha=${encodeURIComponent(ficha)}`;
        if (estado) url += `&estado=${encodeURIComponent(estado)}`;
        if (filtroPoblacionActivo) url += `&poblacion=${encodeURIComponent(filtroPoblacionActivo)}`;

        const response = await fetch(url);
        const result = await response.json();

        if (result.success) {
            todosAprendices = result.data;
            paginaActual = result.pagination.page;
            totalPaginas = result.pagination.pages;

            // Consultar biometría en segundo plano
            result.data.forEach(async (a) => {
                if (typeof consultarEstadoBiometria === 'function') {
                    try {
                        const estadoBio = await consultarEstadoBiometria('aprendiz', a.documento);
                        a.tiene_biometria = estadoBio.tiene_biometria || false;
                    } catch (e) { }
                }
            });

            mostrarAprendices(todosAprendices);
            setTimeout(() => mostrarAprendices(todosAprendices), 500); // Refrescar iconos
            actualizarPaginacion(result.pagination);
        } else {
            document.getElementById('tablaAprendices').innerHTML = '<tr><td colspan="9" class="text-center">No datos</td></tr>';
        }
    } catch (e) {
        console.error(e);
        mostrarNotificacion('Error cargando aprendices', 'error');
    }
}

function mostrarAprendices(aprendices) {
    const tbody = document.getElementById('tablaAprendices');
    if (!tbody) return;

    if (!aprendices || aprendices.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center">No se encontraron aprendices registrados</td></tr>';
        return;
    }

    tbody.innerHTML = aprendices.map(a => {
        // Icono de Biometría
        const bioIcon = a.tiene_biometria
            ? '<i class="fas fa-check-circle" style="color: #39A900; font-size: 1.2rem;" title="Biometría Registrada"></i>'
            : '<i class="fas fa-times-circle" style="color: #ccc; font-size: 1.2rem;" title="Biometría Pendiente"></i>';

        // Badges para tipo de población
        let badges = '';
        if (a.tipo_poblacion) {
            badges = a.tipo_poblacion.split(',').map(p =>
                `<span class="badge" style="background: #e0e7ff; color: #3730a3; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem; margin-right: 2px; white-space: nowrap;">${p.trim()}</span>`
            ).join(' ');
        } else {
            badges = '<span style="color: #9ca3af; font-size: 0.8rem;">-</span>';
        }

        // Color del estado para el select
        let statusColor = '#374151';
        if (a.estado === 'EN FORMACION' || a.estado === 'En formación') statusColor = '#39A900';
        else if (a.estado === 'CANCELADO' || a.estado === 'RETIRADO') statusColor = '#ef4444';
        else if (a.estado === 'POR CERTIFICAR') statusColor = '#f59e0b';

        return `
            <tr class="hover-row">
                <td style="font-weight: 500;">${a.documento}</td>
                <td>${a.nombre}</td>
                <td>${a.apellido}</td>
                <td style="font-size: 0.9rem;">${a.correo}</td>
                <td>${a.numero_ficha ? '<span style="font-weight:600">' + a.numero_ficha + '</span>' : '<span style="color:#ccc">N/A</span>'}</td>
                <td>${badges}</td>
                <td>
                    <select onchange="cambiarEstadoAprendiz('${a.documento}',this.value)" 
                            class="form-control status-select" 
                            style="width: 140px; padding: 4px 8px; font-size: 0.85rem; border: 1px solid #e5e7eb; color: ${statusColor}; font-weight: 600;">
                        <option value="INDUCCION" ${a.estado === 'INDUCCION' ? 'selected' : ''}>INDUCCION</option>
                        <option value="EN FORMACION" ${a.estado === 'EN FORMACION' || a.estado === 'En formación' ? 'selected' : ''}>EN FORMACION</option>
                        <option value="CANCELADO" ${a.estado === 'CANCELADO' ? 'selected' : ''}>CANCELADO</option>
                        <option value="RETIRADO" ${a.estado === 'RETIRADO' ? 'selected' : ''}>RETIRADO</option>
                        <option value="POR CERTIFICAR" ${a.estado === 'POR CERTIFICAR' ? 'selected' : ''}>POR CERTIFICAR</option>
                    </select>
                </td>
                <td class="text-center" style="vertical-align: middle;">
                     <div style="display: flex; align-items: center; justify-content: center; gap: 10px;">
                        ${bioIcon}
                        <button onclick="registrarBiometriaAprendiz('${a.documento}')" class="btn-icon btn-purple" 
                                style="background-color: #8b5cf6; color: white; width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;" 
                                title="Gestionar Biometría"
                                onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                            <i class="fas fa-camera"></i>
                        </button>
                    </div>
                </td>
                <td class="text-center" style="vertical-align: middle;">
                    <div style="display: flex; justify-content: center; gap: 8px;">
                        <button onclick="editarAprendiz('${a.documento}')" class="btn-icon btn-blue" 
                                style="background-color: #3b82f6; color: white; width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;"
                                title="Editar"
                                onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button onclick="eliminarAprendiz('${a.documento}')" class="btn-icon btn-red" 
                                style="background-color: #ef4444; color: white; width: 32px; height: 32px; border-radius: 6px; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;"
                                title="Eliminar"
                                onmouseover="this.style.opacity='0.9'" onmouseout="this.style.opacity='1'">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function actualizarPaginacion(p) {
    const d = document.getElementById('paginacion');
    if (!d) return;
    d.innerHTML = `
        <div style="display:flex;gap:10px;justify-content:center;margin-top:10px;">
            ${p.page > 1 ? `<button onclick="cargarAprendices(${p.page - 1})" class="btn-secondary">Anterior</button>` : ''}
            <span>Página ${p.page} de ${p.pages}</span>
            ${p.page < p.pages ? `<button onclick="cargarAprendices(${p.page + 1})" class="btn-secondary">Siguiente</button>` : ''}
        </div>
    `;
}

// ========== CRUD ==========
function nuevoAprendiz() {
    document.getElementById('modalTitulo').textContent = 'Nuevo Aprendiz';
    document.getElementById('formAprendiz').reset();
    document.getElementById('aprendizId').value = '';
    document.querySelectorAll('input[name="poblacion[]"]').forEach(cb => cb.checked = false);
    document.getElementById('modalAprendiz').style.display = 'flex';
}

function editarAprendiz(doc) {
    const a = todosAprendices.find(x => x.documento == doc);
    if (!a) return;
    document.getElementById('modalTitulo').textContent = 'Editar Aprendiz';
    document.getElementById('aprendizId').value = doc;
    document.getElementById('tipoIdentificacion').value = a.tipo_identificacion;
    document.getElementById('documento').value = a.documento;
    document.getElementById('nombres').value = a.nombre;
    document.getElementById('apellidos').value = a.apellido;
    document.getElementById('correo').value = a.correo;
    document.getElementById('celular').value = a.celular || '';
    document.getElementById('numeroFicha').value = a.numero_ficha;
    document.getElementById('estado').value = a.estado;

    document.querySelectorAll('input[name="poblacion[]"]').forEach(cb => cb.checked = false);
    if (a.tipo_poblacion) {
        a.tipo_poblacion.split(',').forEach(p => {
            // Normalizar valor para comparar (trim y manejo de posibles diferencias)
            const val = p.trim();
            // Buscar input por valor exacto
            const cb = document.querySelector(`input[name="poblacion[]"][value="${val}"]`);
            if (cb) {
                cb.checked = true;
            } else {
                console.warn('Opcion de poblacion no encontrada en formulario:', val);
            }
        });
    }
    document.getElementById('modalAprendiz').style.display = 'flex';
}

function cerrarModal() { document.getElementById('modalAprendiz').style.display = 'none'; }

async function guardarAprendiz(e) {
    e.preventDefault();
    const docOrig = document.getElementById('aprendizId').value;
    const esEdicion = !!docOrig;

    // Checkboxes
    const checked = Array.from(document.querySelectorAll('input[name="poblacion[]"]:checked')).map(c => c.value);

    const body = {
        tipo_identificacion: document.getElementById('tipoIdentificacion').value,
        documento: document.getElementById('documento').value,
        nombre: document.getElementById('nombres').value,
        apellido: document.getElementById('apellidos').value,
        correo: document.getElementById('correo').value,
        celular: document.getElementById('celular').value,
        numero_ficha: document.getElementById('numeroFicha').value,
        estado: document.getElementById('estado').value,
        tipo_poblacion: checked.join(',')
    };

    try {
        const res = await fetch(esEdicion ? `api/aprendices.php?documento=${docOrig}` : 'api/aprendices.php', {
            method: esEdicion ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(body)
        });
        const r = await res.json();
        if (r.success) {
            mostrarNotificacion(r.message, 'success');
            cerrarModal();
            cargarAprendices(paginaActual);
        } else {
            mostrarNotificacion(r.message, 'error');
        }
    } catch (er) { mostrarNotificacion('Error guardando', 'error'); }
}

async function eliminarAprendiz(doc) {
    if (!confirm('¿Eliminar aprendiz?')) return;
    try {
        await fetch(`api/aprendices.php?documento=${doc}`, { method: 'DELETE' });
        mostrarNotificacion('Eliminado', 'success');
        cargarAprendices(paginaActual);
    } catch (e) { mostrarNotificacion('Error', 'error'); }
}

async function cambiarEstadoAprendiz(doc, est) {
    try {
        await fetch(`api/aprendices.php?documento=${doc}`, { method: 'PUT', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ estado: est }) });
        mostrarNotificacion('Estado actualizado', 'success');
    } catch (e) { mostrarNotificacion('Error', 'error'); }
}

// ========== BIOMETRÍA ROBUSTA ==========
// COPIA EXACTA DE LA LÓGICA DE USUARIOS (js/admin/usuarios.js)

async function registrarBiometriaAprendiz(documento) {
    const aprendiz = todosAprendices.find(a => a.documento == documento);
    if (!aprendiz) { mostrarNotificacion('Aprendiz no encontrado', 'error'); return; }

    if (aprendiz.estado === 'CANCELADO' || aprendiz.estado === 'RETIRADO') {
        mostrarNotificacion('No se puede registrar biometría en este estado', 'error'); return;
    }

    try {
        const estadoBio = await consultarEstadoBiometria('aprendiz', documento);
        if (estadoBio.success && estadoBio.tiene_biometria) {
            const confirmar = confirm(`${aprendiz.nombre} ${aprendiz.apellido} ya tiene biometría registrada.\n\n¿Desea RE-REGISTRAR (actualizar) la biometría?\n\n⚠ Esto reemplazará el registro anterior.`);
            if (!confirmar) return;
        }
    } catch (e) { }

    // Crear modal IDÉNTICO a usuarios.js
    const modal = document.createElement('div');
    modal.id = 'modalBiometriaAprendiz';

    // Estilos exactos de usuarios.js
    modal.style.cssText = `
        display: flex;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.7);
        z-index: 10000;
        align-items: center;
        justify-content: center;
    `;

    // HTML interno exacto de usuarios.js (adaptado solo nombre/ID variables)
    modal.innerHTML = `
        <div style="background: white; padding: 30px; border-radius: 12px; max-width: 600px; width: 90%;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
                <h3 style="margin: 0;">Registro Biométrico - ${aprendiz.nombre} ${aprendiz.apellido}</h3>
                <button onclick="cerrarModalBiometriaAprendiz()" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
            </div>
            
            <div style="text-align: center; margin-bottom: 15px;">
                <p style="color: #666; margin: 5px 0; font-size: 0.9rem;">Coloque su rostro dentro del círculo guía</p>
                <p style="color: #10b981; font-weight: 600; margin: 5px 0; font-size: 0.95rem;" id="estadoDeteccion">Inicializando cámara...</p>
            </div>
            
            <div style="position: relative; background: #000; border-radius: 8px; overflow: hidden; margin-bottom: 20px;">
                <video id="videoBiometriaAprendiz" autoplay playsinline style="width: 100%; height: 400px; object-fit: cover;"></video>
                <canvas id="canvasBiometriaAprendiz" style="position: absolute; top: 0; left: 0; width: 100%; height: 400px; pointer-events: none;"></canvas>
                <div id="overlayGuiaAprendiz" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); 
                     width: 250px; height: 300px; border: 4px solid #6b7280; border-radius: 50%; 
                     transition: border-color 0.3s ease;"></div>
            </div>
            
            <div id="mensajeCapturaAprendiz" style="text-align: center; margin-bottom: 15px; min-height: 24px; color: #666; font-size: 0.9rem;"></div>
            
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button id="btnCapturarAprendiz" onclick="capturarBiometriaAprendiz('${documento}')" 
                        class="btn-primary" style="padding: 12px 24px; background: #10b981; display: none;" disabled>
                    <i class="fas fa-camera"></i> Capturar Rostro
                </button>
                <button onclick="cerrarModalBiometriaAprendiz()" class="btn-primary" 
                        style="padding: 12px 24px; background: #6b7280;">
                    Cancelar
                </button>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: 640, height: 480 } });
        const video = document.getElementById('videoBiometriaAprendiz');
        video.srcObject = stream;
        window.streamBiometriaAprendiz = stream;

        await new Promise(resolve => {
            video.onloadedmetadata = () => { video.play(); resolve(); };
        });

        iniciarDeteccionTiempoReal(video);

    } catch (error) {
        console.error('Error cámara:', error);
        mostrarNotificacion('Error al acceder a la cámara', 'error');
        cerrarModalBiometriaAprendiz();
    }
}

async function iniciarDeteccionTiempoReal(videoElement) {
    const overlayGuia = document.getElementById('overlayGuiaAprendiz');
    const estadoDeteccion = document.getElementById('estadoDeteccion');
    const btnCapturar = document.getElementById('btnCapturarAprendiz');

    if (!overlayGuia || !estadoDeteccion) return;

    window.deteccionBiometriaActiva = true;
    window.capturaEnProceso = false;
    let rostroBuenoDetectado = false;
    let contadorRostroEstable = 0;

    async function detectar() {
        if (!window.deteccionBiometriaActiva || !videoElement) return;

        try {
            if (typeof Human === 'undefined' || !window.getHuman) { setTimeout(detectar, 500); return; }

            // Asegurar instancia única
            const human = await getHuman();
            const result = await human.detect(videoElement);

            const canvas = document.getElementById('canvasBiometriaAprendiz');
            if (canvas) {
                const ctx = canvas.getContext('2d');
                canvas.width = videoElement.videoWidth;
                canvas.height = videoElement.videoHeight;
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                if (result.face && result.face.length === 1 && typeof dibujarLandmarksFaciales === 'function') {
                    dibujarLandmarksFaciales(canvas, result.face[0].mesh, result.face[0].faceScore);
                }
            }

            if (result.face && result.face.length === 1) {
                const face = result.face[0];
                const confianza = face.faceScore || face.boxScore || 0;

                if (confianza >= 0.7) {
                    overlayGuia.style.borderColor = '#10b981';
                    estadoDeteccion.textContent = '✓ Rostro detectado correctamente';
                    estadoDeteccion.style.color = '#10b981';
                    btnCapturar.disabled = false;
                    btnCapturar.style.display = 'inline-block';

                    contadorRostroEstable++;
                    if (contadorRostroEstable >= 3 && !window.capturaEnProceso && !rostroBuenoDetectado) {
                        rostroBuenoDetectado = true;
                        window.capturaEnProceso = true;
                        estadoDeteccion.textContent = '📸 Capturando automáticamente...';

                        // En usuarios.js se extrae ID del onclick, aquí es directo pero mantengo lógica similar
                        setTimeout(() => {
                            // Obtener ID del onclick del botón para ser seguro
                            const match = btnCapturar.getAttribute('onclick').match(/'([^']+)'/);
                            if (match) capturarBiometriaAprendiz(match[1]);
                        }, 500);
                    }
                } else {
                    contadorRostroEstable = 0;
                    overlayGuia.style.borderColor = '#f59e0b';
                    estadoDeteccion.textContent = 'Mejore la iluminación/Posición';
                    estadoDeteccion.style.color = '#f59e0b';
                    btnCapturar.disabled = true;
                }
            } else {
                contadorRostroEstable = 0;
                overlayGuia.style.borderColor = '#6b7280';
                estadoDeteccion.textContent = 'Buscando rostro...';
                estadoDeteccion.style.color = '#6b7280';
                btnCapturar.disabled = true;
            }

            if (window.deteccionBiometriaActiva && !window.capturaEnProceso) {
                requestAnimationFrame(detectar);
            }

        } catch (e) {
            console.error(e);
            if (window.deteccionBiometriaActiva) setTimeout(detectar, 1000);
        }
    }
    detectar();
}

async function capturarBiometriaAprendiz(documento) {
    const video = document.getElementById('videoBiometriaAprendiz');
    const btnCapturar = document.getElementById('btnCapturarAprendiz');
    const mensaje = document.getElementById('mensajeCapturaAprendiz');

    if (btnCapturar.disabled && btnCapturar.textContent !== 'Capturando automáticamente...') return;

    btnCapturar.disabled = true;
    mensaje.textContent = 'Procesando captura...';
    mensaje.style.color = '#3b82f6';

    try {
        // Usar función robusta de facial-recognition.js
        const resultado = await capturarRostro(video);

        if (!resultado.success) {
            mensaje.textContent = resultado.mensaje;
            mensaje.style.color = '#ef4444';
            btnCapturar.disabled = false;
            window.capturaEnProceso = false;
            return;
        }

        mensaje.textContent = `Guardando biometría (${Math.round(resultado.confianza * 100)}%)...`;

        const registroResult = await registrarBiometria('aprendiz', documento, resultado.embedding);

        if (registroResult.success) {
            mostrarNotificacion("Biometría registrada exitosamente", "success");
            cerrarModalBiometriaAprendiz();
            cargarAprendices(paginaActual);
        } else {
            mensaje.textContent = 'Error al guardar: ' + (registroResult.message || 'Error desconocido');
            mensaje.style.color = '#ef4444';
            btnCapturar.disabled = false;
            window.capturaEnProceso = false;
        }
    } catch (e) {
        console.error(e);
        mostrarNotificacion("Error procesando biometría", "error");
        btnCapturar.disabled = false;
        window.capturaEnProceso = false;
    }
}

function cerrarModalBiometriaAprendiz() {
    window.deteccionBiometriaActiva = false;
    if (window.streamBiometriaAprendiz) {
        window.streamBiometriaAprendiz.getTracks().forEach(track => track.stop());
    }
    const modal = document.getElementById('modalBiometriaAprendiz');
    if (modal) {
        modal.remove();
    }
}

// ========== STATS & UTILS ==========
function cargarEstadisticasPoblacion() {
    fetch('api/aprendices.php?limit=1000').then(r => r.json()).then(d => {
        if (!d.success) return;
        const c = { mujer: 0, indigena: 0, afro: 0, victima: 0, campesina: 0, rap: 0, discapacidad: 0, otro: 0 };
        d.data.forEach(a => {
            if (!a.tipo_poblacion) return;
            const p = a.tipo_poblacion.toLowerCase();
            if (p.includes('mujer')) c.mujer++;
            if (p.includes('indígena')) c.indigena++;
            if (p.includes('afro')) c.afro++;
            if (p.includes('víctima')) c.victima++;
            if (p.includes('campesina')) c.campesina++;
            if (p.includes('rap')) c.rap++;
            if (p.includes('discapacidad')) c.discapacidad++;
            if (p.includes('otro')) c.otro++;
        });
        Object.keys(c).forEach(k => { const el = document.getElementById(`count-${k}`); if (el) el.textContent = c[k]; });
    });
}
function filtrarPorPoblacion(tipo) {
    const map = { mujer: 'Mujer', indigena: 'Indígena', afrodescendiente: 'Afro', victima: 'Víctima', campesina: 'Campesina', rap: 'Rap', discapacidad: 'Discapacidad' };
    filtroPoblacionActivo = map[tipo] || '';
    mostrarSeccion(null, 'lista');
    cargarAprendices(1);
}
function mostrarNotificacion(m, t = 'info') {
    const d = document.createElement('div');
    d.className = `notificacion ${t}`;
    d.textContent = m;
    d.style.cssText = `position:fixed;top:20px;right:20px;padding:15px;background:${t === 'success' ? '#10b981' : '#ef4444'};color:white;z-index:9999;border-radius:5px;`;
    document.body.appendChild(d);
    setTimeout(() => d.remove(), 3000);
}
function debounce(f, w) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => f(...a), w); } }
