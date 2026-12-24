<?php

/**
 * Treinamento — central de treinamentos e passo a passo das ferramentas do GLPI.
 *
 * @author  Diego Barros
 * @license GPLv3+
 */

define('PLUGIN_TRAININGHUB_VERSION', '1.1.0');
define('PLUGIN_TRAININGHUB_MIN_GLPI', '11.0.0');
define('PLUGIN_TRAININGHUB_MAX_GLPI', '12.0.99');

function plugin_version_traininghub() {
    return [
        'name'         => 'Training Hub',
        'version'      => PLUGIN_TRAININGHUB_VERSION,
        'author'       => 'Diego Barros',
        'license'      => 'GPLv3+',
        'homepage'     => 'https://github.com/diego39l/traininghub',
        'requirements' => [
            'glpi' => ['min' => PLUGIN_TRAININGHUB_MIN_GLPI, 'max' => PLUGIN_TRAININGHUB_MAX_GLPI],
            'php'  => ['min' => '8.2'],
        ],
    ];
}

function plugin_traininghub_check_prerequisites() {
    return true;
}

function plugin_traininghub_check_config($verbose = false) {
    return true;
}

function plugin_init_traininghub() {
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['traininghub'] = true;

    if (!Plugin::isPluginActive('traininghub')) {
        return;
    }

    Plugin::registerClass('PluginTraininghubProfile', ['addtabon' => ['Profile']]);

    if (Session::getLoginUserID()) {
        plugin_traininghub_refresh_session();
        // Setor próprio no menu lateral: "Treinamento".
        $PLUGIN_HOOKS['menu_toadd']['traininghub'] = [
            'traininghub' => ['PluginTraininghubMenu', 'PluginTraininghubManage'],
        ];
        $PLUGIN_HOOKS['redefine_menus']['traininghub'] = 'plugin_traininghub_redefine_menus';
    }
}

/** Garante o direito na sessão logo após instalar e força o menu a ser refeito. */
function plugin_traininghub_refresh_session(): void {
    global $DB;
    $right = PluginTraininghubProfile::RIGHT;
    if (isset($_SESSION['glpiactiveprofile']['id']) && !isset($_SESSION['glpiactiveprofile'][$right])) {
        $row = $DB->request([
            'SELECT' => ['rights'],
            'FROM'   => 'glpi_profilerights',
            'WHERE'  => ['profiles_id' => $_SESSION['glpiactiveprofile']['id'], 'name' => $right],
        ])->current();
        $_SESSION['glpiactiveprofile'][$right] = (int)($row['rights'] ?? 0);
        unset($_SESSION['glpimenu']);
    }
    if (
        isset($_SESSION['glpimenu'])
        && !isset($_SESSION['glpimenu']['traininghub'])
        && ((int)($_SESSION['glpiactiveprofile'][$right] ?? 0) & READ)
    ) {
        unset($_SESSION['glpimenu']);
    }
}
