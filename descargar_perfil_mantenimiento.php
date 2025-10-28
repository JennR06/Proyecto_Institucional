<?php
require 'db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID de personal no válido.');
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM mantenimiento WHERE id = ?");
$stmt->execute([$id]);
$personal = $stmt->fetch();

if (!$personal) {
    die('Personal no encontrado.');
}

// Calcular edad (si tienes fecha_nacimiento, pero en tu tabla no está)
// Por ahora, solo mostraremos años de servicio
$años_servicio = date('Y') - $personal['año_ingreso'];

// Estado legible
$estado_texto = match(strtolower($personal['estado_laboral'] ?? 'activo')) {
    'activo' => 'Activo',
    'vacaciones' => 'En Vacaciones',
    'incapacidad' => 'En Incapacidad',
    'retirado' => 'Retirado',
    default => 'Activo'
};

// Color de estado
$color_estado = match(strtolower($personal['estado_laboral'] ?? 'activo')) {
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
  <title>Perfil de Personal de Mantenimiento - <?= htmlspecialchars($personal['nombre']) ?></title>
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
  <h1>Perfil de Personal de Mantenimiento</h1>
  <p>Sistema de Gestión de Talento Humano - INTEGRA</p>
</div>

<img src="<?= $personal['foto'] ? htmlspecialchars($personal['foto']) : 'img/default_user.png' ?>" 
     alt="Foto" class="foto-perfil" onerror="this.src='img/default_user.png'">

<!-- DATOS PERSONALES -->
<div class="seccion">
  <h2>Datos Personales</h2>
  <div class="fila"><span class="etiqueta">Nombre completo:</span> <span class="valor"><?= htmlspecialchars($personal['nombre']) ?></span></div>
  <div class="fila"><span class="etiqueta">Cargo:</span> <span class="valor"><?= htmlspecialchars($personal['cargo']) ?></span></div>
  <div class="fila"><span class="etiqueta">Año de ingreso:</span> <span class="valor"><?= $personal['año_ingreso'] ?></span></div>
  <div class="fila"><span class="etiqueta">Años de servicio:</span> <span class="valor"><?= $años_servicio ?></span></div>
  <div class="fila"><span class="etiqueta">Género:</span> <span class="valor"><?= htmlspecialchars($personal['genero']) ?></span></div>
  <div class="fila"><span class="etiqueta">Teléfono:</span> <span class="valor"><?= htmlspecialchars($personal['telefono']) ?></span></div>
  <div class="fila"><span class="etiqueta">Correo:</span> <span class="valor"><?= htmlspecialchars($personal['correo']) ?></span></div>
  <div class="fila"><span class="etiqueta">Área asignada:</span> <span class="valor"><?= htmlspecialchars($personal['area_asignada']) ?></span></div>
  <div class="fila"><span class="etiqueta">Supervisor:</span> <span class="valor"><?= htmlspecialchars($personal['supervisor']) ?></span></div>
  <div class="fila"><span class="etiqueta">Turno:</span> <span class="valor"><?= htmlspecialchars($personal['turno']) ?></span></div>
  <div class="fila"><span class="etiqueta">Horario:</span> <span class="valor"><?= htmlspecialchars($personal['horario']) ?></span></div>
</div>

<!-- DATOS LABORALES -->
<div class="seccion">
  <h2>Datos Laborales</h2>
  <div class="fila"><span class="etiqueta">Estado laboral:</span> <span class="valor"><span style="color:<?= $color_estado ?>; font-weight:bold;"><?= $estado_texto ?></span></span></div>
  <?php if ($personal['notas']): ?>
    <div class="fila">
      <span class="etiqueta">Notas:</span>
      <span class="valor nota"><?= nl2br(htmlspecialchars($personal['notas'])) ?></span>
    </div>
  <?php endif; ?>
</div>

<!-- DATOS MÉDICOS -->
<div class="seccion">
  <h2>Información Médica</h2>
  <div class="fila"><span class="etiqueta">Estado de salud:</span> <span class="valor"><?= htmlspecialchars($personal['estado_salud']) ?: 'No registrado' ?></span></div>
  
  <div class="fila">
    <span class="etiqueta">Alergias:</span>
    <span class="valor">
      <?php if ($personal['tiene_alergias']): ?>
        Sí: <?= htmlspecialchars($personal['detalle_alergias']) ?>
      <?php else: ?>
        No registra alergias.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila">
    <span class="etiqueta">EPP:</span>
    <span class="valor">
      <?php if ($personal['usa_epp']): ?>
        Sí (<?= htmlspecialchars($personal['tipo_epp']) ?>)
      <?php else: ?>
        No utiliza.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila">
    <span class="etiqueta">Accidentes laborales:</span>
    <span class="valor">
      <?php if ($personal['tiene_accidente']): ?>
        Sí. Fecha: <?= $personal['fecha_accidente'] ? date('d/m/Y', strtotime($personal['fecha_accidente'])) : 'N/A' ?><br>
        Descripción: <?= htmlspecialchars($personal['detalle_accidente']) ?>
      <?php else: ?>
        No registra accidentes.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila"><span class="etiqueta">Última evaluación médica:</span> <span class="valor"><?= $personal['ultima_evaluacion'] ? date('d/m/Y', strtotime($personal['ultima_evaluacion'])) : 'No registrada' ?></span></div>
  <div class="fila"><span class="etiqueta">Próxima evaluación médica:</span> <span class="valor"><?= $personal['proxima_evaluacion'] ? date('d/m/Y', strtotime($personal['proxima_evaluacion'])) : 'No programada' ?></span></div>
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