<?php

include('../../../inc/includes.php');

Session::checkRight(PluginTraininghubProfile::RIGHT, READ);

$T = 'PluginTraininghubTraining';
$q   = trim((string)($_GET['q'] ?? ''));
$cat = trim((string)($_GET['cat'] ?? ''));
$manage = $T::canManage();

Html::header('Treinamentos', $_SERVER['PHP_SELF'], 'traininghub', 'PluginTraininghubMenu');
$T::css();

$list = $T::all(false, $q, $cat);
$cats = $T::categories();

echo '<div class="thub container-fluid px-0">';
echo '<div class="thub-hero d-flex flex-wrap align-items-end justify-content-between gap-3">';
echo '<div><h1><i class="ti ti-school me-2"></i>Treinamentos</h1>'
    . '<p>Passo a passo das ferramentas do GLPI, vídeos e os arquivos de instalação que você precisa.</p></div>';
echo '<form method="get" class="d-flex gap-2 flex-grow-1 justify-content-end" role="search">';
if ($cat !== '') {
    echo '<input type="hidden" name="cat" value="' . $T::h($cat) . '">';
}
echo '<input class="form-control" type="search" name="q" value="' . $T::h($q) . '" placeholder="Buscar treinamento…" aria-label="Buscar treinamento">';
echo '<button class="btn btn-light" type="submit"><i class="ti ti-search"></i></button>';
if ($manage) {
    echo '<a class="btn btn-outline-light" href="' . $T::url('manage.php') . '"><i class="ti ti-pencil me-1"></i>Gerenciar</a>';
}
echo '</form></div>';

if ($cats) {
    echo '<div class="thub-chips">';
    echo '<a class="thub-chip' . ($cat === '' ? ' active' : '') . '" href="' . $T::url('index.php', ['q' => $q]) . '">Todos</a>';
    foreach ($cats as $c => $n) {
        echo '<a class="thub-chip' . ($cat === $c ? ' active' : '') . '" href="' . $T::url('index.php', ['cat' => $c, 'q' => $q]) . '">'
            . $T::h($c) . ' <span class="opacity-75">' . $n . '</span></a>';
    }
    echo '</div>';
}

if (!$list) {
    echo '<div class="thub-empty"><i class="ti ti-books" style="font-size:2.5rem"></i><p class="mt-2">'
        . ($q !== '' || $cat !== '' ? 'Nenhum treinamento encontrado com esse filtro.' : 'Ainda não há treinamentos publicados.')
        . '</p>' . ($manage ? '<a class="btn btn-primary" href="' . $T::url('edit.php') . '"><i class="ti ti-plus me-1"></i>Criar treinamento</a>' : '')
        . '</div>';
} else {
    $by = [];
    foreach ($list as $t) {
        $by[$t['category'] !== '' ? $t['category'] : 'Geral'][] = $t;
    }
    $labels = ['video' => ['vídeo', 'vídeos'], 'page' => ['página', 'páginas'], 'pdf' => ['PDF', 'PDFs'], 'install' => ['instalador', 'instaladores'],
               'image' => ['imagem', 'imagens'], 'doc' => ['documento', 'documentos']];
    foreach ($by as $c => $items) {
        echo '<div class="thub-cat">' . $T::h($c) . '</div><div class="thub-grid">';
        foreach ($items as $t) {
            $icon = isset($t['kinds']['video']) ? 'ti ti-player-play' : (isset($t['kinds']['install']) ? 'ti ti-package' : 'ti ti-notebook');
            echo '<a class="thub-card" href="' . $T::url('view.php', ['id' => $t['id']]) . '">';
            echo '<div class="thub-ico"><i class="' . $icon . '"></i></div>';
            echo '<h3>' . $T::h($t['name']) . '</h3>';
            echo '<p>' . $T::h($t['summary']) . '</p>';
            echo '<div class="thub-tags">';
            foreach ($t['kinds'] as $k => $n) {
                echo '<span><i class="' . $T::KIND_ICON[$k] . '"></i>' . $n . ' ' . $labels[$k][$n > 1 ? 1 : 0] . '</span>';
            }
            if (trim(strip_tags((string)$t['content'])) !== '') {
                echo '<span><i class="ti ti-list-numbers"></i>passo a passo</span>';
            }
            echo '</div></a>';
        }
        echo '</div>';
    }
}
echo '</div>';

Html::footer();
