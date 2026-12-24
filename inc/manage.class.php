<?php

/** Item "Gerenciar" do setor Treinamento (só para quem pode editar). */
class PluginTraininghubManage extends CommonGLPI {

    public static string $rightname = PluginTraininghubProfile::RIGHT;

    public static function getTypeName($nb = 0) {
        return 'Gerenciar treinamentos';
    }

    public static function getMenuName() {
        return 'Gerenciar treinamentos';
    }

    public static function getIcon() {
        return 'ti ti-school';
    }

    public static function canView(): bool {
        return Session::haveRight(PluginTraininghubProfile::RIGHT, UPDATE);
    }

    public static function getMenuContent() {
        if (!self::canView()) {
            return false;
        }
        return [
            'title' => self::getMenuName(),
            'page'  => '/plugins/traininghub/front/manage.php',
            'icon'  => 'ti ti-pencil',
            'links' => ['add' => '/plugins/traininghub/front/edit.php'],
        ];
    }
}
