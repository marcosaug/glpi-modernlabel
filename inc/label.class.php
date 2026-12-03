<?php

declare(strict_types=1);

if (!defined('GLPI_ROOT')) {
    die('Acesso direto nao permitido.');
}

class PluginModernlabelLabel extends CommonGLPI {

    private static function getSupportedTypes(): array {
        return [
            'Ticket',
            'Computer',
            'Monitor',
            'NetworkEquipment',
            'Printer',
            'Peripheral',
            'Phone',
        ];
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if (in_array(get_class($item), self::getSupportedTypes(), true) && !$item->isNewItem()) {
            return self::createTabEntry(__('Etiqueta Moderna', 'modernlabel'), 0, null, 'fas fa-qrcode');
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        global $CFG_GLPI;

        $itemtype = get_class($item);
        $id       = (int)$item->getID();
        if ($id <= 0 || !$item->can($id, READ)) {
            return false;
        }

        $isTicket = ($itemtype === 'Ticket');
        $printUrl = htmlspecialchars(
            $CFG_GLPI['root_doc'] . '/plugins/modernlabel/front/print.php?itemtype=' . urlencode($itemtype) . '&id=' . $id,
            ENT_QUOTES,
            'UTF-8'
        );

        echo '<div class="card my-3 shadow-sm"><div class="card-body text-center py-4">';
        echo '<h4 class="mb-2"><i class="fas fa-tag text-primary me-2"></i>'
            . ($isTicket ? 'Etiqueta de Identificacao do Chamado #' . $id : 'Etiqueta de Patrimonio do Equipamento')
            . '</h4>';
        echo '<p class="text-muted small mb-3">'
            . ($isTicket
                ? 'Gera etiqueta adesiva/termica compacta com QR Code ou Codigo de Barras para este chamado.'
                : 'Gera etiqueta termica/adesiva compacta com QR Code ou Codigo de Barras para este equipamento.')
            . '</p>';
        echo '<a href="' . $printUrl . '" target="_blank" class="btn btn-primary btn-lg">';
        echo '<i class="fas fa-print me-2"></i> Abrir Visualizacao e Imprimir Etiqueta';
        echo '</a>';
        echo '</div></div>';

        return true;
    }

    public static function getSpecificMassiveActions($checkitem = null): array {
        $actions = [];
        if ($checkitem !== null && in_array(get_class($checkitem), self::getSupportedTypes(), true)) {
            $actions['PluginModernlabelLabel' . MassiveAction::CLASS_ACTION_SEPARATOR . 'print_labels'] =
                '<i class="fas fa-qrcode me-1"></i> ' . __('Imprimir Etiquetas (Modern Label)', 'modernlabel');
        }
        return $actions;
    }

    public static function showMassiveActionsSubForm(MassiveAction $ma): bool {
        if ($ma->getAction() === 'print_labels') {
            echo '<p class="mb-2">' . __('Clique em Executar para abrir a tela de impressao em lote das etiquetas selecionadas.', 'modernlabel') . '</p>';
            echo Html::submit(_x('button', 'Execute'), ['name' => 'massiveaction', 'class' => 'btn btn-primary']);
            return true;
        }
        return false;
    }

    public static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids): void {
        global $CFG_GLPI;

        if ($ma->getAction() === 'print_labels') {
            $itemtype = get_class($item);
            $validIds = [];
            foreach ($ids as $id) {
                $intId = (int)$id;
                if ($intId > 0 && $item->can($intId, READ)) {
                    $validIds[] = $intId;
                    $ma->itemDone($itemtype, $intId, MassiveAction::ACTION_OK);
                } else {
                    $ma->itemDone($itemtype, $intId, MassiveAction::ACTION_KO);
                }
            }

            if (!empty($validIds)) {
                $url = $CFG_GLPI['root_doc'] . '/plugins/modernlabel/front/print.php?itemtype='
                    . urlencode($itemtype) . '&ids=' . implode(',', $validIds);
                $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                $ma->addMessage(
                    '<a href="' . $safeUrl . '" target="_blank" class="btn btn-primary btn-sm mt-1">'
                    . '<i class="fas fa-print me-1"></i> Abrir ' . count($validIds) . ' Etiqueta(s) para Impressao'
                    . '</a>'
                );
            }
        }
    }

