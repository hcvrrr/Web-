<?php
const DATOS = __DIR__ . '/data/contenido.json';
function datos() { return json_decode(file_get_contents(DATOS), true); }
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function color($c, $def) { return preg_match('/^#[0-9a-f]{6}$/i', (string)$c) ? $c : $def; }
