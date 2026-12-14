<?php

declare(strict_types=1);

include('../../../inc/includes.php');

Session::checkRight('config', UPDATE);

global $CFG_GLPI;

$context = 'plugin:modernlabel';
$logoDir = Plugin::getPhpDir('modernlabel') . '/public/img';
$logoFs  = $logoDir . '/logo.png';
$formUrl = $CFG_GLPI['root_doc'] . '/plugins/modernlabel/front/config.form.php';

if (isset($_POST['save_config'])) {
    $width  = max(20, min(210, (int)($_POST['width_mm'] ?? 60)));
    $height = max(15, min(297, (int)($_POST['height_mm'] ?? 30)));
    $header = trim((string)($_POST['header_txt'] ?? 'PATRIMONIO TI'));

    $allowedCodes = ['qr', 'barcode', 'none'];
    $codeType     = in_array($_POST['code_type'] ?? 'qr', $allowedCodes, true) ? (string)$_POST['code_type'] : 'qr';

    if (!empty($_POST['remove_logo'])) {
        if (file_exists($logoFs)) {
            @unlink($logoFs);
        }
    } elseif (!empty($_POST['logo_data']) && preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,(.+)$/i', (string)$_POST['logo_data'], $m)) {
        $bin = base64_decode($m[2], true);
        if ($bin !== false && strlen($bin) <= 1048576) {
            $imgInfo      = @getimagesizefromstring($bin);
            $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
            if ($imgInfo !== false && in_array($imgInfo['mime'] ?? '', $allowedMimes, true)) {
                if (!is_dir($logoDir)) {
                    @mkdir($logoDir, 0755, true);
                }
                if (@file_put_contents($logoFs, $bin) === false) {
                    Session::addMessageAfterRedirect(__('Sem permissao para gravar em public/img/logo.png.', 'modernlabel'), false, ERROR);
                }
            } else {
                Session::addMessageAfterRedirect(__('Arquivo de logotipo invalido ou corrompido.', 'modernlabel'), false, ERROR);
            }
        }
    }

    Config::setConfigurationValues($context, [
        'width_mm'   => (string)$width,
        'height_mm'  => (string)$height,
        'header_txt' => $header,
        'code_type'  => $codeType,
        'show_qr'    => ($codeType !== 'none') ? '1' : '0',
        'show_ser'   => isset($_POST['show_ser']) ? '1' : '0',
        'show_loc'   => isset($_POST['show_loc']) ? '1' : '0',
    ]);

    Session::addMessageAfterRedirect(__('Configuracoes da etiqueta salvas com sucesso.', 'modernlabel'), false, INFO);
    Html::redirect($formUrl);
}

$cfg      = Config::getConfigurationValues($context);
$wVal     = htmlspecialchars((string)($cfg['width_mm'] ?? '60'), ENT_QUOTES, 'UTF-8');
$hVal     = htmlspecialchars((string)($cfg['height_mm'] ?? '30'), ENT_QUOTES, 'UTF-8');
$hdrVal   = htmlspecialchars((string)($cfg['header_txt'] ?? 'PATRIMONIO TI'), ENT_QUOTES, 'UTF-8');
$hasLogo  = file_exists($logoFs);
$logoUrl  = $hasLogo ? ($CFG_GLPI['root_doc'] . '/plugins/modernlabel/public/img/logo.png?v=' . filemtime($logoFs)) : '';
$codeType = (string)($cfg['code_type'] ?? (($cfg['show_qr'] ?? '1') === '1' ? 'qr' : 'none'));
$showSr   = ($cfg['show_ser'] ?? '1') === '1';
$showLc   = ($cfg['show_loc'] ?? '1') === '1';

Html::header(__('Modern Label - Configuracao', 'modernlabel'), $formUrl, 'config', 'plugins');

echo '<div class="container-xl mt-3" style="max-width: 780px;">';
echo '<div class="card shadow-sm">';
echo '<div class="card-header"><h3 class="card-title"><i class="fas fa-tags text-primary me-2"></i>Configuracao de Etiquetas (Modern Label)</h3></div>';
echo '<form method="post" action="' . htmlspecialchars($formUrl, ENT_QUOTES, 'UTF-8') . '">';
echo '<input type="hidden" name="logo_data" id="logo_data" value="">';
echo '<div class="card-body">';

