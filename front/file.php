<?php

include('../../../inc/includes.php');

Session::checkRight(PluginTraininghubProfile::RIGHT, READ);

$T = 'PluginTraininghubTraining';
$f = $T::file((int)($_GET['id'] ?? 0));
$t = $f ? $T::get((int)$f['trainings_id']) : null;
if (!$f || !$t || (!(int)$t['is_active'] && !$T::canManage())) {
    http_response_code(404);
    echo 'Arquivo não encontrado.';
    exit;
}
$T::stream($f, !empty($_GET['inline']));
