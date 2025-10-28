// Variables DOM definidas más tarde después de DOMContentLoaded
let loginSection, dashboard, usuarioInput, claveInput, errorMsg, contenido;

// Usuarios y contraseñas válidos
const usuariosVal = {
  rectoria: "1234",
  talento: "abcd",
  admin: "rinrom",
};
let usuarioActivo = '';

// Función validarLogin (se usa desde el botón y teclado)
function validarLogin() {
  if (!usuarioInput || !claveInput || !loginSection || !dashboard || !errorMsg) return;
  const user = usuarioInput.value.trim();
  const pass = claveInput.value.trim();
  if (usuariosVal[user] === pass) {
    usuarioActivo = user;
    errorMsg.innerText = "";
    loginSection.style.display = "none";
    dashboard.style.display = "block";
    dashboard.classList.add("active");
    mostrarBienvenida();
  } else {
    errorMsg.innerText = "Usuario o contraseña incorrectos";
  }
}

// inicializar referencias y listeners cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
  loginSection = document.getElementById("login");
  dashboard = document.getElementById("dashboard");
  usuarioInput = document.getElementById("usuario");
  claveInput = document.getElementById("clave");
  errorMsg = document.getElementById("error");
  contenido = document.getElementById("contenido");

  // activar Enter en inputs (si existen)
  [usuarioInput, claveInput].forEach(el => {
    if (!el) return;
    el.addEventListener("keyup", e => {
      if (e.key === "Enter") validarLogin();
    });
  });

  // Conectar botón de login si existe (soporta <button id="btnLogin"> o input dentro de #login)
  const btnLogin = document.querySelector('#login button[type="button"], #login button#btnLogin, #login input[type="submit"], #login button[type="submit"]');
  if (btnLogin) {
    btnLogin.addEventListener('click', (e) => {
      e.preventDefault();
      validarLogin();
    });
  }

  // opcional: si login está dentro de un <form>, interceptar submit
  const loginForm = document.querySelector('#login form');
  if (loginForm) {
    loginForm.addEventListener('submit', (e) => {
      e.preventDefault();
      validarLogin();
    });
  }
});

// Mostrar pantalla de bienvenida
function mostrarBienvenida() {
  const saludo = "Bienvenido al Sistema INTEGRA";
  contenido.innerHTML = `
    <div class="bienvenida">
      <h2>${saludo}</h2>
      <p class="intro">
        Este sistema ha sido diseñado para fortalecer la gestión del personal del <strong>Liceo Militar de Honduras</strong>, 
        promoviendo la excelencia, la disciplina y el compromiso institucional.
      </p>
      <blockquote class="frase-motivacional">
        "La disciplina forma líderes, el talento los perfecciona."
      </blockquote>
      <div class="info-box">
        <p><strong>¿Qué puedes hacer aquí?</strong></p>
        <ul>
          <li> - Consultar historial del personal</li>
          <li> - Visualizar reportes</li>
        </ul>
      </div>
    </div>
  `;
}

// Mostrar la sección correspondiente
function mostrar(seccion) {
  if (seccion === "oficiales") {
    fetch('historial_oficiales.php')
      .then(res => res.text())
      .then(html => {
        contenido.innerHTML = html;
        contenido.classList.remove("fade-in");
        void contenido.offsetWidth;
        contenido.classList.add("fade-in");
        inicializarEventosOficiales();
      })
      .catch(err => console.error('Error cargando oficiales:', err));
  } else if (seccion === "mantenimiento") {
    fetch('personal_mantenimiento.php')
      .then(res => res.text())
      .then(html => {
        contenido.innerHTML = html;
        contenido.classList.remove("fade-in");
        void contenido.offsetWidth;
        contenido.classList.add("fade-in");
        inicializarEventosMantenimiento();
      })
      .catch(err => console.error('Error cargando mantenimiento:', err));
  } else if (seccion === "profesores") { 
    fetch('docentes.php')
      .then(res => res.text())
      .then(html => {
        contenido.innerHTML = html;
        contenido.classList.remove("fade-in");
        void contenido.offsetWidth;
        contenido.classList.add("fade-in");
        inicializarEventosDocentes();
      })
      .catch(err => console.error('Error cargando docentes:', err));
  } else if (seccion === "administrativo") { 
    fetch('personal_administrativo.php')
      .then(res => res.text())
      .then(html => {
        contenido.innerHTML = html;
        contenido.classList.remove("fade-in");
        void contenido.offsetWidth;
        contenido.classList.add("fade-in");
        inicializarEventosAdministrativo();
      })
      .catch(err => console.error('Error cargando administrativo:', err));
  } else if (seccion === "reportes") {
    fetch('dashboard.php')
      .then(res => res.text())
      .then(html => {
        contenido.innerHTML = html;
        contenido.classList.remove("fade-in");
        void contenido.offsetWidth;
        contenido.classList.add("fade-in");
      })
      .catch(err => console.error('Error cargando dashboard:', err)); 
  } else {
    mostrarBienvenida();
  }
}

