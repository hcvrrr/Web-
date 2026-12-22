<?php
require __DIR__ . '/comun.php';
const CODIGO = 'E8ADE9E3';   // código para crear la cuenta la primera vez
const CUENTA = __DIR__ . '/data/cuenta.php';
const FALLOS = __DIR__ . '/data/intentos.json';
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => $https]);
ini_set('session.use_strict_mode', '1');
session_start();
header('X-Frame-Options: DENY'); header('Cache-Control: no-store');
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$cuenta = file_exists(CUENTA) ? include CUENTA : null;
$msg = '';
function ir($q = '') { header('Location: admin.php' . $q); exit; }
function guardar_cuenta($u, $clave) {
  file_put_contents(CUENTA, '<?php return ' . var_export(['usuario' => $u, 'hash' => password_hash($clave, PASSWORD_DEFAULT)], true) . ';', LOCK_EX);
  if (function_exists('opcache_invalidate')) opcache_invalidate(CUENTA, true);
}
function bloqueado() { $f = @json_decode(@file_get_contents(FALLOS), true) ?: []; return count(array_filter($f, fn($t) => $t > time() - 900)); }
function fallo() { $f = @json_decode(@file_get_contents(FALLOS), true) ?: []; $f[] = time(); file_put_contents(FALLOS, json_encode(array_slice($f, -20)), LOCK_EX); sleep(1); }

