<?php
require 'db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID de docente no válido.');
}

$id = (int)$_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM docentes WHERE id = ?");
$stmt->execute([$id]);
$docente = $stmt->fetch();

if (!$docente) {
    die('Docente no encontrado.');
}

// Calcular edad
$edad = 'N/A';
if ($docente['fecha_nacimiento']) {
    $nacimiento = new DateTime($docente['fecha_nacimiento']);
    $hoy = new DateTime();
    $edad = $hoy->diff($nacimiento)->y;
}

// Estado de salud legible
$estado_salud_texto = match($docente['estado_salud'] ?? '') {
    'estable' => 'Estable',
    'tratamiento' => 'Con tratamiento crónico',
    'recuperacion' => 'En recuperación',
    'otro' => 'Otro',
    default => 'No especificado'
};
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Perfil de Docente - <?= htmlspecialchars($docente['nombre']) ?></title>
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
      width: 200px;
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
  <h1>Perfil de Docente</h1>
  <p>Sistema de Gestión de Talento Humano - INTEGRA</p>
</div>

<img src="<?= $docente['foto'] ? htmlspecialchars($docente['foto']) : 'img/default_user.png' ?>" 
     alt="Foto" class="foto-perfil" onerror="this.src='img/default_user.png'">

<!-- DATOS PERSONALES -->
<div class="seccion">
  <h2>Datos Personales</h2>
  <div class="fila"><span class="etiqueta">Nombre completo:</span> <span class="valor"><?= htmlspecialchars($docente['nombre']) ?></span></div>
  <div class="fila"><span class="etiqueta">Fecha de nacimiento:</span> <span class="valor"><?= $docente['fecha_nacimiento'] ? date('d/m/Y', strtotime($docente['fecha_nacimiento'])) : 'No registrada' ?> (<?= $edad ?> años)</span></div>
  <div class="fila"><span class="etiqueta">Especialidad:</span> <span class="valor"><?= htmlspecialchars($docente['especialidad']) ?></span></div>
  <div class="fila"><span class="etiqueta">Año de ingreso:</span> <span class="valor"><?= $docente['año_ingreso'] ?></span></div>
  <div class="fila"><span class="etiqueta">Años de servicio:</span> <span class="valor"><?= date('Y') - $docente['año_ingreso'] ?></span></div>
</div>

<!-- DATOS LABORALES -->
<div class="seccion">
  <h2>Datos Laborales</h2>
  <div class="fila"><span class="etiqueta">Nivel Educativo:</span> <span class="valor"><?= htmlspecialchars($docente['nivel_educativo']) ?></span></div>
  <div class="fila"><span class="etiqueta">Horario:</span> <span class="valor"><?= htmlspecialchars($docente['horario']) ?></span></div>
  <?php if ($docente['notas']): ?>
    <div class="fila">
      <span class="etiqueta">Notas:</span>
      <span class="valor nota"><?= nl2br(htmlspecialchars($docente['notas'])) ?></span>
    </div>
  <?php endif; ?>
</div>

<!-- DATOS MÉDICOS -->
<div class="seccion">
  <h2>Información Médica</h2>
  <div class="fila"><span class="etiqueta">Estado de salud:</span> <span class="valor"><?= $estado_salud_texto ?></span></div>
  
  <div class="fila">
    <span class="etiqueta">Alergias:</span>
    <span class="valor">
      <?php if ($docente['tiene_alergias']): ?>
        Sí: <?= htmlspecialchars($docente['detalle_alergias']) ?>
      <?php else: ?>
        No registra alergias.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila">
    <span class="etiqueta">EPP:</span>
    <span class="valor">
      <?php if ($docente['usa_epp']): ?>
        Sí (<?= htmlspecialchars($docente['tipo_epp']) ?>)
      <?php else: ?>
        No utiliza.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila">
    <span class="etiqueta">Accidentes laborales:</span>
    <span class="valor">
      <?php if ($docente['tiene_accidente']): ?>
        Sí. Fecha: <?= $docente['fecha_accidente'] ? date('d/m/Y', strtotime($docente['fecha_accidente'])) : 'N/A' ?><br>
        Descripción: <?= htmlspecialchars($docente['detalle_accidente']) ?>
      <?php else: ?>
        No registra accidentes.
      <?php endif; ?>
    </span>
  </div>

  <div class="fila"><span class="etiqueta">Última evaluación médica:</span> <span class="valor"><?= $docente['ultima_evaluacion'] ? date('d/m/Y', strtotime($docente['ultima_evaluacion'])) : 'No registrada' ?></span></div>
  <div class="fila"><span class="etiqueta">Próxima evaluación:</span> <span class="valor"><?= $docente['proxima_evaluacion'] ? date('d/m/Y', strtotime($docente['proxima_evaluacion'])) : 'No programada' ?></span></div>
</div>

<div class="no-imprimir" style="text-align:center; margin-top:30px;">
  <button onclick="window.print()" style="padding:8px 16px; background:#1a472a; color:white; border:none; border-radius:4px; cursor:pointer; margin-right:10px;">
    Imprimir Perfil
  </button>
  <button onclick="cerrarVentana()" style="padding:8px 16px; background:#dc3545; color:white; border:none; border-radius:4px; cursor:pointer;">
    Cerrar
  </button>
</div>

</body>
</html>