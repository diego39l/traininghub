<?php

/**
 * Treinamento — instalação, remoção e menu.
 */

function plugin_traininghub_install() {
    global $DB;
    $charset   = DBConnection::getDefaultCharset();
    $collation = DBConnection::getDefaultCollation();
    $sign      = DBConnection::getDefaultPrimaryKeySignOption();

    if (!$DB->tableExists('glpi_plugin_traininghub_trainings')) {
        $DB->doQuery("CREATE TABLE `glpi_plugin_traininghub_trainings` (
            `id` int {$sign} NOT NULL AUTO_INCREMENT,
            `name` varchar(255) NOT NULL DEFAULT '',
            `category` varchar(100) NOT NULL DEFAULT '',
            `summary` varchar(500) NOT NULL DEFAULT '',
            `content` mediumtext,
            `sort` int NOT NULL DEFAULT '0',
            `is_active` tinyint NOT NULL DEFAULT '1',
            `users_id` int {$sign} NOT NULL DEFAULT '0',
            `date_creation` timestamp NULL DEFAULT NULL,
            `date_mod` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `category` (`category`),
            KEY `is_active` (`is_active`),
            KEY `sort` (`sort`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
    }
    if (!$DB->tableExists('glpi_plugin_traininghub_files')) {
        $DB->doQuery("CREATE TABLE `glpi_plugin_traininghub_files` (
            `id` int {$sign} NOT NULL AUTO_INCREMENT,
            `trainings_id` int {$sign} NOT NULL DEFAULT '0',
            `label` varchar(255) NOT NULL DEFAULT '',
            `filename` varchar(255) NOT NULL DEFAULT '',
            `stored` varchar(100) NOT NULL DEFAULT '',
            `size` bigint NOT NULL DEFAULT '0',
            `sort` int NOT NULL DEFAULT '0',
            `users_id` int {$sign} NOT NULL DEFAULT '0',
            `date_creation` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `trainings_id` (`trainings_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC");
    }

    PluginTraininghubTraining::storageDir(); // cria a pasta dos arquivos
    plugin_traininghub_migrate_legacy();
    PluginTraininghubProfile::grantDefaults();
    PluginTraininghubSeed::run();
    unset($_SESSION['glpimenu']);
    return true;
}

/**
 * Migra do plugin antigo "rzktreinamento": copia treinamentos, arquivos e permissões.
 * Só roda com as tabelas novas vazias e não altera nada do plugin antigo.
 */
function plugin_traininghub_migrate_legacy(): void {
    global $DB;
    $oldT = 'glpi_plugin_rzktreinamento_trainings';
    $oldF = 'glpi_plugin_rzktreinamento_files';
    $newT = 'glpi_plugin_traininghub_trainings';
    $newF = 'glpi_plugin_traininghub_files';
    if (!$DB->tableExists($oldT) || !$DB->tableExists($oldF)) {
        return;
    }
    if (count($DB->request(['FROM' => $newT, 'LIMIT' => 1])) > 0) {
        return;
    }

    // Arquivos primeiro: se algum não puder ser copiado, a instalação para antes de gravar no banco.
    $src = GLPI_PLUGIN_DOC_DIR . '/rzktreinamento';
    $dst = PluginTraininghubTraining::storageDir();
    $files = iterator_to_array($DB->request(['FROM' => $oldF]), false);
    foreach ($files as $f) {
        $name = basename($f['stored']);
        if (!is_file($src . '/' . $name)) {
            continue; // já não existia no plugin antigo
        }
        if (!copy($src . '/' . $name, $dst . '/' . $name)) {
            throw new RuntimeException('Training Hub: não foi possível copiar ' . $f['filename'] . ' para ' . $dst . '.');
        }
        @chmod($dst . '/' . $name, 0640);
        PluginTraininghubTraining::fixOwner($dst . '/' . $name);
    }

    // Os ids são mantidos, para os links entre treinamentos continuarem certos.
    foreach ($DB->request(['FROM' => $oldT]) as $t) {
        $t['content'] = str_replace('/plugins/rzktreinamento/', '/plugins/traininghub/', (string)$t['content']);
        $DB->insert($newT, $t);
    }
    foreach ($files as $f) {
        $DB->insert($newF, $f);
    }
    $new = PluginTraininghubProfile::RIGHT;
    foreach ($DB->request(['FROM' => 'glpi_profilerights', 'WHERE' => ['name' => 'plugin_rzktreinamento']]) as $r) {
        $DB->updateOrInsert(
            'glpi_profilerights',
            ['rights' => $r['rights']],
            ['profiles_id' => $r['profiles_id'], 'name' => $new]
        );
    }
}

function plugin_traininghub_uninstall() {
    global $DB;
    // Os arquivos enviados saem junto: o plugin é o dono deles.
    $dir = GLPI_PLUGIN_DOC_DIR . '/traininghub';
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') ?: [] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        @rmdir($dir);
    }
    foreach (['glpi_plugin_traininghub_trainings', 'glpi_plugin_traininghub_files'] as $t) {
        if ($DB->tableExists($t)) {
            $DB->doQuery("DROP TABLE `$t`");
        }
    }
    ProfileRight::deleteProfileRights([PluginTraininghubProfile::RIGHT]);
    unset($_SESSION['glpimenu']);
    return true;
}

/** Título do setor no menu lateral e a ordem: logo antes de "Configurar". */
function plugin_traininghub_redefine_menus($menu) {
    if (isset($menu['traininghub'])) {
        $menu['traininghub']['title'] = 'Treinamento';
        $menu['traininghub']['icon']  = 'ti ti-school';
        $menu['traininghub']['default'] = '/plugins/traininghub/front/index.php';
    }
    return $menu;
}
