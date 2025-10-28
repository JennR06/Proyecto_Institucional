<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require 'db.php';

// === 1) GUARDAR DOCENTE (incluyendo datos médicos y fecha de nacimiento) ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $id = $_POST['id'] ?: null;
    $nombre = trim($_POST['nombre']);
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
    $especialidad = trim($_POST['especialidad']);
    $anio = intval($_POST['anio_ingreso']);
    $notas = trim($_POST['notas']);
    $nivel_educativo = trim($_POST['nivel_educativo']);
    $horario = trim($_POST['horario']);

    // === DATOS MÉDICOS ===
    $estado_salud = $_POST['estado_salud'] ?? null;
    $tiene_alergias = isset($_POST['tiene_alergias']) ? 1 : 0;
    $detalle_alergias = trim($_POST['detalle_alergias'] ?? '');
    $usa_epp = isset($_POST['usa_epp']) ? 1 : 0;
    $tipo_epp = trim($_POST['tipo_epp'] ?? '');
    $ultima_evaluacion = !empty($_POST['ultima_evaluacion']) ? $_POST['ultima_evaluacion'] : null;
    $proxima_evaluacion = !empty($_POST['proxima_evaluacion']) ? $_POST['proxima_evaluacion'] : null;
    $tiene_accidente = isset($_POST['tiene_accidente']) ? 1 : 0;
    $fecha_accidente = !empty($_POST['fecha_accidente']) ? $_POST['fecha_accidente'] : null;
    $detalle_accidente = trim($_POST['detalle_accidente'] ?? '');

    // === MANEJO DE IMAGEN ===
    $foto = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array(strtolower($ext), $allowed)) exit('ERROR: Solo se permiten imágenes');
        if (!file_exists('img')) mkdir('img', 0777, true);
        $nombre_archivo = uniqid('docente_') . '.' . $ext;
        $ruta_destino = 'img/' . $nombre_archivo;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_destino)) {
            $foto = $ruta_destino;
        }
    }

    // === MANEJO DE DOCUMENTO PDF ===
    $documento = null;
    if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['documento']['name'], PATHINFO_EXTENSION);
        if (strtolower($ext) !== 'pdf') exit('ERROR: Solo se permiten archivos PDF');
        if (!file_exists('documentos')) mkdir('documentos', 0777, true);
        $nombre_doc = uniqid('doc_docente_') . '.pdf';
        $ruta_doc = 'documentos/' . $nombre_doc;
        if (move_uploaded_file($_FILES['documento']['tmp_name'], $ruta_doc)) {
            $documento = $ruta_doc;
        }
    }

    // === ACTUALIZAR O INSERTAR ===
    if ($id) {
        // Actualizar
        $sql = "UPDATE docentes SET 
            nombre = ?, fecha_nacimiento = ?, especialidad = ?, año_ingreso = ?, notas = ?, 
            nivel_educativo = ?, horario = ?,
            estado_salud = ?, tiene_alergias = ?, detalle_alergias = ?, usa_epp = ?, tipo_epp = ?, 
            ultima_evaluacion = ?, proxima_evaluacion = ?, tiene_accidente = ?, fecha_accidente = ?, detalle_accidente = ?,
            foto = ?, documento = ?
            WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $nombre, $fecha_nacimiento, $especialidad, $anio, $notas,
            $nivel_educativo, $horario,
            $estado_salud, $tiene_alergias, $detalle_alergias, $usa_epp, $tipo_epp,
            $ultima_evaluacion, $proxima_evaluacion, $tiene_accidente, $fecha_accidente, $detalle_accidente,
            $foto, $documento,
            $id
        ]);
    } else {
        // Insertar nuevo
        $stmt = $pdo->prepare(
            "INSERT INTO docentes (
                nombre, fecha_nacimiento, especialidad, año_ingreso, foto, notas, documento,
                nivel_educativo, horario,
                estado_salud, tiene_alergias, detalle_alergias, usa_epp, tipo_epp,
                ultima_evaluacion, proxima_evaluacion, tiene_accidente, fecha_accidente, detalle_accidente
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $nombre, $fecha_nacimiento, $especialidad, $anio, $foto, $notas, $documento,
            $nivel_educativo, $horario,
            $estado_salud, $tiene_alergias, $detalle_alergias, $usa_epp, $tipo_epp,
            $ultima_evaluacion, $proxima_evaluacion, $tiene_accidente, $fecha_accidente, $detalle_accidente
        ]);
    }
    exit('OK');
}

