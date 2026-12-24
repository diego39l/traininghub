<?php

class PluginTraininghubProfile extends Profile {

    public static string $rightname = 'profile';
    public const RIGHT = 'plugin_traininghub';

    public static function getPluginRights(): array {
        return [[
            'rights' => [READ => 'Ver os treinamentos', UPDATE => 'Criar e editar treinamentos e arquivos'],
            'label'  => 'Treinamento',
            'field'  => self::RIGHT,
        ]];
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item instanceof Profile && $item->fields['interface'] === 'central') {
            return self::createTabEntry('Treinamento', 0, $item::getType(), 'ti ti-school');
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if (!$item instanceof Profile) {
            return false;
        }
        $canedit = Session::haveRightsOr('profile', [CREATE, UPDATE, PURGE]);
        $profile = new Profile();
        $profile->getFromDB($item->getID());
        echo "<div class='firstbloc'>";
        if ($canedit) {
            echo "<form method='post' action='" . $profile->getFormURL() . "'>";
        }
        $profile->displayRightsChoiceMatrix(self::getPluginRights(), [
            'canedit'       => $canedit,
            'default_class' => 'tab_bg_2',
            'title'         => 'Treinamento',
        ]);
        if ($canedit) {
            echo "<div class='center'>";
            echo Html::hidden('id', ['value' => $item->getID()]);
            echo Html::submit(_sx('button', 'Save'), ['name' => 'update']);
            echo "</div>";
            Html::closeForm();
        }
        echo "</div>";
        return true;
    }

    /** Leitura para todos os perfis da interface padrão; edição para quem administra a configuração. */
    public static function grantDefaults(): void {
        global $DB;
        $exists = (int)$DB->request([
            'COUNT' => 'cpt',
            'FROM'  => 'glpi_profilerights',
            'WHERE' => ['name' => self::RIGHT],
        ])->current()['cpt'];
        if ($exists === 0) {
            ProfileRight::addProfileRights([self::RIGHT]);
        } else {
            // Já configurado: só completa os perfis novos, sem mudar o que o administrador definiu.
            foreach ($DB->request(['FROM' => 'glpi_profiles']) as $p) {
                $has = (int)$DB->request([
                    'COUNT' => 'cpt',
                    'FROM'  => 'glpi_profilerights',
                    'WHERE' => ['name' => self::RIGHT, 'profiles_id' => $p['id']],
                ])->current()['cpt'];
                if ($has === 0) {
                    $DB->insert('glpi_profilerights', ['profiles_id' => $p['id'], 'name' => self::RIGHT, 'rights' => 0]);
                }
            }
            self::refreshSession();
            return;
        }
        foreach ($DB->request(['FROM' => 'glpi_profiles', 'WHERE' => ['interface' => 'central']]) as $p) {
            $rights = ProfileRight::getProfileRights($p['id'], ['config', self::RIGHT]);
            if ((int)($rights[self::RIGHT] ?? 0) !== 0) {
                continue; // já configurado: não sobrescreve
            }
            $val = READ;
            if (((int)($rights['config'] ?? 0) & UPDATE) === UPDATE) {
                $val |= UPDATE;
            }
            ProfileRight::updateProfileRights($p['id'], [self::RIGHT => $val]);
        }
        self::refreshSession();
    }

    private static function refreshSession(): void {
        if (isset($_SESSION['glpiactiveprofile']['id'])) {
            $r = ProfileRight::getProfileRights($_SESSION['glpiactiveprofile']['id'], [self::RIGHT]);
            $_SESSION['glpiactiveprofile'][self::RIGHT] = (int)($r[self::RIGHT] ?? 0);
        }
    }
}
