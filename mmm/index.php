<?php require __DIR__ . '/comun.php'; $d = datos(); $tel = preg_replace('/\D/', '', $d['whatsapp']);
$wa = 'https://wa.me/' . $tel . '?text=' . rawurlencode('Hola ' . $d['nombre'] . ', quiero cotizar un trabajo.'); ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($d['nombre']) ?></title>
<meta name="description" content="<?= e($d['subtitulo']) ?>">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&family=Space+Grotesk:wght@600;700&display=swap">
<link rel="stylesheet" href="assets/estilo.css?v=<?= filemtime(__DIR__ . '/assets/estilo.css') ?>">
<style>:root{--acc:<?= color($d['color_acento'], '#f2c100') ?>;--bg:<?= color($d['color_fondo'], '#eef0f2') ?>;--osc:<?= color($d['color_oscuro'], '#262b31') ?>}
header,footer,body::before{background:var(--osc)}</style>
</head>
<body data-tel="<?= e($tel) ?>" data-nombre="<?= e($d['nombre']) ?>">
<div id="bar"></div>
<header><div class="w"><div class="logo"><?= e($d['nombre']) ?></div><nav><a href="#servicios">Servicios</a><?php if ($d['galeria']): ?><a href="#clientes">Clientes</a><?php endif ?><a href="#pedido">Mi pedido</a><a href="#contacto">Contacto</a></nav></div></header>
<main>
<div class="band"><section class="w hero"><div><h1><?= e($d['titulo1']) ?> <em><?= e($d['titulo2']) ?></em> <?= e($d['titulo3']) ?> <em><?= e($d['titulo4']) ?></em></h1>
<p><?= e($d['subtitulo']) ?></p><a class="btn" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= e($d['boton']) ?></a></div>
<div class="fan"><?php foreach ($d['portada'] as $f): if ($f): ?><img src="<?= e($f) ?>" alt=""><?php endif; endforeach ?></div></section></div>
<div class="cinta" aria-hidden="true"><div><?php for ($i = 0; $i < 4; $i++) foreach (preg_split('/\R/', trim($d['cinta'])) as $t) echo '<span>' . e($t) . ' ★</span>'; ?></div></div>
<div class="w">
<section id="servicios"><h2><?= e($d['h_servicios']) ?></h2><div class="grid">
<?php foreach ($d['servicios'] as $i => $s): ?>
<article class="card" data-id="s<?= $i ?>"><?php if ($s['foto']): ?><div class="ph"><img src="<?= e($s['foto']) ?>" alt="<?= e($s['titulo']) ?>"></div><?php endif ?>
<div class="tx"><h3><?= e($s['titulo']) ?></h3><p><?= e($s['texto']) ?></p>
<p class="price"><?= $s['precio'] !== '' ? 'Desde $' . number_format((int)$s['precio'], 0, ',', '.') : 'Precio a cotizar' ?></p>
<div class="row"><button class="btn add" type="button">Agregar al pedido</button><?php if (preg_match('#^https?://#i', $s['pago'])): ?><a class="btn ghost" href="<?= e($s['pago']) ?>" target="_blank" rel="noopener">Pagar en línea</a><?php endif ?></div></div></article>
<?php endforeach ?>
</div></section>
<section id="nosotros"><h2><?= e($d['h_sobre']) ?></h2><div class="split"><div>
<?php foreach (preg_split('/\R\s*\R/', trim($d['sobre'])) as $p) echo '<p>' . nl2br(e($p)) . '</p>'; ?></div>
<?php if ($d['foto_sobre']): ?><img src="<?= e($d['foto_sobre']) ?>" alt=""><?php endif ?></div></section>
<?php if ($d['galeria']): ?>
<section id="clientes"><h2><?= e($d['h_clientes']) ?></h2><p><?= e($d['t_clientes']) ?></p>
<div class="giro"><div class="gal" id="gal" tabindex="0">
<?php foreach ($d['galeria'] as $g): ?><figure><button class="zoom" type="button" aria-label="Ampliar"><img src="<?= e($g['foto']) ?>" alt="<?= e($g['titulo']) ?>"></button><figcaption><?= e($g['titulo']) ?></figcaption></figure>
<?php endforeach ?></div></div>
<div class="nav"><button class="btn" type="button" id="prev" aria-label="Fotos anteriores">←</button><button class="btn ghost" type="button" id="pos"></button><button class="btn" type="button" id="next" aria-label="Fotos siguientes">→</button></div></section>
<?php endif ?>
<section id="pedido"><h2><?= e($d['h_pedido']) ?></h2><div class="box"><div id="items"></div>
<label for="det">Detalles (textos, medidas, colores, ciudad de envío)</label><textarea id="det" rows="4"></textarea>
<div><a class="btn" id="send" target="_blank" rel="noopener">Enviar pedido por WhatsApp</a></div></div></section>
</div></main>
<dialog id="big"><img alt=""></dialog>
<footer id="contacto"><div class="w"><h2 style="margin:0"><?= e($d['h_contacto']) ?></h2>
<div>WhatsApp: <span>+<?= e($tel) ?></span></div><div>Correo: <span><?= e($d['correo']) ?></span></div><div><?= e($d['envios']) ?></div></div></footer>
<script src="assets/sitio.js?v=<?= filemtime(__DIR__ . '/assets/sitio.js') ?>"></script>
</body></html>
