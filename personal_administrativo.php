<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';

// 1) Crear o actualizar (solo si POST AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $id = $_POST['id'] ?: null;
    $nombre = trim($_POST['nombre']);
    $cargo = trim($_POST['cargo']);
    $anio = intval($_POST['anio_ingreso']);
    $notas = trim($_POST['notas']);
    $nivel_educativo = trim($_POST['nivel_educativo'] ?? '');
    $horario = trim($_POST['horario'] ?? '');
    $genero = trim($_POST['genero'] ?? '');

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

    // Manejo de imagen de perfil
    $foto = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (!in_array(strtolower($ext), $allowed)) exit('ERROR: Solo se permiten imágenes');
        if (!file_exists('img')) mkdir('img', 0777, true);
        $nombre_archivo = uniqid('administrativo_') . '.' . $ext;
        $ruta_destino = 'img/' . $nombre_archivo;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_destino)) {
            $foto = $ruta_destino;
        }
    }

    // Manejo de documento PDF
    $documento = null;
    if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['documento']['name'], PATHINFO_EXTENSION);
        if (strtolower($ext) !== 'pdf') exit('ERROR: Solo se permiten archivos PDF');
        if (!file_exists('documentos')) mkdir('documentos', 0777, true);
        $nombre_doc = uniqid('doc_admin_') . '.pdf';
        $ruta_doc = 'documentos/' . $nombre_doc;
        if (move_uploaded_file($_FILES['documento']['tmp_name'], $ruta_doc)) {
            $documento = $ruta_doc;
        }
    }

    // Cargar datos existentes para conservar archivos
    $existing = ['foto' => null, 'documento' => null];
    if ($id) {
        $stmtEx = $pdo->prepare("SELECT foto, documento FROM personal_administrativo WHERE id = ?");
        $stmtEx->execute([$id]);
        $existing = $stmtEx->fetch() ?: ['foto' => null, 'documento' => null];
    }

    $final_foto = $foto ?? $existing['foto'];
    $final_documento = $documento ?? $existing['documento'];

    if ($id) {
        // Actualizar
        $stmt = $pdo->prepare(
            "UPDATE administrativo SET 
                nombre = ?, cargo = ?, año_ingreso = ?, notas = ?, 
                nivel_educativo = ?, horario = ?, genero = ?,
                estado_salud = ?, tiene_alergias = ?, detalle_alergias = ?, usa_epp = ?, tipo_epp = ?, 
                ultima_evaluacion = ?, proxima_evaluacion = ?, tiene_accidente = ?, fecha_accidente = ?, detalle_accidente = ?,
                foto = ?, documento = ?
                WHERE id = ?"
        );
        $stmt->execute([
            $nombre, $cargo, $anio, $notas,
            $nivel_educativo, $horario, $genero,
            $estado_salud, $tiene_alergias, $detalle_alergias, $usa_epp, $tipo_epp,
            $ultima_evaluacion, $proxima_evaluacion, $tiene_accidente, $fecha_accidente, $detalle_accidente,
            $final_foto, $final_documento,
            $id
        ]);
    } else {
        // Insertar nuevo
        $stmt = $pdo->prepare(
            "INSERT INTO administrativo (
                nombre, cargo, año_ingreso, foto, notas, documento,
                nivel_educativo, horario, genero,
                estado_salud, tiene_alergias, detalle_alergias, usa_epp, tipo_epp,
                ultima_evaluacion, proxima_evaluacion, tiene_accidente, fecha_accidente, detalle_accidente
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $nombre, $cargo, $anio, $final_foto, $notas, $final_documento,
            $nivel_educativo, $horario, $genero,
            $estado_salud, $tiene_alergias, $detalle_alergias, $usa_epp, $tipo_epp,
            $ultima_evaluacion, $proxima_evaluacion, $tiene_accidente, $fecha_accidente, $detalle_accidente
        ]);
    }
    exit('OK');
}

