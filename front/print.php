<?php

declare(strict_types=1);

include('../../../inc/includes.php');

Session::checkLoginUser();

$allowedTypes = [
    'Ticket',
    'Computer',
    'Monitor',
    'NetworkEquipment',
    'Printer',
    'Peripheral',
    'Phone',
];

$itemtype = (string)($_GET['itemtype'] ?? '');
if (!in_array($itemtype, $allowedTypes, true) || !class_exists($itemtype)) {
    Html::displayErrorAndDie(__('Tipo de item invalido para etiqueta.', 'modernlabel'));
}

$rawIds = [];
if (isset($_GET['ids'])) {
    foreach (explode(',', (string)$_GET['ids']) as $part) {
        $val = (int)trim($part);
        if ($val > 0) {
            $rawIds[] = $val;
        }
    }
} elseif (isset($_GET['id'])) {
    $val = (int)$_GET['id'];
    if ($val > 0) {
        $rawIds[] = $val;
    }
}

$rawIds = array_slice(array_values(array_unique($rawIds)), 0, 100);
if (empty($rawIds)) {
    Html::displayErrorAndDie(__('Nenhum ID valido informado.', 'modernlabel'));
}

$validIds = [];
foreach ($rawIds as $id) {
    $item = new $itemtype();
    if ($item->getFromDB($id) && $item->can($id, READ)) {
        $validIds[] = $id;
    }
}

if (empty($validIds)) {
    Html::displayRightError();
}

PluginModernlabelLabel::renderLabelPage($itemtype, $validIds);