echo '<div class="row g-3 mb-3">';
echo '<div class="col-md-3"><label class="form-label fw-bold">Largura (mm)</label><input type="number" name="width_mm" class="form-control" min="20" max="210" value="' . $wVal . '" required></div>';
echo '<div class="col-md-3"><label class="form-label fw-bold">Altura (mm)</label><input type="number" name="height_mm" class="form-control" min="15" max="297" value="' . $hVal . '" required></div>';
echo '<div class="col-md-6"><label class="form-label fw-bold">Texto do Cabecalho</label><input type="text" name="header_txt" class="form-control" maxlength="50" value="' . $hdrVal . '"></div>';
echo '</div>';

echo '<div class="mb-3">';
echo '<label class="form-label fw-bold">Logotipo da Etiqueta (PNG, JPG ou WebP)</label>';
echo '<input type="file" id="logo_picker" class="form-control" accept="image/png,image/jpeg,image/webp">';
echo '<div id="logo_preview_box" class="mt-2" style="display:none;"><span class="small text-success fw-bold d-block">Nova logo pronta para salvar:</span><img id="logo_preview_img" style="max-height:44px;"></div>';
if ($hasLogo) {
    echo '<div class="mt-2 p-2 border rounded bg-light d-flex align-items-center justify-content-between">';
    echo '<div><span class="small text-muted d-block mb-1">Logo atual salva:</span><img src="' . htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') . '" style="max-height: 44px; width: auto;"></div>';
    echo '<label class="form-check form-check-inline mb-0 text-danger"><input class="form-check-input" type="checkbox" name="remove_logo" value="1"><span class="form-check-label">Remover logo</span></label>';
    echo '</div>';
}
echo '</div>';

echo '<div class="row g-3 mb-3">';
echo '<div class="col-md-5"><label class="form-label fw-bold">Codigo Padrao da Etiqueta</label>';
echo '<select name="code_type" class="form-select">';
echo '<option value="qr"' . ($codeType === 'qr' ? ' selected' : '') . '>QR Code (Link direto para celular)</option>';
echo '<option value="barcode"' . ($codeType === 'barcode' ? ' selected' : '') . '>Codigo de Barras (Code 128 - Leitor USB)</option>';
echo '<option value="none"' . ($codeType === 'none' ? ' selected' : '') . '>Sem codigo</option>';
echo '</select></div>';

echo '<div class="col-md-7"><label class="form-label fw-bold">Campos Adicionais</label><div class="d-flex flex-wrap gap-3 pt-1">';
echo '<label class="form-check"><input class="form-check-input" type="checkbox" name="show_ser" value="1"' . ($showSr ? ' checked' : '') . '><span class="form-check-label">Equipamento / N&ordm; de Serie</span></label>';
echo '<label class="form-check"><input class="form-check-input" type="checkbox" name="show_loc" value="1"' . ($showLc ? ' checked' : '') . '><span class="form-check-label">Localizacao / Entidade</span></label>';
echo '</div></div>';
echo '</div>';

echo '</div>';
echo '<div class="card-footer text-end">';
echo '<button type="submit" name="save_config" value="1" class="btn btn-primary"><i class="fas fa-save me-1"></i> Salvar Configuracoes</button>';
echo '</div>';
Html::closeForm();
echo '</div></div>';

echo '<script>
document.getElementById("logo_picker").addEventListener("change", function(e) {
    var file = e.target.files[0];
    if (!file) return;
    var reader = new FileReader();
    reader.onload = function(ev) {
        var img = new Image();
        img.onload = function() {
            var canvas = document.createElement("canvas");
            var maxH = 120;
            var scale = img.height > maxH ? (maxH / img.height) : 1;
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            var ctx = canvas.getContext("2d");
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            var dataUrl = canvas.toDataURL("image/png");
            document.getElementById("logo_data").value = dataUrl;
            document.getElementById("logo_preview_img").src = dataUrl;
            document.getElementById("logo_preview_box").style.display = "block";
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
});
</script>';

Html::footer();

