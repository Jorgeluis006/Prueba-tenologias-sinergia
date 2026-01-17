const API_BASE = '/api';
let token = localStorage.getItem('token') || '';
let currentPage = 1;
let currentSearch = '';

const toastEl = document.getElementById('toast');
const toastBody = toastEl.querySelector('.toast-body');
const toast = new bootstrap.Toast(toastEl, { delay: 2500 });

function showToast(msg, isError = false) {
  toastEl.classList.toggle('text-bg-danger', isError);
  toastEl.classList.toggle('text-bg-primary', !isError);
  toastBody.textContent = msg;
  toast.show();
}

function setAuthHeader(options = {}) {
  return {
    ...options,
    headers: {
      ...(options.headers || {}),
      Authorization: `Bearer ${token}`,
    },
  };
}

async function login() {
  const email = document.getElementById('email').value;
  const password = document.getElementById('password').value;
  try {
    const res = await fetch(`${API_BASE}/login`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email, password }),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'No se pudo iniciar sesión');
    token = data.token;
    localStorage.setItem('token', token);
    showToast('Sesión iniciada');
    await loadLookups();
    await loadPatients();
  } catch (e) {
    showToast(e.message, true);
  }
}

document.getElementById('btnLogin').addEventListener('click', login);

async function loadLookups() {
  await Promise.all([
    fillSelect('tipos-documento', 'tipo_documento_id'),
    fillSelect('generos', 'genero_id'),
    fillSelect('departamentos', 'departamento_id')
  ]);
  document.getElementById('departamento_id').addEventListener('change', loadMunicipios);
  await loadMunicipios();
}

async function fillSelect(endpoint, selectId) {
  const select = document.getElementById(selectId);
  select.innerHTML = '<option value="">Cargando...</option>';
  try {
    const res = await fetch(`${API_BASE}/${endpoint}`, setAuthHeader());
    const data = await res.json();
    if (!res.ok) {
      const msg = (data && data.error) ? data.error : 'No se pudo cargar opciones';
      showToast(msg, true);
      select.innerHTML = '<option value="">—</option>';
      return;
    }
    select.innerHTML = '<option value="">Seleccione</option>' + data.map(opt => `<option value="${opt.id}">${opt.nombre}</option>`).join('');
  } catch (e) {
    showToast('Error cargando opciones', true);
    select.innerHTML = '<option value="">—</option>';
  }
}

async function loadMunicipios() {
  const dep = document.getElementById('departamento_id').value;
  const select = document.getElementById('municipio_id');
  select.innerHTML = '<option value="">Cargando...</option>';
  const url = dep ? `${API_BASE}/municipios?departamento_id=${dep}` : `${API_BASE}/municipios`;
  try {
    const res = await fetch(url, setAuthHeader());
    const data = await res.json();
    if (!res.ok) {
      const msg = (data && data.error) ? data.error : 'No se pudo cargar municipios';
      showToast(msg, true);
      select.innerHTML = '<option value="">—</option>';
      return;
    }
    select.innerHTML = '<option value="">Seleccione</option>' + data.map(opt => `<option value="${opt.id}">${opt.nombre}</option>`).join('');
  } catch (e) {
    showToast('Error cargando municipios', true);
    select.innerHTML = '<option value="">—</option>';
  }
}

async function loadPatients(page = 1, search = '') {
  currentPage = page;
  currentSearch = search;
  const params = new URLSearchParams({ page, per_page: 5 });
  if (search) params.append('search', search);
  try {
    const res = await fetch(`${API_BASE}/pacientes?${params.toString()}`, setAuthHeader());
    const data = await res.json();
    if (!res.ok) {
      if (res.status === 401) {
        showToast('Sesión vencida. Inicia sesión nuevamente', true);
        localStorage.removeItem('token');
        token = '';
        return;
      }
      const msg = (data && data.error) ? data.error : 'Error al cargar pacientes';
      showToast(msg, true);
      return;
    }
    renderPatients(data);
  } catch (e) {
    showToast('No se pudo cargar la lista. Revisa tu conexión.', true);
  }
}