// === FUNCIONES PARA OFICIALES ===
function mostrarFormOficial() {
  document.getElementById('formDivOficial').style.display = 'flex';
}

function cerrarFormOficial() {
  document.getElementById('formDivOficial').style.display = 'none';
  document.getElementById('oficialForm').reset();
  document.getElementById('ofId').value = '';
}

// ✅ FUNCIÓN EDITAROFICIAL COMPLETAMENTE CORREGIDA
function editarOficial(data) {
  mostrarFormOficial();
  
  // Campos básicos (con nombres correctos según el HTML)
  document.getElementById('ofId').value = data.id || '';
  document.getElementById('ofNombre').value = data.nombre || '';
  document.getElementById('ofRango').value = data.rango || '';
  document.getElementById('ofAniosAsignado').value = data.anio || '';
  document.getElementById('ofNotas').value = data.notas || '';
  
  // Datos personales
  document.getElementById('ofNumeroIdentificacion').value = data.numero_identificacion || '';
  document.getElementById('ofFechaNacimiento').value = data.fecha_nacimiento || '';
  document.getElementById('ofNumeroTelefono').value = data.numero_telefono || '';
  document.getElementById('ofDireccion').value = data.direccion || '';
  document.getElementById('ofEstadoCivil').value = data.estado_civil || '';
  document.getElementById('ofDepartamento').value = data.departamento || '';
  document.getElementById('ofGenero').value = data.genero || '';
  
  // Datos médicos
  document.getElementById('ofTipoSangre').value = data.tipo_sangre || '';
  document.getElementById('ofEnfermedades').value = data.enfermedades_cronicas || '';
  document.getElementById('ofEstadoSalud').value = data.estado_salud || '';
  
  // ✅ Checkbox de alergias
  const alergiasCheck = document.getElementById('ofTieneAlergias');
  if (alergiasCheck) {
    const tieneAlergias = !!data.alergias && data.alergias.trim() !== '';
    alergiasCheck.checked = tieneAlergias;
    document.getElementById('ofCampoAlergias').style.display = tieneAlergias ? 'block' : 'none';
    if (tieneAlergias) {
      document.getElementById('ofAlergias').value = data.alergias || '';
    }
  }
  
  // ✅ Checkbox de accidentes
  const accidenteCheck = document.getElementById('ofTieneAccidente');
  if (accidenteCheck) {
    const tieneAccidentes = !!data.accidentes_laborales && data.accidentes_laborales.trim() !== '';
    accidenteCheck.checked = tieneAccidentes;
    document.getElementById('ofCampoAccidente').style.display = tieneAccidentes ? 'block' : 'none';
    if (tieneAccidentes) {
      document.getElementById('ofFechaAccidente').value = data.fecha_accidente || '';
      document.getElementById('ofAccidentes').value = data.accidentes_laborales || '';
    }
  }
  
  // ✅ Checkbox EPP
  const eppCheckbox = document.getElementById('ofUsaEPP');
  if (eppCheckbox) {
    eppCheckbox.checked = data.usa_epp == 1;
  }
  
  // Estado del oficial
  document.getElementById('ofEstado').value = data.estado || 'activo';
}

function eliminarOficial(id) {
  if (!confirm('¿Eliminar oficial? Esta acción no se puede deshacer.')) return;
  fetch('', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'delete=' + id
  }).then(() => location.reload());
}

