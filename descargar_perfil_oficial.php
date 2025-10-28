<?php
require 'db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID de oficial no válido.');
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM oficiales WHERE id = ?");
$stmt->execute([$id]);
$oficial = $stmt->fetch();

if (!$oficial) {
    die('Oficial no encontrado.');
}

// Calcular edad
$edad = 'N/A';
if ($oficial['fecha_nacimiento']) {
    $nacimiento = new DateTime($oficial['fecha_nacimiento']);
    $hoy = new DateTime();
    $edad = $hoy->diff($nacimiento)->y;
}

// Estado legible
$estado_texto = match(strtolower($oficial['estado'] ?? 'activo')) {
    'activo' => 'Activo',
    'vacaciones' => 'En Vacaciones',
    'incapacidad' => 'En Incapacidad',
    'retirado' => 'Retirado',
    default => 'Activo'
};

// Color de estado
$color_estado = match(strtolower($oficial['estado'] ?? 'activo')) {
    'activo' => 'green',
    'vacaciones' => 'orange',
    'incapacidad' => 'red',
    'retirado' => 'gray',
    default => 'black'
};
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Perfil de Oficial - <?= htmlspecialchars($oficial['nombre']) ?></title>
  <style>
    body {
      font-family: Arial, sans-serif;
      max-width: 800px;
      margin: 0 auto;
      padding: 20px;
      background: #fff;
    }
    .header {
      text-align: center;
      border-bottom: 2px solid #1a472a;
      padding-bottom: 15px;
      margin-bottom: 20px;
    }
    .header img {
      height: 80px;
      margin-bottom: 10px;
    }
    .foto-perfil {
      float: right;
      margin: 0 0 15px 15px;
      border: 2px solid #ddd;
      border-radius: 8px;
      width: 120px;
      height: 150px;
      object-fit: cover;
    }
    h1 {
      color: #1a472a;
      margin: 0;
    }
    .seccion {
      margin: 20px 0;
      padding: 10px 0;
    }
    .seccion h2 {
      color: #2c5e3b;
      border-left: 4px solid #1a472a;
      padding-left: 10px;
    }
    .fila {
      display: flex;
      margin: 8px 0;
    }
    .etiqueta {
      font-weight: bold;
      width: 220px;
      color: #333;
    }
    .valor {
      flex: 1;
    }
    .nota {
      background: #f9f9f9;
      padding: 10px;
      border-left: 3px solid #ccc;
      margin-top: 10px;
    }
    @media print {
      body { padding: 0; }
      .no-imprimir { display: none; }
    }
  </style>
</head>
<body>

<div class="header">
  <img src="img/LMH_LOGO.png" alt="Liceo Militar de Honduras">
  <h1>Perfil de Oficial</h1>
  <p>Sistema de Gestión de Talento Humano - INTEGRA</p>
</div>

<img src="<?= $oficial['foto'] ? htmlspecialchars($oficial['foto']) : 'img/default_user.png' ?>" 
     alt="Foto" class="foto-perfil" onerror="this.src='img/default_user.png'">

<!-- DATOS PERSONALES -->
<div class="seccion">
  <h2>Datos Personales</h2>
  <div class="fila"><span class="etiqueta">Nombre completo:</span> <span class="valor"><?= htmlspecialchars($oficial['nombre']) ?></span></div>
  <div class="fila"><span class="etiqueta">Rango:</span> <span class="valor"><?= htmlspecialchars($oficial['rango']) ?></span></div>
  <div class="fila"><span class="etiqueta">Fecha de nacimiento:</span> <span class="valor"><?= $oficial['fecha_nacimiento'] ? date('d/m/Y', strtotime($oficial['fecha_nacimiento'])) : 'No registrada' ?> (<?= $edad ?> años)</span></div>
  <div class="fila"><span class="etiqueta">Número de identificación:</span> <span class="valor"><?= htmlspecialchars($oficial['numero_identificacion']) ?></span></div>
  <div class="fila"><span class="etiqueta">Teléfono:</span> <span class="valor"><?= htmlspecialchars($oficial['numero_telefono']) ?></span></div>
  <div class="fila"><span class="etiqueta">Dirección:</span> <span class="valor"><?= htmlspecialchars($oficial['direccion']) ?></span></div>
  <div class="fila"><span class="etiqueta">Estado civil:</span> <span class="valor"><?= htmlspecialchars($oficial['estado_civil']) ?></span></div>
  <div class="fila"><span class="etiqueta">Departamento:</span> <span class="valor"><?= htmlspecialchars($oficial['departamento']) ?></span></div>
  <div class="fila"><span class="etiqueta">Género:</span> <span class="valor"><?= htmlspecialchars($oficial['genero']) ?></span></div>