function renderPatients(payload) {
  const data = Array.isArray(payload && payload.data) ? payload.data : [];
  const page = Number.isFinite(payload && payload.page) ? payload.page : 1;
  const pages = Number.isFinite(payload && payload.pages) ? payload.pages : 1;
  const total = Number.isFinite(payload && payload.total) ? payload.total : 0;
  const tbody = document.querySelector('#tablaPacientes tbody');
  tbody.innerHTML = data.map(p => `
    <tr>
      <td>${p.id}</td>
      <td>${p.nombre1} ${p.nombre2 || ''} ${p.apellido1}</td>
      <td>${p.tipo_documento || ''} ${p.numero_documento}</td>
      <td>${p.correo}</td>
      <td>${p.departamento || ''} / ${p.municipio || ''}</td>
      <td class="text-end">
        <button class="btn btn-sm btn-outline-secondary me-1" onclick="editPatient(${p.id})">Editar</button>
        <button class="btn btn-sm btn-outline-danger" onclick="deletePatient(${p.id})">Borrar</button>
      </td>
    </tr>`).join('');

  document.getElementById('paginacionInfo').textContent = `Total: ${total}`;
  const pag = document.getElementById('paginacion');
  pag.innerHTML = '';
  for (let i = 1; i <= pages; i++) {
    const btn = document.createElement('button');
    btn.className = 'btn btn-sm ' + (i === page ? 'btn-primary' : 'btn-outline-primary');
    btn.textContent = i;
    btn.onclick = () => loadPatients(i, currentSearch);
    pag.appendChild(btn);
  }
}

window.editPatient = async function(id) {
  const res = await fetch(`${API_BASE}/pacientes/${id}`, setAuthHeader());
  const p = await res.json();
  ['tipo_documento_id','numero_documento','nombre1','nombre2','apellido1','apellido2','genero_id','departamento_id','correo'].forEach(f => {
    document.getElementById(f).value = p[f] || '';
  });
  document.getElementById('pacienteId').value = p.id;
  await loadMunicipios();
  document.getElementById('municipio_id').value = p.municipio_id;
  if (p.foto_url) {
    const img = document.getElementById('fotoPreview');
    img.src = p.foto_url;
    img.classList.remove('d-none');
  }
}

window.deletePatient = async function(id) {
  if (!confirm('¿Eliminar paciente?')) return;
  const res = await fetch(`${API_BASE}/pacientes/${id}`, setAuthHeader({ method: 'DELETE' }));
  const data = await res.json();
  if (!res.ok) return showToast(data.error || 'No se pudo eliminar', true);
  showToast('Eliminado');
  loadPatients(currentPage, currentSearch);
}

function resetForm() {
  document.getElementById('patientForm').reset();
  document.getElementById('pacienteId').value = '';
  document.getElementById('fotoPreview').classList.add('d-none');
}

document.getElementById('btnReset').addEventListener('click', resetForm);

const fotoInput = document.getElementById('foto');
const fotoPreview = document.getElementById('fotoPreview');
if (fotoInput) {
  fotoInput.addEventListener('change', (e) => {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = () => {
        fotoPreview.src = reader.result;
        fotoPreview.classList.remove('d-none');
      };
      reader.readAsDataURL(file);
    }
  });
}

document.getElementById('patientForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const id = document.getElementById('pacienteId').value;
  const formData = new FormData();
  ['tipo_documento_id','numero_documento','nombre1','nombre2','apellido1','apellido2','genero_id','departamento_id','municipio_id','correo']
    .forEach(f => formData.append(f, document.getElementById(f).value));
  if (fotoInput.files[0]) {
    formData.append('foto', fotoInput.files[0]);
  }
  const method = id ? 'PUT' : 'POST';
  const url = id ? `${API_BASE}/pacientes/${id}` : `${API_BASE}/pacientes`;
  const res = await fetch(url, setAuthHeader({ method, body: formData }));
  const data = await res.json();
  if (!res.ok) return showToast(data.error || 'Revisa los datos', true);
  showToast(id ? 'Actualizado' : 'Creado');
  resetForm();
  loadPatients();
});

// Búsqueda
const searchInput = document.getElementById('search');
document.getElementById('btnBuscar').addEventListener('click', () => loadPatients(1, searchInput.value.trim()));
searchInput.addEventListener('keyup', (e) => {
  if (e.key === 'Enter') loadPatients(1, searchInput.value.trim());
});

// Si ya hay token, cargar data directamente
if (token) {
  loadLookups().then(() => loadPatients()).catch(() => showToast('Token inválido, inicia sesión', true));
}
