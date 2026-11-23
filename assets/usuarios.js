const $ = id => document.getElementById(id);
const CSRF = document.querySelector('meta[name="csrf"]').content;
const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const fecha = f => `${f.slice(8, 10)}/${f.slice(5, 7)}/${f.slice(0, 4)}`;

let usuarios = [], miId = 0, usuarioClave = null;

/* ---------- Comunicación con la API ---------- */
async function api(metodo, cuerpo) {
    const res = await fetch('api/usuarios.php', {
        method: metodo,
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined
    });
    if (res.status === 401) { location.href = 'index.php?error=acceso_denegado'; throw new Error('Sesión expirada'); }
    let d = {};
    try { d = await res.json(); } catch (e) {}
    if (!res.ok || d.status === 'error') throw new Error(d.mensaje || 'Error inesperado.');
    return d;
}

function aviso(id, texto, tipo) {
    const el = $(id);
    el.textContent = texto;
    el.className = 'aviso-form ' + (tipo || '');
}

/* ---------- Lista ---------- */
async function cargar() {
    try {
        const d = await api('GET');
        usuarios = d.usuarios; miId = d.yo;
        pintar();
    } catch (e) { aviso('msgLista', e.message, 'err'); }
}

function pintar() {
    const filas = usuarios.map(u => {
        const soyYo = u.id === miId, activo = parseInt(u.activo) === 1;
        return `<tr>
            <td>${esc(u.nombre)}${soyYo ? ' <small>(tú)</small>' : ''}</td>
            <td>${esc(u.email)}</td>
            <td><span class="rol ${u.rol === 'ADMIN' ? 'admin' : ''}">${u.rol === 'ADMIN' ? 'Administrador' : 'Operador'}</span></td>
            <td class="${activo ? '' : 'est-off'}">${activo ? 'Activo' : 'Desactivado'}</td>
            <td>${esc(fecha(u.creado_en))}</td>
            <td class="acciones">
                <button class="btn chico" data-accion="clave" data-id="${u.id}">Cambiar contraseña</button>
                <button class="btn chico ${activo ? 'peligro' : ''}" data-accion="estado" data-id="${u.id}" ${soyYo ? 'disabled title="No puede desactivar su propio usuario"' : ''}>${activo ? 'Desactivar' : 'Activar'}</button>
            </td></tr>`;
    }).join('');
    $('tablaUsuarios').innerHTML =
        '<thead><tr><th>Nombre</th><th>Usuario</th><th>Rol</th><th>Estado</th><th>Creado</th><th></th></tr></thead><tbody>' + filas + '</tbody>';
}

/* ---------- Acciones de la lista (cambiar contraseña / activar o desactivar) ---------- */
$('tablaUsuarios').addEventListener('click', async e => {
    const b = e.target.closest('button[data-accion]');
    if (!b) return;
    const u = usuarios.find(x => x.id === parseInt(b.dataset.id));
    if (!u) return;

    if (b.dataset.accion === 'clave') {
        usuarioClave = u;
        $('dlgTitulo').textContent = `Nueva contraseña para ${u.nombre}`;
        $('formPass').reset(); aviso('pMsg', '', 'err');
        $('dlgPass').showModal();
        return;
    }

    const activar = parseInt(u.activo) !== 1;
    if (!activar && !confirm(`¿Desactivar a ${u.nombre}? No podrá iniciar sesión hasta que lo actives de nuevo.`)) return;
    try {
        const d = await api('POST', { accion: 'estado', id: u.id, activo: activar ? 1 : 0 });
        aviso('msgLista', d.mensaje, 'ok');
        cargar();
    } catch (err) { aviso('msgLista', err.message, 'err'); }
});

/* ---------- Diálogo de contraseña ---------- */
$('pCancelar').onclick = () => $('dlgPass').close();
$('formPass').addEventListener('submit', async e => {
    e.preventDefault();
    try {
        const d = await api('POST', { accion: 'password', id: usuarioClave.id, password: $('pNueva').value, password2: $('pRep').value });
        $('dlgPass').close();
        aviso('msgLista', d.mensaje, 'ok');
    } catch (err) { aviso('pMsg', err.message, 'err'); }
});

/* ---------- Crear operador ---------- */
$('formNuevo').addEventListener('submit', async e => {
    e.preventDefault();
    aviso('msgForm', '');
    try {
        const d = await api('POST', {
            accion: 'crear', nombre: $('nNombre').value, email: $('nEmail').value,
            password: $('nPass').value, password2: $('nPass2').value
        });
        $('formNuevo').reset();
        aviso('msgForm', d.mensaje, 'ok');
        cargar();
    } catch (err) { aviso('msgForm', err.message, 'err'); }
});

cargar();