// 2) Eliminar (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $stmt = $pdo->prepare("SELECT foto, documento FROM personal_administrativo WHERE id = ?");
    $stmt->execute([$_POST['delete']]);
    $personal = $stmt->fetch();
    if ($personal['foto'] && file_exists($personal['foto'])) unlink($personal['foto']);
    if ($personal['documento'] && file_exists($personal['documento'])) unlink($personal['documento']);
    $stmt = $pdo->prepare("DELETE FROM personal_administrativo WHERE id = ?");
    $stmt->execute([$_POST['delete']]);
    exit('OK');
}

// 3) Leer todos
$stmt = $pdo->query(
    "SELECT *, YEAR(CURDATE()) - año_ingreso AS años_servicio 
     FROM administrativo
     ORDER BY año_ingreso DESC"
);
$personal = $stmt->fetchAll();
?>

<div class="titulo-con-boton">
  <h2 class="titulo-centrado">Personal Administrativo</h2>
  <button type="button" onclick="mostrarFormAdministrativo()" class="btn-primario btn-nuevo-oficial">+ Nuevo Personal</button>
</div>

<!-- Formulario mejorado -->
<div id="formDivAdministrativo" class="modal-overlay" style="display:none;">
  <div class="modal-form modal-form-amplio">
    <h3>Agregar/Editar Personal Administrativo</h3>
    <form id="administrativoForm" enctype="multipart/form-data">
      <input type="hidden" name="id" id="pmId">
      
      <!-- DATOS GENERALES -->
      <div class="form-grid">
        <div class="form-group">
          <label>Nombre completo:</label>
          <input type="text" name="nombre" id="pmNombre" placeholder="Ej: Carlos López" required>
        </div>
        
        <div class="form-group">
          <label>Cargo:</label>
          <input type="text" name="cargo" id="pmCargo" placeholder="Ej: Secretario" required>
        </div>
        
        <div class="form-group">
          <label>Año de ingreso:</label>
          <input type="number" name="anio_ingreso" id="pmAnioIngreso" placeholder="Ej: 2018" required min="1980" max="2030">
        </div>

        <div class="form-group">
          <label>Género:</label>
          <select name="genero" id="pmGenero">
            <option value="">-- Seleccione --</option>
            <option value="M">Masculino</option>
            <option value="F">Femenino</option>
          </select>
        </div>

        <div class="form-group">
          <label>Nivel Educativo:</label>
          <select name="nivel_educativo" id="pmNivelEducativo">
            <option value="">-- Seleccione --</option>
            <option value="Primaria">Primaria</option>
            <option value="Secundaria">Secundaria</option>
            <option value="Bachillerato">Bachillerato</option>
            <option value="Universitario">Universitario</option>
          </select>
        </div>

        <div class="form-group">
          <label>Horario:</label>
          <select name="horario" id="pmHorario">
            <option value="">-- Seleccione --</option>
            <option value="Lunes a Viernes 7:00-15:00">Lunes a Viernes 7:00-15:00</option>
            <option value="Lunes a Viernes 15:00-23:00">Lunes a Viernes 15:00-23:00</option>
            <option value="Fines de semana">Fines de semana</option>
            <option value="Turno rotativo">Turno rotativo</option>
          </select>
        </div>
      </div>
      
      <div class="form-group">
        <label>Notas adicionales:</label>
        <textarea name="notas" id="pmNotas" rows="4" placeholder="Observaciones, especialidades, etc."></textarea>
      </div>

      <!-- === SECCIÓN MÉDICA === -->
      <h4 style="margin-top:20px; color:#1a472a;">✚ Información Médica</h4>

      <div class="form-group">
        <label>Estado de salud actual:</label>
        <select name="estado_salud" id="pmEstadoSalud">
          <option value="">-- Seleccione --</option>
          <option value="estable">Estable</option>
          <option value="tratamiento">Con tratamiento crónico</option>
          <option value="recuperacion">En recuperación</option>
          <option value="otro">Otro</option>
        </select>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="tiene_alergias" id="pmTieneAlergias" value="1">
          ¿Tiene alergias o restricciones médicas?
        </label>
        <div id="pmCampoAlergias" style="display:none; margin-top:8px;">
          <textarea name="detalle_alergias" placeholder="Ej: alergia al látex..."></textarea>
        </div>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="usa_epp" id="pmUsaEPP" value="1">
          ¿Utiliza Equipo de Protección Personal (EPP)?
        </label>
        <div id="pmCampoEPP" style="display:none; margin-top:8px;">
          <input type="text" name="tipo_epp" placeholder="Ej: gafas, guantes...">
        </div>
      </div>

      <div class="form-group">
        <label>
          <input type="checkbox" name="tiene_accidente" id="pmTieneAccidente" value="1">
          ¿Ha tenido accidentes laborales registrados?
        </label>
        <div id="pmCampoAccidente" style="display:none; margin-top:8px;">
          <div class="form-grid">
            <div class="form-group">
              <label>Fecha del último accidente:</label>
              <input type="date" name="fecha_accidente">
            </div>
            <div class="form-group">
              <label>Descripción:</label>
              <textarea name="detalle_accidente" placeholder="Ej: caída en oficina..."></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group">
          <label>Última evaluación médica:</label>
          <input type="date" name="ultima_evaluacion" id="pmUltimaEvaluacion">
        </div>
        <div class="form-group">
          <label>Próxima evaluación médica:</label>
          <input type="date" name="proxima_evaluacion" id="pmProximaEvaluacion">
        </div>
      </div>

      <!-- ARCHIVOS -->
      <div class="form-grid">
        <div class="form-group">
          <label>Fotografía:</label>
          <input type="file" name="foto" id="pmFoto" accept="image/*">
          <small>Formatos: JPG, PNG, GIF</small>
        </div>
        
        <div class="form-group">
          <label>Documento (PDF):</label>
          <input type="file" name="documento" id="pmDocumento" accept=".pdf">
          <small>Contratos, certificados, etc.</small>
        </div>
      </div>
      
      <div class="form-buttons">
        <button type="submit" class="btn-primario">Guardar</button>
        <button type="button" onclick="cerrarFormAdministrativo()" class="btn-secundario">❌ Cancelar</button>
      </div>
    </form>
  </div>