// ✅ INICIALIZACIÓN DE EVENTOS (SE EJECUTA AL CARGAR)
function inicializarEventosOficiales() {
  // EVENTO SUBMIT DEL FORMULARIO
  const form = document.getElementById('oficialForm');
  if (form) {
    // Remover listeners anteriores para evitar duplicados
    form.replaceWith(form.cloneNode(true));
    const formNuevo = document.getElementById('oficialForm');
    
    formNuevo.addEventListener('submit', function(e) {
      e.preventDefault();
      console.log('📤 Enviando formulario de oficial...');
      
      const formData = new FormData(this);
      formData.append('ajax', '1');
      
      // Mostrar los datos que se enviarán (para debug)
      console.log('Datos del formulario:');
      for (let [key, value] of formData.entries()) {
        console.log(`${key}: ${value}`);
      }
      
      fetch('', { 
        method: 'POST', 
        body: formData 
      })
      .then(res => {
        console.log('✅ Respuesta recibida');
        return res.text();
      })
      .then(txt => {
        console.log('Respuesta del servidor:', txt);
        if (txt.trim() === 'OK') {
          alert('✅ Datos guardados correctamente');
          cerrarFormOficial();
          location.reload();
        } else {
          alert('❌ Error al guardar: ' + txt);
        }
      })
      .catch(err => {
        console.error('❌ Error:', err);
        alert('Error de conexión: ' + err.message);
      });
    });
  }

  // CHECKBOXES MÉDICOS
  const alergiasCheck = document.getElementById('ofTieneAlergias');
  if (alergiasCheck) {
    alergiasCheck.addEventListener('change', function() {
      const campoAlergias = document.getElementById('ofCampoAlergias');
      if (campoAlergias) {
        campoAlergias.style.display = this.checked ? 'block' : 'none';
        if (!this.checked) {
          document.getElementById('ofAlergias').value = '';
        }
      }
    });
  }

  const accidenteCheck = document.getElementById('ofTieneAccidente');
  if (accidenteCheck) {
    accidenteCheck.addEventListener('change', function() {
      const campoAccidente = document.getElementById('ofCampoAccidente');
      if (campoAccidente) {
        campoAccidente.style.display = this.checked ? 'block' : 'none';
        if (!this.checked) {
          document.getElementById('ofFechaAccidente').value = '';
          document.getElementById('ofAccidentes').value = '';
        }
      }
    });
  }
}

// ✅ EJECUTAR AL CARGAR LA PÁGINA
document.addEventListener('DOMContentLoaded', function() {
  console.log('🚀 Página cargada, inicializando eventos de oficiales...');
  inicializarEventosOficiales();
});

// ✅ FILTRO POR ESTADO
(function() {
  const lista = document.getElementById('listaOficiales');
  const resultContainer = document.getElementById('statusResult');
  if (!lista || !resultContainer) return;

  function aplicarFiltro() {
    const tarjetas = Array.from(lista.querySelectorAll('.perfil-card'));
    const matched = tarjetas.filter(card => {
      const status = (card.dataset.status || 'activo').toLowerCase();
      return !statusFilter || status === statusFilter;
    });
    
    tarjetas.forEach(card => {
      card.style.display = matched.includes(card) ? 'block' : 'none';
    });
    
    resultContainer.textContent = statusFilter 
      ? `Mostrando oficiales en estado "${statusFilter}" (${matched.length})`
      : `Total de oficiales: ${matched.length}`;
  }

  let statusFilter = '';
  aplicarFiltro();
})();

/**
 * Abre el perfil de un oficial en una ventana emergente
 * @param {number} id - ID del oficial
 */