// === 2) ELIMINAR ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $stmt = $pdo->prepare("SELECT foto, documento FROM docentes WHERE id = ?");
    $stmt->execute([$_POST['delete']]);
    $docente = $stmt->fetch();
    if ($docente['foto'] && file_exists($docente['foto'])) unlink($docente['foto']);
    if ($docente['documento'] && file_exists($docente['documento'])) unlink($docente['documento']);
    $stmt = $pdo->prepare("DELETE FROM docentes WHERE id = ?");
    $stmt->execute([$_POST['delete']]);
    exit('OK');
}

// === 3) LEER TODOS ===
$stmt = $pdo->query(
    "SELECT *, YEAR(CURDATE()) - año_ingreso AS años_servicio 
     FROM docentes
     ORDER BY año_ingreso DESC"
);
$docentes = $stmt->fetchAll();
?>

<!-- HTML -->
<div class="titulo-con-boton">
  <h2 class="titulo-centrado">Docentes</h2>
  <button type="button" onclick="mostrarFormDocente()" class="btn-primario btn-nuevo-oficial">+ Nuevo Docente</button>
</div>

<!-- ✅ FORMULARIO PRINCIPAL -->
<div id="formDivDocente" class="modal-overlay" style="display:none;">
  <div class="modal-form modal-form-amplio">
    <h3>Agregar/Editar Docente</h3>
    <form id="docenteForm" enctype="multipart/form-data">
      <input type="hidden" name="id" id="docId">
      
      <!-- DATOS GENERALES -->
      <div class="form-grid">
        <div class="form-group">
          <label>Nombre completo:</label>
          <input type="text" name="nombre" id="docNombre" required>
        </div>
        <div class="form-group">
          <label>Fecha de nacimiento:</label>
          <input type="date" name="fecha_nacimiento" id="docFechaNacimiento">
        </div>
        <div class="form-group">
          <label>Especialidad:</label>
          <input type="text" name="especialidad" id="docEspecialidad" required>
        </div>
        <div class="form-group">
          <label>Año de ingreso:</label>
          <input type="number" name="anio_ingreso" id="docAnioIngreso" min="1980" max="2030" required>
        </div>
      </div>

      <div class="form-group">
        <label>Notas adicionales:</label>
        <textarea name="notas" id="docNotas" rows="3"></textarea>
      </div>

      <!-- DATOS LABORALES -->
      <div class="form-group">
        <label>Nivel Educativo:</label>
        <select name="nivel_educativo" id="docNivelEducativo" required>
          <option value="">-- Seleccione --</option>
          <option value="Primaria">Primaria</option>
          <option value="Secundaria">Secundaria</option>
          <option value="Bachillerato">Bachillerato</option>
          <option value="Universitario">Universitario</option>
          <option value="Ambos">Escuela y Colegio</option>
        </select>
      </div>

      <div class="form-group">
        <label>Horario:</label>
        <select name="horario" id="docHorario" required>
          <option value="">-- Seleccione --</option>
          <option value="Lunes a Viernes 7:00-15:00">Lunes a Viernes 7:00-15:00</option>
          <option value="Lunes a Viernes 15:00-23:00">Lunes a Viernes 15:00-23:00</option>
          <option value="Fines de semana">Fines de semana</option>
          <option value="Turno rotativo">Turno rotativo</option>
        </select>
      </div>

      <!-- === SECCIÓN MÉDICA === -->
      <h4 style="margin-top:20px; color:#1a472a;">✚ Información Médica</h4>

      <div class="form-group">
        <label>Estado de salud actual:</label>
        <select name="estado_salud" id="docEstadoSalud">
          <option value="">-- Seleccione --</option>
          <option value="estable">Estable</option>
          <option value="tratamiento">Con tratamiento crónico</option>
          <option value="recuperacion">En recuperación</option>
          <option value="otro">Otro</option>
        </select>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="tiene_alergias" id="docTieneAlergias" value="1">
          ¿Tiene alergias o restricciones médicas?
        </label>
        <div id="docCampoAlergias" style="display:none; margin-top:8px;">
          <textarea name="detalle_alergias" placeholder="Ej: alergia al polen, látex..."></textarea>
        </div>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="usa_epp" id="docUsaEPP" value="1">
          ¿Utiliza Equipo de Protección Personal (EPP)?
        </label>
        <div id="docCampoEPP" style="display:none; margin-top:8px;">
          <input type="text" name="tipo_epp" placeholder="Ej: gafas, guantes, mascarilla...">
        </div>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="tiene_accidente" id="docTieneAccidente" value="1">
          ¿Ha tenido accidentes laborales registrados?
        </label>
        <div id="docCampoAccidente" style="display:none; margin-top:8px;">
          <div class="form-grid">
            <div class="form-group">
              <label>Fecha del último accidente:</label>
              <input type="date" name="fecha_accidente">
            </div>
            <div class="form-group">
              <label>Descripción:</label>
              <textarea name="detalle_accidente" placeholder="Ej: resbalón en pasillo..."></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label>Última evaluación médica:</label>
          <input type="date" name="ultima_evaluacion" id="docUltimaEvaluacion">
        </div>
        <div class="form-group">
          <label>Próxima evaluación médica:</label>
          <input type="date" name="proxima_evaluacion" id="docProximaEvaluacion">
        </div>
      </div>

      <!-- ARCHIVOS -->
      <div class="form-grid">
        <div class="form-group">
          <label>Fotografía:</label>
          <input type="file" name="foto" accept="image/*">
          <small>Formatos: JPG, PNG, GIF</small>
        </div>
        <div class="form-group">
          <label>Documento (PDF):</label>
          <input type="file" name="documento" accept=".pdf">
          <small>Contratos, certificados, etc.</small>
        </div>
      </div>

      <div class="form-buttons">
        <button type="submit" class="btn-primario">Guardar</button>
        <button type="button" onclick="cerrarFormDocente()" class="btn-secundario">❌ Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- TARJETAS -->
