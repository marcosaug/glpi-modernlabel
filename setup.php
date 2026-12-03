<?php

declare(strict_types=1);

define('PLUGIN_MODERNLABEL_VERSION', '1.3.0');
define('PLUGIN_MODERNLABEL_MIN_GLPI', '10.0.0');

function plugin_init_modernlabel(): void {
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['modernlabel'] = true;

    if (Session::getLoginUserID()) {
        Plugin::registerClass('PluginModernlabelLabel', [
            'addtabon' => [
                'Ticket',
                'Computer',
                'Monitor',
                'NetworkEquipment',
                'Printer',
                'Peripheral',
                'Phone',
            ]
        ]);

        $PLUGIN_HOOKS['use_massive_action']['modernlabel'] = 1;

        if (Session::haveRight('config', UPDATE)) {
            $PLUGIN_HOOKS['config_page']['modernlabel'] = 'front/config.form.php';
        }
    }
}

function plugin_version_modernlabel(): array {
    return [
        'name'           => __('Modern Label', 'modernlabel'),
        'version'        => PLUGIN_MODERNLABEL_VERSION,
        'author'         => 'Equipe Interna TI',
        'license'        => 'GPLv2+',
        'homepage'       => '',
        'requirements'   => [
            'glpi' => [
                'min' => PLUGIN_MODERNLABEL_MIN_GLPI,
            ]
        ]
    ];
}

function plugin_modernlabel_check_prerequisites(): bool {
    return true;
}

function plugin_modernlabel_check_config(): bool {
    return true;
}