</div>

<!-- Tarjetas de personal mejoradas -->
<div class="perfil-lista">
  <?php foreach ($personal as $p): ?>
    <div class="perfil-card perfil-card-expandido">
      <img 
        src="<?= $p['foto'] ? htmlspecialchars($p['foto']) : 'img/default_user.png' ?>" 
        alt="Foto de <?= htmlspecialchars($p['nombre']) ?>" 
        class="perfil-foto"
        onerror="this.src='img/default_user.png'"
      >
      <h3><?= htmlspecialchars($p['nombre']) ?></h3>
      <p><strong>Cargo:</strong> <?= htmlspecialchars($p['cargo']) ?></p>
      <p><strong>Año de ingreso:</strong> <?= $p['año_ingreso'] ?></p>
      <p><strong>Años de servicio:</strong> <?= $p['años_servicio'] ?></p>

      <?php if ($p['notas']): ?>
        <div class="perfil-notas">
          <strong>Notas:</strong>
          <p><?= nl2br(htmlspecialchars($p['notas'])) ?></p>
        </div>
      <?php endif; ?>
      
      <!-- Botón Ver Perfil (Word) -->
      <button type="button" 
              onclick="abrirPerfilAdministrativo(<?= $p['id'] ?>)" 
              class="btn-documento">
        Ver Perfil (Word)
      </button>

      <div class="perfil-acciones">
        <button
          type="button"
          onclick='editarAdministrativo(<?= json_encode([
            "id" => $p["id"],
            "nombre" => $p["nombre"],
            "cargo" => $p["cargo"],
            "anio" => $p["año_ingreso"],
            "notas" => $p["notas"],
            "nivel_educativo" => $p["nivel_educativo"],
            "horario" => $p["horario"],
            "genero" => $p["genero"],
            "estado_salud" => $p["estado_salud"],
            "detalle_alergias" => $p["detalle_alergias"],
            "tipo_epp" => $p["tipo_epp"],
            "ultima_evaluacion" => $p["ultima_evaluacion"],
            "proxima_evaluacion" => $p["proxima_evaluacion"],
            "detalle_accidente" => $p["detalle_accidente"]
          ]) ?>)'
          class="btn-primario btn-pequeno"
        >Editar</button>
        <button
          type="button"
          onclick="eliminarAdministrativo(<?= $p['id'] ?>)"
          class="btn-secundario btn-pequeno"
        >Eliminar</button>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<script>
