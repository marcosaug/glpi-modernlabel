<?php

declare(strict_types=1);

function plugin_modernlabel_install(): bool {
    $current = Config::getConfigurationValues('plugin:modernlabel');
    $defaults = [
        'width_mm'   => '60',
        'height_mm'  => '30',
        'header_txt' => 'PATRIMONIO TI',
        'code_type'  => 'qr',
        'show_qr'    => '1',
        'show_ser'   => '1',
        'show_loc'   => '1',
    ];

    $toSet = [];
    foreach ($defaults as $k => $v) {
        if (!isset($current[$k])) {
            $toSet[$k] = $v;
        }
    }
    if (!empty($toSet)) {
        Config::setConfigurationValues('plugin:modernlabel', $toSet);
    }

    return true;
}

function plugin_modernlabel_uninstall(): bool {
    global $DB;
    $DB->delete('glpi_configs', ['context' => 'plugin:modernlabel']);
    return true;
}

