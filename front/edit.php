<?php

include('../../../inc/includes.php');

Session::checkRight(PluginTraininghubProfile::RIGHT, UPDATE);

$T  = 'PluginTraininghubTraining';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

// ---------------------------------------------------------------- ações (POST)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        Session::addMessageAfterRedirect('O envio passou do limite do servidor (' . $T::size($T::uploadLimit()) . '). Nada foi salvo.', false, ERROR);
        Html::redirect($T::url('edit.php', ['id' => $id ?: '']));
    }
    if (isset($_POST['delete_training']) && $id > 0) {
        $T::delete($id);
        Session::addMessageAfterRedirect('Treinamento excluído.', false, INFO);
        Html::redirect($T::url('manage.php'));
    }
    if (isset($_POST['delete_file'])) {
        $f = $T::file((int)$_POST['delete_file']);
        if ($f && (int)$f['trainings_id'] === $id) {
            $T::deleteFile((int)$f['id']);
            Session::addMessageAfterRedirect('Arquivo removido: ' . $T::h($f['filename']), false, INFO);
        }
        Html::redirect($T::url('edit.php', ['id' => $id]));
    }
    if (isset($_POST['save'])) {
        if (trim((string)($_POST['name'] ?? '')) === '') {
            Session::addMessageAfterRedirect('Informe o nome do treinamento.', false, ERROR);
            Html::back();
        }
        $id = $T::save($_POST, $id);
        foreach ((array)($_POST['file_label'] ?? []) as $fid => $label) {
            $f = $T::file((int)$fid);
            if ($f && (int)$f['trainings_id'] === $id) {
                $T::updateFile((int)$fid, (string)$label, (int)($_POST['file_sort'][$fid] ?? $f['sort']));
            }
        }
        $sent = 0;
        $errors = [];
        if (!empty($_FILES['files']['name']) && is_array($_FILES['files']['name'])) {
            foreach ($_FILES['files']['name'] as $i => $name) {
                $err = (int)$_FILES['files']['error'][$i];
                if ($err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                    $errors[] = $name . ': maior que o limite do servidor (' . $T::size($T::uploadLimit()) . ').';
                    continue;
                }
                if ($err !== UPLOAD_ERR_OK) {
                    $errors[] = $name . ': falha no envio (código ' . $err . ').';
                    continue;
                }
                try {
                    $T::addFile($id, $_FILES['files']['tmp_name'][$i], (string)$name, (string)($_POST['new_label'] ?? ''));
                    $sent++;
                } catch (\Throwable $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }
        $msg = 'Treinamento salvo.' . ($sent ? ' ' . $sent . ' arquivo(s) enviado(s).' : '');
        Session::addMessageAfterRedirect($T::h($msg), false, INFO);
        if ($errors) {
            Session::addMessageAfterRedirect($T::h(implode(' ', $errors)), false, ERROR);
        }
        Html::redirect($T::url('edit.php', ['id' => $id]));
    }
    Html::back();
}

// ---------------------------------------------------------------- formulário
$t = $id > 0 ? $T::get($id) : null;
if ($id > 0 && !$t) {
    Html::displayNotFoundError();
}
$t ??= ['name' => '', 'category' => '', 'summary' => '', 'content' => '', 'sort' => 0, 'is_active' => 1];

Html::header(($id ? 'Editar' : 'Novo') . ' treinamento', $_SERVER['PHP_SELF'], 'traininghub', 'PluginTraininghubManage');
$T::css();

$exts = implode(', ', array_map(fn($e) => '.' . $e, array_keys($T::TYPES)));
echo '<div class="thub container-fluid px-0">';
echo '<div class="d-flex flex-wrap align-items-center gap-2 mb-3">';
echo '<a class="btn btn-ghost-secondary btn-sm" href="' . $T::url('manage.php') . '"><i class="ti ti-arrow-left me-1"></i>Gerenciar</a>';
echo '<h1 class="h2 m-0">' . ($id ? 'Editar treinamento' : 'Novo treinamento') . '</h1>';
if ($id) {
    echo '<a class="btn btn-outline-secondary btn-sm ms-auto" href="' . $T::url('view.php', ['id' => $id]) . '"><i class="ti ti-eye me-1"></i>Ver como a equipe vê</a>';
}
echo '</div>';

echo '<form method="post" enctype="multipart/form-data" action="' . $T::url('edit.php', ['id' => $id ?: '']) . '">';
echo Html::hidden('id', ['value' => $id]);
// Enter em qualquer campo salva (o primeiro botão do formulário é o padrão do navegador).
echo '<button type="submit" name="save" value="1" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px"></button>';
echo '<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="card-body">';
echo '<div class="mb-3"><label class="form-label required" for="thub-name">Nome</label>'
    . '<input id="thub-name" class="form-control" name="name" required maxlength="255" value="' . $T::h($t['name']) . '"></div>';
echo '<div class="mb-3"><label class="form-label" for="thub-summary">Resumo (aparece no cartão)</label>'
    . '<input id="thub-summary" class="form-control" name="summary" maxlength="500" value="' . $T::h($t['summary']) . '"></div>';
echo '<div class="mb-1"><label class="form-label">Passo a passo</label>';
echo Html::textarea([
    'name'            => 'content',
    'value'           => (string)$t['content'],
    'enable_richtext' => true,
    'enable_images'   => false,
    'editor_id'       => 'thub_content',
    'rows'            => 18,
    'display'         => false,
]);
echo '<div class="form-hint">Para prints de tela, envie a imagem como arquivo ao lado: ela aparece na galeria do treinamento.</div></div>';
echo '</div></div></div>';

echo '<div class="col-lg-4"><div class="card mb-3"><div class="card-body">';
$cats = array_keys($T::categories(true));
echo '<div class="mb-3"><label class="form-label" for="thub-cat">Categoria</label>'
    . '<input id="thub-cat" class="form-control" name="category" list="thub-cats" maxlength="100" value="' . $T::h($t['category']) . '" placeholder="Ex.: GLPI Agent, Chamados, Ativos">'
    . '<datalist id="thub-cats">' . implode('', array_map(fn($c) => '<option value="' . $T::h($c) . '">', $cats)) . '</datalist></div>';
echo '<div class="mb-3"><label class="form-label" for="thub-sort">Ordem na categoria</label>'
    . '<input id="thub-sort" class="form-control" type="number" name="sort" value="' . (int)$t['sort'] . '"></div>';
echo '<label class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" name="is_active" value="1"' . ((int)$t['is_active'] ? ' checked' : '') . '>'
    . '<span class="form-check-label">Publicado para a equipe</span></label>';
echo '</div></div>';

echo '<div class="card mb-3"><div class="card-body">';
echo '<h3 class="card-title"><i class="ti ti-paperclip me-1"></i>Arquivos</h3>';
echo '<p class="small text-secondary">Vídeo (MP4) toca na página, página HTML aparece embutida, imagens viram galeria e o resto (instaladores, PDF, ZIP) fica em "Arquivos para download".</p>';
if ($id) {
    foreach ($T::files($id) as $f) {
        $k = $T::kind($f['filename']);
        echo '<div class="border rounded p-2 mb-2"><div class="d-flex align-items-center gap-2 mb-1"><i class="' . $T::KIND_ICON[$k] . ' text-teal"></i>'
            . '<a class="text-truncate flex-fill" href="' . $T::url('file.php', ['id' => $f['id']]) . '">' . $T::h($f['filename']) . '</a>'
            . '<small class="text-secondary text-nowrap">' . $T::size((int)$f['size']) . '</small>'
            . '<button class="btn btn-sm btn-ghost-danger" type="submit" name="delete_file" value="' . (int)$f['id'] . '" title="Remover arquivo" '
            . 'onclick="return confirm(\'Remover este arquivo?\')"><i class="ti ti-trash"></i></button></div>'
            . '<div class="d-flex gap-2"><input class="form-control form-control-sm" name="file_label[' . (int)$f['id'] . ']" value="' . $T::h($f['label']) . '" placeholder="Título exibido (opcional)">'
            . '<input class="form-control form-control-sm" style="width:72px" type="number" name="file_sort[' . (int)$f['id'] . ']" value="' . (int)$f['sort'] . '" title="Ordem"></div></div>';
    }
}
echo '<label class="form-label mt-2" for="thub-files">Adicionar arquivos</label>';
echo '<input id="thub-files" class="form-control" type="file" name="files[]" multiple accept="' . $T::h(str_replace(' ', '', $exts)) . '">';
echo '<input class="form-control form-control-sm mt-2" name="new_label" placeholder="Título para o(s) arquivo(s) novo(s) (opcional)">';
echo '<div class="form-hint">Limite por envio neste servidor: <b>' . $T::size($T::uploadLimit()) . '</b>. Tipos aceitos: ' . $T::h($exts) . '.</div>';
echo '</div></div>';

echo '<div class="d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit" name="save" value="1"><i class="ti ti-device-floppy me-1"></i>Salvar</button>';
if ($id) {
    echo '<button class="btn btn-outline-danger" type="submit" name="delete_training" value="1" formnovalidate onclick="return confirm(\'Excluir este treinamento e todos os arquivos dele?\')"><i class="ti ti-trash"></i></button>';
}
echo '</div></div></div>';
Html::closeForm();
echo '</div>';

Html::footer();