// === MOSTRAR/OCULTAR CAMPOS MÉDICOS ===
document.addEventListener('DOMContentLoaded', function() {
  const alergias = document.getElementById('pmTieneAlergias');
  const epp = document.getElementById('pmUsaEPP');
  const accidente = document.getElementById('pmTieneAccidente');

  if (alergias) alergias.addEventListener('change', () => {
    document.getElementById('pmCampoAlergias').style.display = alergias.checked ? 'block' : 'none';
  });
  if (epp) epp.addEventListener('change', () => {
    document.getElementById('pmCampoEPP').style.display = epp.checked ? 'block' : 'none';
  });
  if (accidente) accidente.addEventListener('change', () => {
    document.getElementById('pmCampoAccidente').style.display = accidente.checked ? 'block' : 'none';
  });
});

// === FUNCIONES EXISTENTES ===
function mostrarFormAdministrativo() {
  const modal = document.getElementById('formDivAdministrativo');
  if (modal) {
    modal.style.display = 'flex';
    document.getElementById('administrativoForm').reset();
    document.getElementById('pmId').value = '';
    // Ocultar campos médicos
    document.getElementById('pmCampoAlergias').style.display = 'none';
    document.getElementById('pmCampoEPP').style.display = 'none';
    document.getElementById('pmCampoAccidente').style.display = 'none';
  }
}

function cerrarFormAdministrativo() {
  const modal = document.getElementById('formDivAdministrativo');
  if (modal) modal.style.display = 'none';
}

function editarAdministrativo(data) {
  const fields = [
    'id','nombre','cargo','anio','notas','nivel_educativo','horario','genero',
    'estado_salud','detalle_alergias','tipo_epp','ultima_evaluacion','proxima_evaluacion','detalle_accidente'
  ];
  fields.forEach(f => {
    const el = document.getElementById('pm'+f.charAt(0).toUpperCase() + f.slice(1));
    if (el) {
      if (el.tagName === 'SELECT') {
        el.value = data[f.replace('pm','').toLowerCase()] || '';
      } else {
        el.value = data[f.replace('pm','').toLowerCase()] || '';
      }
    }
  });

  // Checkboxes
  document.getElementById('pmTieneAlergias').checked = data.tiene_alergias == 1;
  document.getElementById('pmUsaEPP').checked = data.usa_epp == 1;
  document.getElementById('pmTieneAccidente').checked = data.tiene_accidente == 1;

  // Mostrar/ocultar campos
  setTimeout(() => {
    document.getElementById('pmCampoAlergias').style.display = data.tiene_alergias ? 'block' : 'none';
    document.getElementById('pmCampoEPP').style.display = data.usa_epp ? 'block' : 'none';
    document.getElementById('pmCampoAccidente').style.display = data.tiene_accidente ? 'block' : 'none';
  }, 100);

  mostrarFormAdministrativo();
}

function eliminarAdministrativo(id) {
  if (confirm('¿Eliminar este registro?')) {
    fetch('', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'delete=' + id
    }).then(() => location.reload());
  }
}

// === GUARDAR FORMULARIO ===
document.getElementById('administrativoForm').addEventListener('submit', function(e) {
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
      cerrarFormAdministrativo();
      location.reload();
    } else {
      alert('Error: ' + txt);
    }
  });
});
</script>