function abrirPerfilOficial(id) {
  const url = 'descargar_perfil_oficial.php?id=' + id;
  const win = window.open(url, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
  if (!win) {
    alert('Ventanas emergentes bloqueadas. Por favor, permitelas.');
  }
}



// ========================================
// FUNCIONES PARA MANTENIMIENTO
// ========================================
function inicializarEventosMedicos() {
  const alergias = document.getElementById('pmTieneAlergias');
  const epp = document.getElementById('pmUsaEPP');
  const accidente = document.getElementById('pmTieneAccidente');
  if (alergias) {
    alergias.addEventListener('change', () => {
      const campo = document.getElementById('pmCampoAlergias');
      if (campo) campo.style.display = alergias.checked ? 'block' : 'none';
    });
  }
  if (epp) {
    epp.addEventListener('change', () => {
      const campo = document.getElementById('pmCampoEPP');
      if (campo) campo.style.display = epp.checked ? 'block' : 'none';
    });
  }
  if (accidente) {
    accidente.addEventListener('change', () => {
      const campo = document.getElementById('pmCampoAccidente');
      if (campo) campo.style.display = accidente.checked ? 'block' : 'none';
    });
  }
}

window.mostrarFormMantenimiento = function() {
  const modal = document.getElementById('formDivMantenimiento');
  if (modal) {
    modal.style.display = 'flex';
    const form = document.getElementById('mantenimientoForm');
    if (form) form.reset();
    document.getElementById('pmId').value = '';
    setTimeout(inicializarEventosMedicos, 100);
  }
}

window.cerrarFormMantenimiento = function() {
  const modal = document.getElementById('formDivMantenimiento');
  if (modal) modal.style.display = 'none';
}

window.editarMantenimiento = function(datos) {
  const modal = document.getElementById('formDivMantenimiento');
  if (modal) {
    modal.style.display = 'flex';
    const campos = ['id','nombre','cargo','anio','notas','estado_laboral','area_asignada','supervisor','turno','horario','telefono','correo'];
    campos.forEach(campo => {
      const el = document.getElementById('pm'+campo.charAt(0).toUpperCase() + campo.slice(1));
      if (el) el.value = datos[campo] || '';
    });
    const medicos = [
      {key: 'estado_salud', id: 'pmEstadoSalud'},
      {key: 'detalle_alergias', id: 'pmDetalleAlergias'},
      {key: 'tipo_epp', id: 'pmTipoEPP'},
      {key: 'ultima_evaluacion', id: 'pmUltimaEvaluacion'},
      {key: 'proxima_evaluacion', id: 'pmProximaEvaluacion'},
      {key: 'fecha_accidente', id: 'pmFechaAccidente'},
      {key: 'detalle_accidente', id: 'pmDetalleAccidente'}
    ];
    medicos.forEach(m => {
      const el = document.getElementById(m.id);
      if (el) el.value = datos[m.key] || '';
    });
    const checkboxes = [
      {key: 'tiene_alergias', id: 'pmTieneAlergias'},
      {key: 'usa_epp', id: 'pmUsaEPP'},
      {key: 'tiene_accidente', id: 'pmTieneAccidente'}
    ];
    checkboxes.forEach(cb => {
      const el = document.getElementById(cb.id);
      if (el) el.checked = datos[cb.key] == 1;
    });
    setTimeout(() => {
      inicializarEventosMedicos();
      if (document.getElementById('pmTieneAlergias')?.checked) document.getElementById('pmCampoAlergias').style.display = 'block';
      if (document.getElementById('pmUsaEPP')?.checked) document.getElementById('pmCampoEPP').style.display = 'block';
      if (document.getElementById('pmTieneAccidente')?.checked) document.getElementById('pmCampoAccidente').style.display = 'block';
    }, 100);
  }
}

window.eliminarMantenimiento = function(id) {
  if (!confirm('¿Está seguro de eliminar este personal?\nEsto también eliminará sus archivos asociados.')) return;
  const datos = new FormData();
  datos.append('delete', id);
  fetch('personal_mantenimiento.php', { method: 'POST', body: datos })
    .then(() => {
      alert('✅ Personal eliminado correctamente');
      recargarMantenimiento();
    })
    .catch(err => {
      console.error('Error:', err);
      alert('❌ Error al eliminar');
    });
}

window.recargarMantenimiento = function() {
  fetch('personal_mantenimiento.php')
    .then(res => res.text())
    .then(html => {
      contenido.innerHTML = html;
      contenido.classList.remove("fade-in");
      void contenido.offsetWidth;
      contenido.classList.add("fade-in");
      inicializarEventosMantenimiento();
    });
}

function inicializarEventosMantenimiento() {
  const form = document.getElementById('mantenimientoForm');
  if (form) {
    form.onsubmit = function(e) {
      e.preventDefault();
      const datos = new FormData(form);
      datos.append('ajax', '1');
      fetch('personal_mantenimiento.php', { method: 'POST', body: datos })
        .then(res => res.text())
        .then(resp => {
          if (resp.trim() === 'OK') {
            alert('✅ Personal guardado correctamente');
            cerrarFormMantenimiento();
            recargarMantenimiento();
          } else {
            alert('⚠️ Error: ' + resp);
          }
        })
        .catch(err => {
          console.error('Error en fetch:', err);
          alert('❌ Error de conexión');
        });
    };
  }
  inicializarEventosMedicos();
}

/**
 * Abre el perfil de un personal de mantenimiento en una ventana emergente
 * @param {number} id - ID del personal
 */
function abrirPerfilMantenimiento(id) {
  const url = 'descargar_perfil_mantenimiento.php?id=' + id;
  const win = window.open(url, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
  if (!win) {
    alert('Ventanas emergentes bloqueadas. Por favor, permitelas.');
  }
}

// ========================================
// FUNCIONES PARA DOCENTES
// ========================================
window.mostrarFormDocente = function() {
  const modal = document.getElementById('formDivDocente');
  if (modal) {
    modal.style.display = 'flex';
    ['docId','docNombre','docEspecialidad','docAnioIngreso','docNotas','docNivelEducativo','docHorario']
      .forEach(f => { const el = document.getElementById(f); if (el) el.value = ''; });
    document.getElementById('docFoto').value = '';
    document.getElementById('docDocumento').value = '';
  }
}

window.cerrarFormDocente = function() {
  const modal = document.getElementById('formDivDocente');
  if (modal) modal.style.display = 'none';
}

window.editarDocente = function(datos) {
  const modal = document.getElementById('formDivDocente');
  if (modal) {
    modal.style.display = 'flex';
    ['id','nombre','especialidad','anio','notas','nivel_educativo','horario']
      .forEach(f => {
        const el = document.getElementById('doc'+f.charAt(0).toUpperCase() + f.slice(1));
        if (el) el.value = datos[f] || '';
      });
  }
}

window.eliminarDocente = function(id) {
  if (!confirm('¿Está seguro de eliminar este docente?\nEsto también eliminará sus archivos asociados.')) return;
  fetch('docentes.php', { method: 'POST', body: new FormData().append('delete', id) })
    .then(() => {
      alert('✅ Docente eliminado correctamente');
      recargarDocentes();
    })
    .catch(err => {
      console.error('Error:', err);
      alert('❌ Error al eliminar');
    });
}

window.recargarDocentes = function() {
  fetch('docentes.php')
    .then(res => res.text())
    .then(html => {
      contenido.innerHTML = html;
      contenido.classList.remove("fade-in");
      void contenido.offsetWidth;
      contenido.classList.add("fade-in");
      inicializarEventosDocentes();
    });
}

function inicializarEventosDocentes() {
  const form = document.getElementById('docenteForm');
  if (form) {
    form.onsubmit = function(e) {
      e.preventDefault();
      const datos = new FormData(form);
      datos.append('ajax', '1');
      fetch('docentes.php', { method: 'POST', body: datos })
        .then(res => res.text())
        .then(resp => {
          if (resp.trim() === 'OK') {
            alert('✅ Docente guardado correctamente');
            cerrarFormDocente();
            recargarDocentes();
          } else {
            alert('⚠️ Error: ' + resp);
          }
        })
        .catch(err => {
          console.error('Error en fetch:', err);
          alert('❌ Error de conexión');
        });
    };
  }
}

// === FUNCIONES GLOBALES ADICIONALES ===

/**
 * Abre el perfil de un docente en una ventana emergente
 * @param {number} id - ID del docente
 */
function abrirPerfil(id) {
  const url = 'descargar_perfil_docente.php?id=' + id;
  const win = window.open(url, '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
  if (!win) {
    alert('Ventanas emergentes bloqueadas. Por favor, permitelas.');
  }
}

// ========================================
// FUNCIONES PARA ADMINISTRATIVO
// ========================================
window.mostrarFormAdministrativo = function() {
  const modal = document.getElementById('formDivAdministrativo');
  if (modal) {
    modal.style.display = 'flex';
    ['pmId','pmNombre','pmCargo','pmAnioIngreso','pmNotas']
      .forEach(f => { const el = document.getElementById(f); if (el) el.value = ''; });
    document.getElementById('pmFoto').value = '';
    document.getElementById('pmDocumento').value = '';
  }
}

window.cerrarFormAdministrativo = function() {
  const modal = document.getElementById('formDivAdministrativo');
  if (modal) modal.style.display = 'none';
}

window.editarAdministrativo = function(datos) {
  const modal = document.getElementById('formDivAdministrativo');
  if (modal) {
    modal.style.display = 'flex';
    ['id','nombre','cargo','anio','notas']
      .forEach(f => {
        const el = document.getElementById('pm'+f.charAt(0).toUpperCase() + f.slice(1));
        if (el) el.value = datos[f] || '';
      });
  }
}

window.eliminarAdministrativo = function(id) {
  if (!confirm('¿Está seguro de eliminar este personal?\nEsto también eliminará sus archivos asociados.')) return;
  fetch('personal_administrativo.php', { method: 'POST', body: new FormData().append('delete', id) })
    .then(() => {
      alert('✅ Personal eliminado correctamente');
      recargarAdministrativo();
    })
    .catch(err => {
      console.error('Error:', err);
      alert('❌ Error al eliminar');
    });
}

window.recargarAdministrativo = function() {
  fetch('personal_administrativo.php')
    .then(res => res.text())
    .then(html => {
      contenido.innerHTML = html;
      contenido.classList.remove("fade-in");
      void contenido.offsetWidth;
      contenido.classList.add("fade-in");
      inicializarEventosAdministrativo();
    });
}

function inicializarEventosAdministrativo() {
  const form = document.getElementById('administrativoForm');
  if (form) {
    form.onsubmit = function(e) {
      e.preventDefault();
      const datos = new FormData(form);
      datos.append('ajax', '1');
      fetch('personal_administrativo.php', { method: 'POST', body: datos })
        .then(res => res.text())
        .then(resp => {
          if (resp.trim() === 'OK') {
            alert('✅ Personal guardado correctamente');
            cerrarFormAdministrativo();
            recargarAdministrativo();
          } else {
            alert('⚠️ Error: ' + resp);
          }
        })
        .catch(err => {
          console.error('Error en fetch:', err);
          alert('❌ Error de conexión');
        });
    };
  }
}

// ========================================
// FUNCIONES GENERALES
// ========================================
window.Inicio = function() {
  if (loginSection) loginSection.style.display = 'none';
  if (dashboard) {
    dashboard.style.display = 'block';
    dashboard.classList.add('active');
  }
  mostrarBienvenida();
  if (contenido) {
    contenido.classList.remove('fade-in');
    void contenido.offsetWidth;
    contenido.classList.add('fade-in');
    contenido.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
};

function imprimirDocumento(url) {
  if (!url) return alert('Documento no disponible');
  const win = window.open('print.php?f=' + encodeURIComponent(url), '_blank');
  if (!win) {
    alert('Ventanas emergentes bloqueadas. Permite popups para imprimir.');
  }
}

// aplicar filtros mejorado //
// ========================================
// FUNCIONES PARA FILTROS DEL DASHBOARD
// ========================================

window.aplicarFiltros = function() {
  const categoria = document.getElementById('filtroCategoria');
  const genero = document.getElementById('filtroGenero');
  
  if (!categoria || !genero) {
    console.error('Elementos de filtro no encontrados');
    return;
  }
  
  const categoriaVal = categoria.value;
  const generoVal = genero.value;
  
  // Construir URL con parámetros
  let url = 'dashboard.php';
  const params = [];
  
  if (categoriaVal !== 'todos') params.push('categoria=' + categoriaVal);
  if (generoVal !== 'todos') params.push('genero=' + generoVal);
  
  if (params.length > 0) {
    url += '?' + params.join('&');
  }
  
  // Recargar dashboard con filtros
  fetch(url)
    .then(res => res.text())
    .then(html => {
      contenido.innerHTML = html;
      contenido.classList.remove("fade-in");
      void contenido.offsetWidth;
      contenido.classList.add("fade-in");
    })
    .catch(err => {
      console.error('Error aplicando filtros:', err);
      alert('❌ Error al aplicar filtros');
    });
}

window.limpiarFiltros = function() {
  const categoria = document.getElementById('filtroCategoria');
  const genero = document.getElementById('filtroGenero');
  
  if (categoria) categoria.value = 'todos';
  if (genero) genero.value = 'todos';
  
  aplicarFiltros();
}

