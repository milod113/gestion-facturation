<?php use App\Support\DocumentPdf; use App\Support\MontantEnLettres; $total = $factures->sum(fn ($f) => (float) $f->montant_ttc); ?>

<?php $__env->startSection('title', "Bordereau d'envoi n° ".$bordereau->numero); ?>

<?php $__env->startSection('content'); ?>
    <div class="doc-title">Bordereau d'envoi n° <?php echo e($bordereau->numero); ?></div>
    <div class="doc-subtitle">du <?php echo e($bordereau->date_envoi?->format('d/m/Y')); ?> · à l'attention de <?php echo e($bordereau->destinataire); ?></div>

    <p>Nous avons l'honneur de vous transmettre, pour visa, les <?php echo e($factures->count()); ?> dossier(s) d'engagement suivant(s) :</p>

    <table class="data">
        <thead><tr><th style="width: 5%">N°</th><th>Fournisseur</th><th>Facture</th><th>Date</th><th>Imputation</th><th>Montant TTC (DA)</th></tr></thead>
        <tbody>
            <?php $__currentLoopData = $factures; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $facture): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="center"><?php echo e($index + 1); ?></td>
                    <td><?php echo e($facture->fournisseur?->raison_sociale); ?></td>
                    <td class="nowrap"><?php echo e($facture->numero_facture); ?></td>
                    <td class="center nowrap"><?php echo e($facture->date_facture?->format('d/m/Y')); ?></td>
                    <td class="center nowrap"><?php echo e($facture->imputation?->code ?? '—'); ?></td>
                    <td class="num"><?php echo e(DocumentPdf::montant($facture->montant_ttc)); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <tr class="total"><td colspan="5">Total</td><td class="num"><?php echo e(DocumentPdf::montant($total)); ?></td></tr>
        </tbody>
    </table>

    <?php if($settings['document']['montant_en_lettres']): ?>
        <div class="lettres">Arrêté le présent bordereau à la somme de : <?php echo e(MontantEnLettres::dinars($total)); ?>.</div>
    <?php endif; ?>
    <?php if($bordereau->observation): ?>
        <p><strong>Observation :</strong> <?php echo e($bordereau->observation); ?></p>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('pdf.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\gestion-facturation\resources\views/pdf/bordereau.blade.php ENDPATH**/ ?>