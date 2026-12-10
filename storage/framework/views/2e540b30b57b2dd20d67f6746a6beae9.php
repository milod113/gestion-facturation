<?php
    use App\Support\DocumentPdf;
    $lines = array_values(array_filter($settings['header']['lines'], fn ($line) => trim((string) $line) !== ''));
    $size = (int) $settings['page']['font_size'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?php echo $__env->yieldContent('title', $titreDocument); ?></title>
    <style>
        @page { margin: 12mm 12mm 16mm; }
        body { color: #1f232a; font-family: '<?php echo e($settings['page']['font']); ?>', sans-serif; font-size: <?php echo e($size); ?>px; }
        .masthead { width: 100%; border-bottom: 2px solid <?php echo e($colors['accent']); ?>; margin-bottom: 12px; padding-bottom: 8px; }
        .masthead td { vertical-align: middle; }
        .logo { width: 56px; height: 56px; }
        .institution { text-align: center; line-height: 1.5; }
        .institution .line-0 { color: <?php echo e($colors['dark']); ?>; font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .institution .line-1, .institution .line-2 { font-size: 9.5px; font-weight: bold; text-transform: uppercase; }
        .institution .line-3, .institution .line-4 { font-size: 9px; }
        .doc-title { margin: 14px 0 4px; color: <?php echo e($colors['dark']); ?>; text-align: center; font-size: 15px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
        .doc-subtitle { margin: 0 0 14px; color: #585d67; text-align: center; font-size: 9px; }
        table.data { width: 100%; border-collapse: collapse; margin: 6px 0 10px; }
        .data th, .data td { border: 1px solid #9da1a9; padding: 5px 6px; vertical-align: top; }
        .data th { background: <?php echo e($colors['tint']); ?>; color: <?php echo e($colors['dark']); ?>; font-size: <?php echo e($size - 1); ?>px; text-align: center; }
        .data tr { page-break-inside: avoid; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .nowrap { white-space: nowrap; }
        .total td { background: <?php echo e($colors['tint']); ?>; color: <?php echo e($colors['dark']); ?>; font-weight: bold; }
        .box { border: 1px solid <?php echo e($colors['accent']); ?>; padding: 8px 10px; margin: 8px 0; }
        .box-title { color: <?php echo e($colors['dark']); ?>; font-weight: bold; text-transform: uppercase; font-size: <?php echo e($size - 1); ?>px; margin-bottom: 4px; }
        table.kv { width: 100%; border-collapse: collapse; }
        .kv td { padding: 3px 4px; vertical-align: top; }
        .kv .k { color: #585d67; width: 34%; }
        .lettres { margin: 8px 0; padding: 7px 10px; background: <?php echo e($colors['tint']); ?>; border-left: 3px solid <?php echo e($colors['accent']); ?>; font-style: italic; }
        .group-heading { margin: 12px 0 0; padding: 5px 8px; background: <?php echo e($colors['tint']); ?>; color: <?php echo e($colors['dark']); ?>; font-weight: bold; border: 1px solid <?php echo e($colors['accent']); ?>; page-break-after: avoid; }
        .fait { margin-top: 18px; text-align: right; }
        .signatures { width: 100%; margin-top: 12px; page-break-inside: avoid; }
        .signatures td { text-align: center; vertical-align: top; font-weight: bold; padding: 0 8px; }
        .signatures .space { height: 64px; }
        thead { display: table-header-group; }
        .footer { position: fixed; bottom: -10mm; left: 0; right: 0; color: #636871; font-size: 7px; }
        .apercu { position: fixed; top: -8mm; right: 0; color: <?php echo e($colors['accent']); ?>; font-size: 7px; font-weight: bold; }
    </style>
</head>
<body>
    <?php if($apercu): ?>
        <div class="apercu">APERÇU — données d'exemple</div>
    <?php endif; ?>

    <?php if($logo || $lines): ?>
        <table class="masthead">
            <tr>
                <td style="width: 66px"><?php if($logo): ?><img class="logo" src="<?php echo e($logo); ?>" alt="Logo"><?php endif; ?></td>
                <td class="institution">
                    <?php $__currentLoopData = $lines; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="line-<?php echo e($index); ?>"><?php echo e($line); ?></div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </td>
                <td style="width: 66px"></td>
            </tr>
        </table>
    <?php endif; ?>

    <?php echo $__env->yieldContent('content'); ?>

    <?php if(trim($settings['document']['lieu'] ?? '') !== ''): ?>
        <div class="fait">Fait à <?php echo e($settings['document']['lieu']); ?>, le <?php echo e($genereLe->format('d/m/Y')); ?></div>
    <?php endif; ?>

    <?php if($signatures): ?>
        <table class="signatures">
            <tr>
                <?php $__currentLoopData = $signatures; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <td style="width: <?php echo e(round(100 / count($signatures), 2)); ?>%"><?php echo e($label); ?><div class="space"></div></td>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
        </table>
    <?php endif; ?>

    
    <div class="footer"><?php echo e($settings['footer']['text']); ?></div>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\gestion-facturation\resources\views/pdf/layout.blade.php ENDPATH**/ ?>