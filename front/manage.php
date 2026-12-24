<?php

include('../../../inc/includes.php');

Session::checkRight(PluginTraininghubProfile::RIGHT, UPDATE);

$T = 'PluginTraininghubTraining';
Html::header('Gerenciar treinamentos', $_SERVER['PHP_SELF'], 'traininghub', 'PluginTraininghubManage');
$T::css();

$list = $T::all(true);
echo '<div class="thub container-fluid px-0">';
echo '<div class="d-flex align-items-center mb-3"><h1 class="h2 m-0"><i class="ti ti-pencil me-2"></i>Gerenciar treinamentos</h1>';
echo '<a class="btn btn-primary ms-auto" href="' . $T::url('edit.php') . '"><i class="ti ti-plus me-1"></i>Novo treinamento</a></div>';
echo '<div class="card"><div class="table-responsive"><table class="table table-vcenter card-table">';
echo '<thead><tr><th>Treinamento</th><th>Categoria</th><th class="text-center">Arquivos</th><th class="text-center">Ordem</th><th>Situação</th><th>Atualizado</th><th></th></tr></thead><tbody>';
if (!$list) {
    echo '<tr><td colspan="7" class="text-center text-secondary py-4">Nenhum treinamento cadastrado.</td></tr>';
}
foreach ($list as $t) {
    echo '<tr><td><a href="' . $T::url('edit.php', ['id' => $t['id']]) . '"><b>' . $T::h($t['name']) . '</b></a><div class="small text-secondary">' . $T::h($t['summary']) . '</div></td>'
        . '<td>' . $T::h($t['category']) . '</td><td class="text-center">' . (int)$t['files'] . '</td><td class="text-center">' . (int)$t['sort'] . '</td>'
        . '<td>' . ((int)$t['is_active'] ? '<span class="badge bg-green-lt">Publicado</span>' : '<span class="badge bg-yellow-lt">Rascunho</span>') . '</td>'
        . '<td>' . $T::dateBr($t['date_mod']) . '</td>'
        . '<td class="text-end text-nowrap"><a class="btn btn-sm btn-ghost-secondary" href="' . $T::url('view.php', ['id' => $t['id']]) . '"><i class="ti ti-eye"></i></a> '
        . '<a class="btn btn-sm btn-outline-primary" href="' . $T::url('edit.php', ['id' => $t['id']]) . '"><i class="ti ti-pencil"></i></a></td></tr>';
}
echo '</tbody></table></div></div></div>';

Html::footer();