// Guarda una foto subida: solo imágenes reales, se vuelven a crear en JPG
function subir($campo, $i = null) {
  global $msg;
  $f = $_FILES[$campo] ?? null; if (!$f) return null;
  $err = $i === null ? $f['error'] : ($f['error'][$i] ?? UPLOAD_ERR_NO_FILE);
  if ($err === UPLOAD_ERR_NO_FILE) return null;
  if ($err !== UPLOAD_ERR_OK) { $msg = 'Una foto no se pudo subir (quizás pesa demasiado).'; return null; }
  $tmp = $i === null ? $f['tmp_name'] : $f['tmp_name'][$i];
  $info = @getimagesize($tmp);
  if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP]) || $info[0] * $info[1] > 40000000) { $msg = 'Usa fotos JPG, PNG o WEBP de hasta 40 megapíxeles.'; return null; }
  if (!function_exists('imagecreatefromstring')) { $msg = 'El hosting necesita la extensión GD de PHP para subir fotos.'; return null; }
  @ini_set('memory_limit', '256M');
  $im = @imagecreatefromstring(file_get_contents($tmp)); if (!$im) { $msg = 'No pude leer una de las fotos.'; return null; }
  if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
    $o = @exif_read_data($tmp)['Orientation'] ?? 1; $g = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0; if ($g) $im = imagerotate($im, $g, 0);
  }
  $w = imagesx($im); $h = imagesy($im); $k = min(1, 1400 / max($w, $h));
  $out = imagecreatetruecolor((int)($w * $k), (int)($h * $k)); imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
  imagecopyresampled($out, $im, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
  $ruta = 'img/' . bin2hex(random_bytes(8)) . '.jpg';
  if (!imagejpeg($out, __DIR__ . '/' . $ruta, 85)) { $msg = 'No se pudo guardar la foto. Revisa los permisos de la carpeta img.'; return null; }
  return $ruta;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (empty($_POST) && ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { $_SESSION['msg'] = 'Las fotos pesan demasiado juntas. Sube de a pocas.'; ir(); }
  if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) ir();
  $a = $_POST['accion'] ?? '';
  if ($a === 'crear' && !$cuenta) {
    $u = trim($_POST['usuario'] ?? ''); $c = (string)($_POST['clave'] ?? '');
    if (bloqueado() >= 5) $msg = 'Demasiados intentos. Espera 15 minutos.';
    elseif (!hash_equals(CODIGO, strtoupper(trim($_POST['codigo'] ?? '')))) { fallo(); $msg = 'El código no es correcto.'; }
    elseif ($u === '' || strlen($c) < 10) $msg = 'Escribe un usuario y una contraseña de 10 caracteres o más.';
    else { guardar_cuenta($u, $c); session_regenerate_id(true); $_SESSION['ok'] = true; ir(); }
  } elseif ($a === 'entrar' && $cuenta) {
    if (bloqueado() >= 5) $msg = 'Demasiados intentos. Espera 15 minutos.';
    elseif (hash_equals($cuenta['usuario'], trim($_POST['usuario'] ?? '')) && password_verify((string)($_POST['clave'] ?? ''), $cuenta['hash'])) { session_regenerate_id(true); $_SESSION['ok'] = true; @unlink(FALLOS); ir(); }
    else { fallo(); $msg = 'Usuario o contraseña incorrectos.'; }
  } elseif (!empty($_SESSION['ok'])) {
    if ($a === 'salir') { $_SESSION = []; session_destroy(); ir(); }
    if ($a === 'clave') {
      if (!password_verify((string)($_POST['actual'] ?? ''), $cuenta['hash'])) $msg = 'La contraseña actual no es correcta.';
      elseif (strlen((string)($_POST['nueva'] ?? '')) < 10) $msg = 'La contraseña nueva debe tener 10 caracteres o más.';
      else { guardar_cuenta($cuenta['usuario'], $_POST['nueva']); $msg = 'Contraseña cambiada.'; }
    }
    if ($a === 'guardar') {
      $d = datos(); $txt = fn($v) => trim(is_string($v) ? $v : '');
      foreach (array_keys($d) as $k) if (is_string($d[$k]) && $k !== 'foto_sobre' && isset($_POST[$k])) $d[$k] = $txt($_POST[$k]);
      foreach ([0, 1, 2] as $i) if ($r = subir('portada', $i)) $d['portada'][$i] = $r;
      if ($r = subir('foto_sobre')) $d['foto_sobre'] = $r;
      foreach (['servicios', 'galeria'] as $lista) {
        $nueva = [];
        foreach ($d[$lista] as $i => $it) {
          if (!empty($_POST[$lista][$i]['borrar'])) continue;
          foreach (array_keys($it) as $k) if ($k !== 'foto' && isset($_POST[$lista][$i][$k])) $it[$k] = $txt($_POST[$lista][$i][$k]);
          if ($r = subir($lista . '_foto', $i)) $it['foto'] = $r;
          $nueva[] = [(int)($_POST[$lista][$i]['orden'] ?? $i + 1), $i, $it];
        }
        sort($nueva); $d[$lista] = array_column($nueva, 2);
      }
      if ($txt($_POST['nuevo_servicio'] ?? '') !== '') $d['servicios'][] = ['titulo' => $txt($_POST['nuevo_servicio']), 'texto' => '', 'precio' => '', 'pago' => '', 'foto' => subir('nuevo_servicio_foto') ?? ''];
      if ($r = subir('nueva_foto')) $d['galeria'][] = ['titulo' => $txt($_POST['nueva_titulo'] ?? ''), 'foto' => $r];
      foreach ($d['servicios'] as &$s) $s['precio'] = preg_replace('/\D/', '', $s['precio']); unset($s);
      $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
      if ($json !== false && @copy(DATOS, DATOS . '.respaldo') && file_put_contents(DATOS, $json, LOCK_EX) !== false) $_SESSION['msg'] = $msg ?: 'Cambios guardados.';
      else $_SESSION['msg'] = 'No se pudo guardar. Revisa los permisos de la carpeta data.';
      ir();
    }
  }
}
if (!$msg && !empty($_SESSION['msg'])) { $msg = $_SESSION['msg']; unset($_SESSION['msg']); }
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
function campo($nombre, $rotulo, $valor, $tipo = 'text') {
  echo '<label>' . e($rotulo) . ($tipo === 'area' ? '<textarea name="' . e($nombre) . '" rows="4">' . e($valor) . '</textarea>' : '<input type="' . $tipo . '" name="' . e($nombre) . '" value="' . e($valor) . '">') . '</label>';
}
function foto($nombre, $rotulo, $actual) {
  echo '<label>' . e($rotulo) . ($actual ? '<img src="' . e($actual) . '" alt="">' : '') . '<input type="file" name="' . e($nombre) . '" accept="image/jpeg,image/png,image/webp"></label>';
}
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Panel de edición</title>
<style>
body{font:16px/1.5 system-ui,sans-serif;background:#eef0f2;color:#1e2328;margin:0;padding:16px}main{max-width:700px;margin:auto}
fieldset,.caja{background:#fff;border:1px solid #d5d9de;border-radius:8px;padding:16px;margin:0 0 16px;min-width:0}legend{font-weight:700;background:#f2c100;padding:2px 10px;border-radius:4px}
label{display:block;margin-bottom:10px}input,textarea{display:block;box-sizing:border-box;width:100%;font:inherit;padding:8px;border:1px solid #c3c9cf;border-radius:5px}
input[type=color]{width:80px;height:40px;padding:2px}input[type=checkbox]{display:inline;width:auto}img{display:block;max-height:120px;max-width:100%;margin:4px 0}
button{font:600 1rem system-ui;background:#f2c100;border:0;border-radius:5px;padding:12px 20px;cursor:pointer}.fija{position:sticky;bottom:0;background:#262b31;padding:12px;border-radius:8px}
.msg{background:#fff8d6;border:1px solid #f2c100;padding:10px;border-radius:5px}
</style></head><body><main>
<?php if ($msg): ?><p class="msg"><?= e($msg) ?></p><?php endif ?>
<?php if (!$cuenta): ?>
<form method="post" class="caja"><h1>Crea tu cuenta</h1><?= $csrf ?><input type="hidden" name="accion" value="crear">
<?php campo('codigo', 'Código de instalación', ''); campo('usuario', 'Usuario', ''); campo('clave', 'Contraseña (10 o más caracteres)', '', 'password'); ?><button>Crear cuenta</button></form>
<?php elseif (empty($_SESSION['ok'])): ?>
<form method="post" class="caja"><h1>Entrar</h1><?= $csrf ?><input type="hidden" name="accion" value="entrar">
<?php campo('usuario', 'Usuario', ''); campo('clave', 'Contraseña', '', 'password'); ?><button>Entrar</button></form>
<?php else: $d = datos(); ?>
<h1>Editar mi página</h1><p><a href="index.php" target="_blank">Ver la página</a></p>
<form method="post" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="accion" value="guardar">
<fieldset><legend>Datos y contacto</legend><?php campo('nombre', 'Nombre del negocio', $d['nombre']); campo('whatsapp', 'WhatsApp (con 56, solo números)', $d['whatsapp']); campo('correo', 'Correo', $d['correo']); campo('envios', 'Texto de envíos', $d['envios']); ?></fieldset>
<fieldset><legend>Colores</legend><?php campo('color_acento', 'Color destacado', $d['color_acento'], 'color'); campo('color_oscuro', 'Cabecera y pie', $d['color_oscuro'], 'color'); campo('color_fondo', 'Fondo', $d['color_fondo'], 'color'); ?></fieldset>
<fieldset><legend>Portada</legend><?php campo('titulo1', 'Título, parte 1', $d['titulo1']); campo('titulo2', 'Parte 2 (destacada)', $d['titulo2']); campo('titulo3', 'Parte 3', $d['titulo3']); campo('titulo4', 'Parte 4 (destacada)', $d['titulo4']); campo('subtitulo', 'Texto bajo el título', $d['subtitulo'], 'area'); campo('boton', 'Texto del botón', $d['boton']); campo('cinta', 'Cinta que se mueve (una frase por línea)', $d['cinta'], 'area'); foreach ([0, 1, 2] as $i) foto("portada[$i]", 'Foto ' . ($i + 1), $d['portada'][$i] ?? ''); ?></fieldset>
<fieldset><legend>Servicios</legend><?php campo('h_servicios', 'Título de la sección', $d['h_servicios']); foreach ($d['servicios'] as $i => $s): ?><hr>
<?php campo("servicios[$i][titulo]", 'Nombre', $s['titulo']); campo("servicios[$i][texto]", 'Descripción', $s['texto'], 'area'); campo("servicios[$i][precio]", 'Precio desde (vacío = a cotizar)', $s['precio']); campo("servicios[$i][pago]", 'Link de pago (https://...)', $s['pago']); foto("servicios_foto[$i]", 'Foto', $s['foto']); campo("servicios[$i][orden]", 'Posición', $i + 1, 'number'); ?>
<label><input type="checkbox" name="servicios[<?= $i ?>][borrar]" value="1"> Eliminar este servicio</label><?php endforeach ?><hr><h3>Agregar servicio</h3><?php campo('nuevo_servicio', 'Nombre del servicio nuevo', ''); foto('nuevo_servicio_foto', 'Su foto', ''); ?></fieldset>
<fieldset><legend>Quién está detrás</legend><?php campo('h_sobre', 'Título', $d['h_sobre']); campo('sobre', 'Texto', $d['sobre'], 'area'); foto('foto_sobre', 'Foto', $d['foto_sobre']); ?></fieldset>
<fieldset><legend>Fotos de clientes</legend><?php campo('h_clientes', 'Título', $d['h_clientes']); campo('t_clientes', 'Texto', $d['t_clientes']); foreach ($d['galeria'] as $i => $g): ?><hr>
<?php campo("galeria[$i][titulo]", 'Descripción', $g['titulo']); foto("galeria_foto[$i]", 'Foto', $g['foto']); campo("galeria[$i][orden]", 'Posición', $i + 1, 'number'); ?>
<label><input type="checkbox" name="galeria[<?= $i ?>][borrar]" value="1"> Eliminar esta foto</label><?php endforeach ?><hr><h3>Agregar foto</h3><?php campo('nueva_titulo', 'Descripción', ''); foto('nueva_foto', 'Foto nueva', ''); ?></fieldset>
<fieldset><legend>Otros títulos</legend><?php campo('h_pedido', 'Pedido', $d['h_pedido']); campo('h_contacto', 'Contacto', $d['h_contacto']); ?></fieldset>
<div class="fija"><button>Guardar cambios</button></div></form>
<form method="post" class="caja" style="margin-top:16px"><h2>Cambiar contraseña</h2><?= $csrf ?><input type="hidden" name="accion" value="clave"><?php campo('actual', 'Contraseña actual', '', 'password'); campo('nueva', 'Contraseña nueva', '', 'password'); ?><button>Cambiar</button></form>
<form method="post"><?= $csrf ?><input type="hidden" name="accion" value="salir"><button>Cerrar sesión</button></form>
<?php endif ?>
</main></body></html>
