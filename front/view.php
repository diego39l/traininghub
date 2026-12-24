<?php

include('../../../inc/includes.php');

use Glpi\RichText\RichText;

Session::checkRight(PluginTraininghubProfile::RIGHT, READ);

$T = 'PluginTraininghubTraining';
$id = (int)($_GET['id'] ?? 0);
$t  = $T::get($id);
$manage = $T::canManage();
if (!$t || (!(int)$t['is_active'] && !$manage)) {
    Html::displayNotFoundError();
}

Html::header($t['name'] . ' · Treinamentos', $_SERVER['PHP_SELF'], 'traininghub', 'PluginTraininghubMenu');
$T::css();

$files = $T::files($id);
$groups = ['video' => [], 'page' => [], 'image' => [], 'download' => []];
foreach ($files as $f) {
    $k = $T::kind($f['filename']);
    if (in_array($k, ['video', 'page', 'image'], true)) {
        $groups[$k][] = $f;
    }
    if ($k !== 'image') {
        $groups['download'][] = $f;
    }
}
$fileUrl = fn($f, $inline = false) => $T::url('file.php', ['id' => $f['id'], 'inline' => $inline ? 1 : '']);
$title = fn($f) => $T::h($f['label'] !== '' ? $f['label'] : $f['filename']);

echo '<div class="thub container-fluid px-0">';
echo '<div class="d-flex flex-wrap align-items-center gap-2 mb-3">';
echo '<a class="btn btn-ghost-secondary btn-sm" href="' . $T::url('index.php') . '"><i class="ti ti-arrow-left me-1"></i>Treinamentos</a>';
if ($t['category'] !== '') {
    echo '<a class="badge bg-teal-lt text-decoration-none" href="' . $T::url('index.php', ['cat' => $t['category']]) . '">' . $T::h($t['category']) . '</a>';
}
if (!(int)$t['is_active']) {
    echo '<span class="badge bg-yellow-lt">Rascunho — só gestores veem</span>';
}
if ($manage) {
    echo '<a class="btn btn-outline-primary btn-sm ms-auto" href="' . $T::url('edit.php', ['id' => $id]) . '"><i class="ti ti-pencil me-1"></i>Editar</a>';
}
echo '</div>';

echo '<h1 class="h2 mb-1">' . $T::h($t['name']) . '</h1>';
if ($t['summary'] !== '') {
    echo '<p class="text-secondary mb-1">' . $T::h($t['summary']) . '</p>';
}
echo '<p class="text-secondary small mb-3">Atualizado em ' . $T::dateBr($t['date_mod']) . '</p>';

echo '<div class="row g-3">';
echo '<div class="' . ($groups['download'] ? 'col-lg-8' : 'col-12') . '">';

foreach ($groups['video'] as $f) {
    echo '<div class="card mb-3"><div class="card-body">';
    echo '<h3 class="card-title"><i class="ti ti-movie me-1"></i>' . $title($f) . '</h3>';
    echo '<video class="thub-video" controls preload="metadata" src="' . $T::h($fileUrl($f, true)) . '"></video>';
    echo '</div></div>';
}

$content = (string)$t['content'];
if (trim(strip_tags($content, '<img><video><iframe>')) !== '') {
    echo '<div class="card mb-3"><div class="card-body thub-content">' . RichText::getSafeHtml($content) . '</div></div>';
}

foreach ($groups['page'] as $f) {
    echo '<div class="card mb-3"><div class="card-body">';
    echo '<div class="d-flex align-items-center mb-2"><h3 class="card-title mb-0"><i class="ti ti-browser me-1"></i>' . $title($f) . '</h3>';
    echo '<a class="btn btn-sm btn-outline-secondary ms-auto" target="_blank" rel="noopener" href="' . $T::h($fileUrl($f, true)) . '"><i class="ti ti-external-link me-1"></i>Abrir em nova aba</a></div>';
    echo '<iframe class="thub-frame" loading="lazy" sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox" src="' . $T::h($fileUrl($f, true)) . '" title="' . $title($f) . '"></iframe>';
    echo '</div></div>';
}

if ($groups['image']) {
    echo '<div class="card mb-3"><div class="card-body"><h3 class="card-title"><i class="ti ti-photo me-1"></i>Imagens</h3><div class="thub-gallery">';
    foreach ($groups['image'] as $f) {
        echo '<figure class="m-0"><a href="' . $T::h($fileUrl($f, true)) . '" target="_blank" rel="noopener"><img loading="lazy" src="' . $T::h($fileUrl($f, true)) . '" alt="' . $title($f) . '"></a>'
            . '<figcaption class="small text-secondary mt-1">' . $title($f) . '</figcaption></figure>';
    }
    echo '</div></div></div>';
}

if (!$files && trim(strip_tags($content)) === '') {
    echo '<div class="thub-empty">Este treinamento ainda não tem conteúdo.</div>';
}
echo '</div>';

if ($groups['download']) {
    echo '<div class="col-lg-4"><div class="card thub-side"><div class="card-body">';
    echo '<h3 class="card-title"><i class="ti ti-download me-1"></i>Arquivos para download</h3>';
    foreach ($groups['download'] as $f) {
        $k = $T::kind($f['filename']);
        echo '<div class="thub-dl"><i class="thub-ico ' . $T::KIND_ICON[$k] . '"></i><div class="thub-meta"><b title="' . $T::h($f['filename']) . '">' . $title($f) . '</b>'
            . '<small>' . $T::h($f['filename']) . ' · ' . $T::size((int)$f['size']) . '</small></div>'
            . '<a class="btn btn-sm btn-primary" href="' . $T::h($fileUrl($f)) . '" download title="Baixar"><i class="ti ti-download"></i></a></div>';
    }
    echo '</div></div></div>';
}
echo '</div></div>';

Html::footer();