<div class="perfil-lista">
  <?php foreach ($docentes as $d): ?>
    <div class="perfil-card perfil-card-expandido">
      <img src="<?= $d['foto'] ? htmlspecialchars($d['foto']) : 'img/default_user.png' ?>" 
           alt="<?= htmlspecialchars($d['nombre']) ?>" class="perfil-foto"
           onerror="this.src='img/default_user.png'">
      <h3><?= htmlspecialchars($d['nombre']) ?></h3>
      <p><strong>Especialidad:</strong> <?= htmlspecialchars($d['especialidad']) ?></p>
      <p><strong>Año de ingreso:</strong> <?= $d['año_ingreso'] ?></p>
      <p><strong>Años de servicio:</strong> <?= $d['años_servicio'] ?></p>
      
      <!-- Estado: asumimos activo -->
      <p><strong>Estado:</strong> 
        <span style="color:green; font-weight:bold;">Activo</span>
      </p>

      <?php if ($d['notas']): ?>
        <div class="perfil-notas">
          <strong>Notas:</strong>
          <p><?= nl2br(htmlspecialchars($d['notas'])) ?></p>
        </div>
      <?php endif; ?>

      <!-- Botón Ver Perfil (Word) -->
      <button type="button" 
              onclick="abrirPerfil(<?= $d['id'] ?>)" 
              class="btn-documento">
        Ver Perfil (Word)
      </button>

      <div class="perfil-acciones">
        <button type="button" onclick='editarDocente(<?= json_encode($d, JSON_HEX_TAG | JSON_HEX_AMP) ?>)' class="btn-primario btn-pequeno">Editar</button>
        <button type="button" onclick="eliminarDocente(<?= $d['id'] ?>)" class="btn-secundario btn-pequeno">Eliminar</button>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
