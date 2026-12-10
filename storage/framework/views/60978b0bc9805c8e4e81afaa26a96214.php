<?php use App\Support\DocumentPdf; use App\Support\MontantEnLettres; $total = $groupes->sum('total'); ?>

<?php $__env->startSection('title', $titre); ?>

<?php $__env->startSection('content'); ?>
    <div class="doc-title"><?php echo e($titre); ?></div>
    <div class="doc-subtitle"><?php echo e($sousTitre); ?> · <?php echo e($nombre); ?> facture(s)</div>

    <?php $__empty_1 = true; $__currentLoopData = $groupes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupe): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="group-heading"><?php echo e($groupe['libelle']); ?> — <?php echo e($groupe['factures']->count()); ?> facture(s)</div>
        <table class="data">
            <thead><tr><th>Facture</th><th>Date</th><th>Service</th><th>Imputation</th><th>Étape</th><th>Mandat</th><th>HT</th><th>TVA</th><th>TTC</th></tr></thead>
            <tbody>
                <?php $__currentLoopData = $groupe['factures']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $facture): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td class="nowrap"><?php echo e($facture->numero_facture); ?></td>
                        <td class="center nowrap"><?php echo e($facture->date_facture?->format('d/m/Y')); ?></td>
                        <td class="center"><?php echo e($facture->service?->code ?? '—'); ?></td>
                        <td class="center nowrap"><?php echo e($facture->imputation?->code ?? '—'); ?></td>
                        <td><?php echo e($facture->statut->label()); ?></td>
                        <td class="nowrap"><?php echo e($facture->n_mandat ? $facture->n_mandat.' du '.$facture->date_mandat?->format('d/m/Y') : '—'); ?></td>
                        <td class="num"><?php echo e(DocumentPdf::montant($facture->montant_ht)); ?></td>
                        <td class="num"><?php echo e(DocumentPdf::montant($facture->montant_tva)); ?></td>
                        <td class="num"><?php echo e(DocumentPdf::montant($facture->montant_ttc)); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <tr class="total"><td colspan="8">Sous-total</td><td class="num"><?php echo e(DocumentPdf::montant($groupe['total'])); ?></td></tr>
            </tbody>
        </table>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p style="text-align: center">Aucune facture ne correspond aux critères.</p>
    <?php endif; ?>

    <?php if($groupes->count() > 1): ?>
        <table class="data"><tr class="total"><td>Total général</td><td class="num" style="width: 22%"><?php echo e(DocumentPdf::montant($total)); ?> DA</td></tr></table>
    <?php endif; ?>
    <?php if($settings['document']['montant_en_lettres'] && $nombre > 0): ?>
        <div class="lettres">Arrêté le présent état à la somme de : <?php echo e(MontantEnLettres::dinars($total)); ?>.</div>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('pdf.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\gestion-facturation\resources\views/pdf/releve.blade.php ENDPATH**/ ?>