</div>

<!-- DATOS LABORALES -->
<!-- DATOS LABORALES -->
<div class="seccion">
  <h2>🎖️ Datos Laborales</h2>
  <div class="fila"><span class="etiqueta">Año de asignación:</span> <span class="valor"><?= $oficial['años_asignado'] ?? 'No registrado' ?></span></div>
  <div class="fila"><span class="etiqueta">Años de servicio:</span> <span class="valor">
    <?php 
      $anio = $oficial['años_asignado'] ?? null;
      echo $anio ? (date('Y') - $anio) : 'N/A';
    ?>
  </span></div>
  <div class="fila"><span class="etiqueta">Estado:</span> <span class="valor"><span style="color:<?= $color_estado ?>; font-weight:bold;"><?= $estado_texto ?></span></span></div>
  <?php if ($oficial['notas']): ?>
    <div class="fila">
      <span class="etiqueta">Notas:</span>
      <span class="valor nota"><?= nl2br(htmlspecialchars($oficial['notas'])) ?></span>
    </div>
  <?php endif; ?>
</div>

<!-- DATOS MÉDICOS -->
<div class="seccion">
  <h2>Información Médica</h2>
  <div class="fila"><span class="etiqueta">Tipo de sangre:</span> <span class="valor"><?= htmlspecialchars($oficial['tipo_sangre']) ?: 'No registrado' ?></span></div>
  
  <div class="fila">
    <span class="etiqueta">Alergias:</span>
    <span class="valor">
      <?php if (!empty($oficial['alergias'])): ?>
        Sí: <?= htmlspecialchars($oficial['alergias']) ?>
      <?php else: ?>
        No registra alergias.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila">
    <span class="etiqueta">Enfermedades crónicas:</span>
    <span class="valor"><?= htmlspecialchars($oficial['enfermedades_cronicas']) ?: 'Ninguna registrada' ?></span>
  </div>

  <div class="fila">
    <span class="etiqueta">Accidentes laborales:</span>
    <span class="valor">
      <?php if (!empty($oficial['accidentes_laborales'])): ?>
        Sí. Fecha: <?= $oficial['fecha_accidente'] ? date('d/m/Y', strtotime($oficial['fecha_accidente'])) : 'N/A' ?><br>
        Descripción: <?= htmlspecialchars($oficial['accidentes_laborales']) ?>
      <?php else: ?>
        No registra accidentes.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila"><span class="etiqueta">Última evaluación médica:</span> <span class="valor"><?= $oficial['ultima_evaluacion'] ? date('d/m/Y', strtotime($oficial['ultima_evaluacion'])) : 'No registrada' ?></span></div>
</div>

<div class="no-imprimir" style="text-align:center; margin-top:30px;">
  <button onclick="window.print()" style="padding:8px 16px; background:#1a472a; color:white; border:none; border-radius:4px; cursor:pointer; margin-right:10px;">
    Imprimir Perfil
  </button>
  <button onclick="cerrarVentana()" style="padding:8px 16px; background:#dc3545; color:white; border:none; border-radius:4px; cursor:pointer;">
    Cerrar
  </button>
</div>

<script>
function cerrarVentana() {
  window.close();
}
</script>

</body>
</html>