// === MOSTRAR/OCULTAR CAMPOS MÉDICOS ===
document.addEventListener('DOMContentLoaded', function() {
  const alergias = document.getElementById('docTieneAlergias');
  const epp = document.getElementById('docUsaEPP');
  const accidente = document.getElementById('docTieneAccidente');

  if (alergias) alergias.addEventListener('change', () => {
    document.getElementById('docCampoAlergias').style.display = alergias.checked ? 'block' : 'none';
  });
  if (epp) epp.addEventListener('change', () => {
    document.getElementById('docCampoEPP').style.display = epp.checked ? 'block' : 'none';
  });
  if (accidente) accidente.addEventListener('change', () => {
    document.getElementById('docCampoAccidente').style.display = accidente.checked ? 'block' : 'none';
  });
});

// === FUNCIONES EXISTENTES ===
function mostrarFormDocente() {
  const modal = document.getElementById('formDivDocente');
  if (modal) {
    modal.style.display = 'flex';
    document.getElementById('docenteForm').reset();
    document.getElementById('docId').value = '';
    // Ocultar campos médicos por defecto
    document.getElementById('docCampoAlergias').style.display = 'none';
    document.getElementById('docCampoEPP').style.display = 'none';
    document.getElementById('docCampoAccidente').style.display = 'none';
  }
}

function cerrarFormDocente() {
  const modal = document.getElementById('formDivDocente');
  if (modal) modal.style.display = 'none';
}

function editarDocente(data) {
  const fields = [
    'id','nombre','fecha_nacimiento','especialidad','anio','notas','nivel_educativo','horario',
    'estado_salud','detalle_alergias','tipo_epp','ultima_evaluacion','proxima_evaluacion','detalle_accidente'
  ];
  fields.forEach(f => {
    const el = document.getElementById('doc'+f.charAt(0).toUpperCase() + f.slice(1));
    if (el) {
      if (el.tagName === 'SELECT') {
        el.value = data[f.replace('doc','').toLowerCase()] || '';
      } else {
        el.value = data[f.replace('doc','').toLowerCase()] || '';
      }
    }
  });

  // Checkboxes
  document.getElementById('docTieneAlergias').checked = data.tiene_alergias == 1;
  document.getElementById('docUsaEPP').checked = data.usa_epp == 1;
  document.getElementById('docTieneAccidente').checked = data.tiene_accidente == 1;

  // Mostrar/ocultar campos
  setTimeout(() => {
    document.getElementById('docCampoAlergias').style.display = data.tiene_alergias ? 'block' : 'none';
    document.getElementById('docCampoEPP').style.display = data.usa_epp ? 'block' : 'none';
    document.getElementById('docCampoAccidente').style.display = data.tiene_accidente ? 'block' : 'none';
  }, 100);

  mostrarFormDocente();
}

function eliminarDocente(id) {
  if (confirm('¿Eliminar este registro?')) {
    fetch('', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'delete=' + id
    }).then(() => location.reload());
  }
}

// === GUARDAR FORMULARIO ===
document.getElementById('docenteForm').addEventListener('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append('ajax', '1');
  
  fetch('', {
    method: 'POST',
    body: formData
  })
  .then(res => res.text())
  .then(txt => {
    if (txt === 'OK') {
      cerrarFormDocente();
      location.reload();
    } else {
      alert('Error: ' + txt);
    }
  });
});




</script>