    public static function renderLabelPage(string $itemtype, array $ids): void {
        global $DB, $CFG_GLPI;

        $cfg      = Config::getConfigurationValues('plugin:modernlabel');
        $widthMm  = max(20, min(210, (int)($cfg['width_mm'] ?? 80)));
        $heightMm = max(15, min(297, (int)($cfg['height_mm'] ?? 50)));
        $hdrText  = trim((string)($cfg['header_txt'] ?? 'PATRIMONIO TI'));
        $codeType = (string)($cfg['code_type'] ?? (($cfg['show_qr'] ?? '1') === '1' ? 'qr' : 'none'));
        $showSer  = ($cfg['show_ser'] ?? '1') === '1';
        $showLoc  = ($cfg['show_loc'] ?? '1') === '1';

        $isTicket = ($itemtype === 'Ticket');
        $typeName = $isTicket ? 'Chamado / OS' : $itemtype::getTypeName(1);

        $baseHost = rtrim((string)($CFG_GLPI['url_base'] ?? ''), '/');
        if ($baseHost === '') {
            $scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $baseHost = $scheme . '://' . $host . $CFG_GLPI['root_doc'];
        }

        $labels = [];
        foreach ($ids as $id) {
            $item = new $itemtype();
            if (!$item->getFromDB((int)$id)) {
                continue;
            }

            $fields     = $item->fields;
            $assetName  = trim((string)($fields['name'] ?? ('#' . $id)));
            $patrimonio = trim((string)($fields['otherserial'] ?? ''));
            $serial     = trim((string)($fields['serial'] ?? ''));
            $linkedStr  = '';
            $dateFooter = date('d/m/Y');

            if ($isTicket) {
                $patrimonio = 'CHAMADO #' . $id;
                if (!empty($fields['date'])) {
                    $dateFooter = date('d/m/Y H:i', strtotime((string)$fields['date']));
                }
                if ($DB->tableExists('glpi_items_tickets')) {
                    $itList = [];
                    $itRes  = $DB->request([
                        'SELECT' => ['itemtype', 'items_id'],
                        'FROM'   => 'glpi_items_tickets',
                        'WHERE'  => ['tickets_id' => (int)$id],
                        'LIMIT'  => 2
                    ]);
                    foreach ($itRes as $row) {
                        $subType = (string)$row['itemtype'];
                        $subId   = (int)$row['items_id'];
                        if (class_exists($subType) && $subId > 0) {
                            $subObj = new $subType();
                            if ($subObj->getFromDB($subId)) {
                                $sName = trim((string)($subObj->fields['name'] ?? ''));
                                $sPat  = trim((string)($subObj->fields['otherserial'] ?? ''));
                                $itList[] = $sPat !== '' ? "{$sName} ({$sPat})" : $sName;
                            }
                        }
                    }
                    if (!empty($itList)) {
                        $linkedStr = implode(', ', $itList);
                    }
                }
            }

            $entityName = '';
            if (!empty($fields['entities_id'])) {
                $ent = new Entity();
                if ($ent->getFromDB((int)$fields['entities_id'])) {
                    $entityName = (string)($ent->fields['completename'] ?? ($ent->fields['name'] ?? ''));
                }
            }

            $locationName = '';
            if (!empty($fields['locations_id'])) {
                $loc = new Location();
                if ($loc->getFromDB((int)$fields['locations_id'])) {
                    $locationName = (string)($loc->fields['completename'] ?? ($loc->fields['name'] ?? ''));
                }
            }

            $locDisplay = $locationName !== '' ? $locationName : $entityName;
            if ($locDisplay === '') {
                $locDisplay = 'TI / Geral';
            }

            $assetUrl    = $baseHost . $itemtype::getFormURLWithID((int)$id, false);
            $barcodeData = $isTicket ? (string)$id : ($patrimonio !== '' ? $patrimonio : (string)$id);

            $labels[] = [
                'id'          => (int)$id,
                'patrimonio'  => $patrimonio !== '' ? $patrimonio : ('ID-' . $id),
                'name'        => $assetName,
                'serial'      => $serial !== '' ? $serial : '-',
                'linked_item' => $linkedStr,
                'location'    => $locDisplay,
                'date'        => $dateFooter,
                'qr_svg'      => self::generateOfflineQrSvg($assetUrl),
                'bar_svg'     => self::generateOfflineBarcodeSvg($barcodeData),
            ];
        }

        if (empty($labels)) {
            Html::displayNotFoundError();
        }
        $safeHdr  = htmlspecialchars($hdrText, ENT_QUOTES, 'UTF-8');
        $safeType = htmlspecialchars($typeName, ENT_QUOTES, 'UTF-8');

        $logoFs   = Plugin::getPhpDir('modernlabel') . '/public/img/logo.png';
        $safeLogo = file_exists($logoFs)
            ? htmlspecialchars($CFG_GLPI['root_doc'] . '/plugins/modernlabel/public/img/logo.png?v=' . filemtime($logoFs), ENT_QUOTES, 'UTF-8')
            : '';

        $initialSizeCls = '';
        if ($widthMm <= 52 || $heightMm <= 32) {
            $initialSizeCls = ' size-sm';
        } elseif ($widthMm <= 65 || $heightMm <= 42) {
            $initialSizeCls = ' size-md';
        }

        $initialModeCls = '';
        if ($codeType === 'barcode') {
            $initialModeCls = ' mode-barcode';
        } elseif ($codeType === 'none') {
            $initialModeCls = ' mode-none';
        }

        header('Content-Type: text/html; charset=utf-8');
        ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Etiqueta(s) - <?php echo $safeType; ?></title>
    <style id="dynamic-page-style">
        @media print {
            @page {
                size: <?php echo $widthMm; ?>mm <?php echo $heightMm; ?>mm;
                margin: 0;
            }
        }
    </style>
    <style>
        :root {
            --lbl-w: <?php echo $widthMm; ?>mm;
            --lbl-h: <?php echo $heightMm; ?>mm;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #eef2f6;
            color: #000;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: #172554;
            color: #fff;
            padding: 10px 20px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }
        .toolbar-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
        }
        .toolbar input[type="number"], .toolbar select {
            padding: 4px 8px;
            border-radius: 4px;
            border: 1px solid #93c5fd;
            font-weight: 700;
            font-size: 12.5px;
        }
        .toolbar input[type="number"] {
            width: 60px;
            text-align: center;
        }
        .btn {
            border: none;
            border-radius: 6px;
            padding: 7px 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            color: #fff;
        }
        .btn-print { background: #2563eb; }
        .btn-close { background: #475569; }

        .preview-area {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 20px 12px;
        }
        .label-card {
            width: var(--lbl-w);
            height: var(--lbl-h);
            background: #fff;
            border: 1.5px solid #000;
            border-radius: 3px;
            padding: 1.5mm 2.2mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.12);
        }
        .lbl-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1.2px solid #000;
            padding-bottom: 0.9mm;
            margin-bottom: 0.9mm;
            gap: 1.5mm;
        }
        .lbl-logo {
            max-height: 4.8mm;
            max-width: 16mm;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
        }
        .lbl-hdr-text {
            font-size: 7.5pt;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.2px;
            line-height: 1.05;
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lbl-id-pill {
            font-size: 7pt;
            font-weight: 800;
            border: 1px solid #000;
            padding: 0.3mm 1.2mm;
            border-radius: 2px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .lbl-body {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex: 1;
            gap: 1.8mm;
            overflow: hidden;
        }
        .lbl-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0.7mm;
            overflow: hidden;
        }
        .lbl-pat {
            font-size: 10pt;
            font-weight: 900;
            line-height: 1.05;
            word-break: break-all;
        }
        .lbl-name {
            font-size: 7.5pt;
            font-weight: 700;
            line-height: 1.1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lbl-loc {
            font-size: 7pt;
            line-height: 1.15;
            color: #000;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }
        .lbl-meta {
            font-size: 6.6pt;
            line-height: 1.1;
            color: #111;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .lbl-qr {
            width: 17mm;
            height: 17mm;
            padding: 0.5mm;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .lbl-qr svg {
            width: 100%;
            height: 100%;
            display: block;
        }
        .lbl-barcode {
            margin-top: 0.5mm;
            height: 6mm;
            width: 100%;
            display: none;
            align-items: center;
            justify-content: flex-start;
        }
        .lbl-barcode svg {
            height: 100%;
            max-width: 100%;
            display: block;
        }
        .mode-barcode .lbl-qr { display: none !important; }
        .mode-barcode .lbl-barcode { display: flex !important; }
        .mode-none .lbl-qr, .mode-none .lbl-barcode { display: none !important; }

        .lbl-footer {
            border-top: 1px solid #000;
            padding-top: 0.6mm;
            margin-top: 0.6mm;
            font-size: 6.2pt;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            white-space: nowrap;
            overflow: hidden;
        }

        /* Escala automatica para etiquetas medias (60x40mm) */
        .size-md .label-card { padding: 1.2mm 1.8mm; }
        .size-md .lbl-logo { max-height: 3.8mm; max-width: 13mm; }
        .size-md .lbl-hdr-text { font-size: 6.5pt; }
        .size-md .lbl-id-pill { font-size: 6pt; padding: 0.2mm 1mm; }
        .size-md .lbl-pat { font-size: 8.5pt; }
        .size-md .lbl-name { font-size: 6.8pt; }
        .size-md .lbl-loc, .size-md .lbl-meta { font-size: 6pt; }
        .size-md .lbl-qr { width: 13.5mm; height: 13.5mm; }
        .size-md .lbl-footer { font-size: 5.5pt; }

        /* Escala automatica para etiquetas pequenas (50x30mm) */
        .size-sm .label-card { padding: 1mm 1.4mm; }
        .size-sm .lbl-header { padding-bottom: 0.5mm; margin-bottom: 0.5mm; }
        .size-sm .lbl-logo { max-height: 3mm; max-width: 10mm; }
        .size-sm .lbl-hdr-text { font-size: 5.5pt; }
        .size-sm .lbl-id-pill { font-size: 5.2pt; padding: 0.1mm 0.8mm; }
        .size-sm .lbl-pat { font-size: 7.2pt; }
        .size-sm .lbl-name { font-size: 6pt; }
        .size-sm .lbl-loc { font-size: 5.4pt; -webkit-line-clamp: 1; }
        .size-sm .lbl-meta { display: none; }
        .size-sm .lbl-qr { width: 10.5mm; height: 10.5mm; padding: 0.2mm; }
        .size-sm .lbl-barcode { height: 4.5mm; }
        .size-sm .lbl-footer { font-size: 5pt; padding-top: 0.4mm; margin-top: 0.4mm; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .preview-area { padding: 0; gap: 0; display: block; }
            .label-card {
                border: none;
                border-radius: 0;
                box-shadow: none;
                page-break-after: always;
                break-after: page;
            }
            .label-card:last-child {
                page-break-after: auto;
                break-after: auto;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="toolbar-controls">
            <label for="size-preset"><strong>Tamanho:</strong></label>
            <select id="size-preset">
                <option value="<?php echo "{$widthMm}x{$heightMm}"; ?>" selected>Padrao (<?php echo "{$widthMm}x{$heightMm}mm"; ?>)</option>
                <option value="80x50">80x50mm (Gabinete / Chamado)</option>
                <option value="60x40">60x40mm (Monitor / Impressora)</option>
                <option value="50x30">50x30mm (Fontes / Perifericos)</option>
            </select>

            <label for="code-mode"><strong>Codigo:</strong></label>
            <select id="code-mode">
                <option value="qr" <?php echo $codeType === 'qr' ? 'selected' : ''; ?>>QR Code (Celular)</option>
                <option value="barcode" <?php echo $codeType === 'barcode' ? 'selected' : ''; ?>>Cod. Barras (Leitor USB)</option>
                <option value="none" <?php echo $codeType === 'none' ? 'selected' : ''; ?>>Sem codigo</option>
            </select>

            <label for="copy-count"><strong>Copias por item:</strong></label>
            <input type="number" id="copy-count" min="1" max="50" value="1">
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-print" onclick="window.print()">Imprimir Etiqueta(s)</button>
            <button type="button" class="btn btn-close" onclick="window.close()">Fechar</button>
        </div>
    </div>

    <div class="preview-area<?php echo $initialSizeCls . $initialModeCls; ?>" id="preview-area">
        <div id="base-batch" style="display:contents;">
            <?php foreach ($labels as $lbl) { ?>
                <?php
                $safePat    = htmlspecialchars((string)$lbl['patrimonio'], ENT_QUOTES, 'UTF-8');
                $safeName   = htmlspecialchars((string)$lbl['name'], ENT_QUOTES, 'UTF-8');
                $safeSer    = htmlspecialchars((string)$lbl['serial'], ENT_QUOTES, 'UTF-8');
                $safeLinked = htmlspecialchars((string)$lbl['linked_item'], ENT_QUOTES, 'UTF-8');
                $safeLoc    = htmlspecialchars((string)$lbl['location'], ENT_QUOTES, 'UTF-8');
                $safeDateFt = htmlspecialchars((string)$lbl['date'], ENT_QUOTES, 'UTF-8');
                ?>
                <div class="label-card">
                    <div class="lbl-header">
                        <?php if ($safeLogo !== '') { ?>
                            <img src="<?php echo $safeLogo; ?>" alt="Logo" class="lbl-logo">
                        <?php } ?>
                        <div class="lbl-hdr-text"><?php echo $safeHdr; ?></div>
                        <div class="lbl-id-pill">#<?php echo (int)$lbl['id']; ?></div>
                    </div>

                    <div class="lbl-body">
                        <div class="lbl-info">
                            <div class="lbl-pat"><?php echo $isTicket ? $safePat : ('PAT: ' . $safePat); ?></div>
                            <div class="lbl-name"><?php echo $safeName; ?></div>
                            <?php if ($showSer && !$isTicket) { ?>
                                <div class="lbl-meta"><strong>S/N:</strong> <?php echo $safeSer; ?></div>
                            <?php } ?>
                            <?php if ($showSer && $isTicket && $safeLinked !== '') { ?>
                                <div class="lbl-meta"><strong>Equip.:</strong> <?php echo $safeLinked; ?></div>
                            <?php } ?>
                            <?php if ($showLoc) { ?>
                                <div class="lbl-loc"><strong>Local:</strong> <?php echo $safeLoc; ?></div>
                            <?php } ?>
                            <?php if (!empty($lbl['bar_svg'])) { ?>
                                <div class="lbl-barcode"><?php echo $lbl['bar_svg']; ?></div>
                            <?php } ?>
                        </div>

                        <?php if (!empty($lbl['qr_svg'])) { ?>
                            <div class="lbl-qr"><?php echo $lbl['qr_svg']; ?></div>
                        <?php } ?>
                    </div>

                    <div class="lbl-footer">
                        <span><?php echo $safeType; ?></span>
                        <span><?php echo $safeDateFt; ?></span>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <script>
    (function () {
        var area      = document.getElementById('preview-area');
        var batch     = document.getElementById('base-batch');
        var copyInp   = document.getElementById('copy-count');
        var sizeSel   = document.getElementById('size-preset');
        var codeSel   = document.getElementById('code-mode');
        var pageStyle = document.getElementById('dynamic-page-style');

        if (!area || !batch) return;

        var templateHtml = batch.innerHTML;

        if (copyInp) {
            copyInp.addEventListener('input', function () {
                var qty = parseInt(this.value, 10) || 1;
                if (qty < 1) qty = 1;
                if (qty > 50) qty = 50;

                var html = '';
                for (var i = 0; i < qty; i++) {
                    html += templateHtml;
                }
                batch.innerHTML = html;
            });
        }

        if (sizeSel) {
            sizeSel.addEventListener('change', function () {
                var parts = this.value.split('x');
                if (parts.length === 2) {
                    var w = parseInt(parts[0], 10) || 80;
                    var h = parseInt(parts[1], 10) || 50;
                    document.documentElement.style.setProperty('--lbl-w', w + 'mm');
                    document.documentElement.style.setProperty('--lbl-h', h + 'mm');
                    area.classList.remove('size-sm', 'size-md');
                    if (w <= 52 || h <= 32) {
                        area.classList.add('size-sm');
                    } else if (w <= 65 || h <= 42) {
                        area.classList.add('size-md');
                    }
                    if (pageStyle) {
                        pageStyle.textContent = '@media print { @page { size: ' + w + 'mm ' + h + 'mm; margin: 0; } }';
                    }
                }
            });
        }

        if (codeSel) {
            codeSel.addEventListener('change', function () {
                area.classList.remove('mode-barcode', 'mode-none');
                if (this.value === 'barcode') {
                    area.classList.add('mode-barcode');
                } else if (this.value === 'none') {
                    area.classList.add('mode-none');
                }
            });
        }
    })();
    </script>
</body>
</html>
        <?php
    }
    private static function generateOfflineQrSvg(string $data): string {
        if (!class_exists('TCPDF2DBarcode')) {
            $tcpdfFile = GLPI_ROOT . '/vendor/tecnickcom/tcpdf/tcpdf_barcodes_2d.php';
            if (file_exists($tcpdfFile)) {
                require_once $tcpdfFile;
            }
        }

        if (class_exists('TCPDF2DBarcode')) {
            try {
                $barcode = new TCPDF2DBarcode($data, 'QRCODE,M');
                $svg     = $barcode->getBarcodeSVGcode(3, 3, 'black');
                if (is_string($svg) && strpos($svg, '<svg') !== false) {
                    $svg = preg_replace('/<\?xml.*?\?>\s*/s', '', $svg);
                    $svg = preg_replace('/<!DOCTYPE.*?>\s*/s', '', (string)$svg);
                    $svg = preg_replace_callback(
                        '/<svg\b([^>]*)>/i',
                        static function (array $m): string {
                            $attrs = $m[1];
                            $w = 87;
                            $h = 87;
                            if (preg_match('/\bwidth=["\'](\d+(?:\.\d+)?)/i', $attrs, $wm)) {
                                $w = $wm[1];
                            }
                            if (preg_match('/\bheight=["\'](\d+(?:\.\d+)?)/i', $attrs, $hm)) {
                                $h = $hm[1];
                            }
                            $attrs = preg_replace('/\s*\b(width|height|viewBox)=["\'][^"\']*["\']/i', '', $attrs);
                            return '<svg' . $attrs . ' viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" height="100%" preserveAspectRatio="xMidYMid meet">';
                        },
                        (string)$svg,
                        1
                    );
                    return trim((string)$svg);
                }
            } catch (\Throwable $e) {
                return '';
            }
        }

        return '';
    }

    private static function generateOfflineBarcodeSvg(string $data): string {
        if (!class_exists('TCPDFBarcode')) {
            $tcpdf1d = GLPI_ROOT . '/vendor/tecnickcom/tcpdf/tcpdf_barcodes_1d.php';
            if (file_exists($tcpdf1d)) {
                require_once $tcpdf1d;
            }
        }

        if (class_exists('TCPDFBarcode')) {
            try {
                $barcode = new TCPDFBarcode($data, 'C128');
                $svg     = $barcode->getBarcodeSVGcode(1.4, 24, 'black');
                if (is_string($svg) && strpos($svg, '<svg') !== false) {
                    $svg = preg_replace('/<\?xml.*?\?>\s*/s', '', $svg);
                    $svg = preg_replace('/<!DOCTYPE.*?>\s*/s', '', (string)$svg);
                    $svg = preg_replace_callback(
                        '/<svg\b([^>]*)>/i',
                        static function (array $m): string {
                            $attrs = $m[1];
                            $w = 120;
                            $h = 24;
                            if (preg_match('/\bwidth=["\'](\d+(?:\.\d+)?)/i', $attrs, $wm)) {
                                $w = $wm[1];
                            }
                            if (preg_match('/\bheight=["\'](\d+(?:\.\d+)?)/i', $attrs, $hm)) {
                                $h = $hm[1];
                            }
                            $attrs = preg_replace('/\s*\b(width|height|viewBox)=["\'][^"\']*["\']/i', '', $attrs);
                            return '<svg' . $attrs . ' viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" height="100%" preserveAspectRatio="xMinYMid meet">';
                        },
                        (string)$svg,
                        1
                    );
                    return trim((string)$svg);
                }
            } catch (\Throwable $e) {
                return '';
            }
        }

        return '';
    }
}

