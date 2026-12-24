<?php

/** Item "Treinamentos" (catálogo) do setor Treinamento. */
class PluginTraininghubMenu extends CommonGLPI {

    public static string $rightname = PluginTraininghubProfile::RIGHT;

    public static function getTypeName($nb = 0) {
        return 'Treinamentos';
    }

    public static function getMenuName() {
        return 'Treinamentos';
    }

    public static function getIcon() {
        return 'ti ti-school';
    }

    public static function canView(): bool {
        return Session::haveRight(PluginTraininghubProfile::RIGHT, READ);
    }

    public static function getMenuContent() {
        if (!self::canView()) {
            return false;
        }
        return [
            'title' => self::getMenuName(),
            'page'  => '/plugins/traininghub/front/index.php',
            'icon'  => 'ti ti-books',
        ];
    }
}
