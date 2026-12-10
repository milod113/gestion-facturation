<?php use App\Support\DocumentPdf; use App\Support\MontantEnLettres; ?>

<?php $__env->startSection('title', "Fiche d'engagement — facture ".$facture->numero_facture); ?>

<?php $__env->startSection('content'); ?>
    <div class="doc-title">Fiche d'engagement de dépense</div>
    <div class="doc-subtitle">Exercice <?php echo e($facture->exercice?->annee); ?> · Facture n° <?php echo e($facture->numero_facture); ?></div>

    <div class="box">
        <div class="box-title">Fournisseur</div>
        <table class="kv">
            <tr><td class="k">Raison sociale</td><td><strong><?php echo e($facture->fournisseur?->raison_sociale); ?></strong> (<?php echo e($facture->fournisseur?->code); ?>)</td></tr>
            <tr><td class="k">Adresse</td><td><?php echo e($facture->fournisseur?->adresse ?: '—'); ?></td></tr>
            <tr><td class="k">NIF · RC</td><td><?php echo e($facture->fournisseur?->nif ?: '—'); ?> · <?php echo e($facture->fournisseur?->rc ?: '—'); ?></td></tr>
            <tr><td class="k">RIB</td><td><?php echo e($facture->fournisseur?->rib ?: '—'); ?> <?php echo e($facture->fournisseur?->banque ? '('.$facture->fournisseur->banque.')' : ''); ?></td></tr>
        </table>
    </div>

    <div class="box">
        <div class="box-title">Facture</div>
        <table class="kv">
            <tr><td class="k">Numéro et date</td><td><?php echo e($facture->numero_facture); ?> du <?php echo e($facture->date_facture?->format('d/m/Y')); ?></td></tr>
            <tr><td class="k">Reçue le</td><td><?php echo e($facture->date_reception?->format('d/m/Y')); ?></td></tr>
            <tr><td class="k">Service destinataire</td><td><?php echo e($facture->service?->nom ?: '—'); ?></td></tr>
            <?php if($facture->marche): ?>
                <tr><td class="k">Rattachée à</td><td><?php echo e($facture->marche->auditLabel()); ?> — <?php echo e($facture->marche->objet); ?></td></tr>
            <?php endif; ?>
            <tr><td class="k">N° de bon · N° de journal</td><td><?php echo e($facture->n_bon ?: '—'); ?> · <?php echo e($facture->n_journal ?: '—'); ?></td></tr>
            <tr><td class="k">Montant HT · TVA</td><td><?php echo e(DocumentPdf::montant($facture->montant_ht)); ?> DA · <?php echo e(DocumentPdf::montant($facture->montant_tva)); ?> DA</td></tr>
            <tr><td class="k">Montant TTC</td><td><strong><?php echo e(DocumentPdf::montant($facture->montant_ttc)); ?> DA</strong></td></tr>
        </table>
    </div>

    <?php if($settings['document']['montant_en_lettres']): ?>
        <div class="lettres">Arrêtée la présente fiche à la somme de : <?php echo e(MontantEnLettres::dinars($facture->montant_ttc)); ?>.</div>
    <?php endif; ?>

    <div class="box">
        <div class="box-title">Situation du crédit — imputation <?php echo e($facture->imputation?->code ?? 'non renseignée'); ?></div>
        <?php if($facture->imputation): ?>
            <div style="margin-bottom: 4px"><?php echo e($facture->imputation->libelle); ?></div>
        <?php endif; ?>
        <table class="data">
            <thead><tr><th>Crédit ouvert</th><th>Engagements antérieurs</th><th>Présent engagement</th><th>Disponible après engagement</th></tr></thead>
            <tbody><tr>
                <td class="num"><?php echo e($budget ? DocumentPdf::montant($budget['ouvert']) : '—'); ?></td>
                <td class="num"><?php echo e($budget ? DocumentPdf::montant($budget['anterieur']) : '—'); ?></td>
                <td class="num"><strong><?php echo e(DocumentPdf::montant($facture->montant_ttc)); ?></strong></td>
                <td class="num"><?php echo e($budget ? DocumentPdf::montant($budget['disponible']) : '—'); ?></td>
            </tr></tbody>
        </table>
        <?php if (! ($budget)): ?>
            <div>Aucun crédit n'est ouvert sur cette imputation pour l'exercice.</div>
        <?php endif; ?>
    </div>

    <?php if($facture->lignes->isNotEmpty()): ?>
        <table class="data">
            <thead><tr><th style="width: 46%">Désignation</th><th>Qté</th><th>Prix unitaire</th><th>TVA</th><th>Montant HT</th></tr></thead>
            <tbody>
                <?php $__currentLoopData = $facture->lignes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ligne): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($ligne->designation); ?></td>
                        <td class="num"><?php echo e(rtrim(rtrim(number_format((float) $ligne->quantite, 3, ',', ' '), '0'), ',')); ?></td>
                        <td class="num"><?php echo e(DocumentPdf::montant($ligne->prix_unitaire)); ?></td>
                        <td class="center"><?php echo e(rtrim(rtrim(number_format((float) $ligne->taux_tva, 2, ',', ''), '0'), ',')); ?> %</td>
                        <td class="num"><?php echo e(DocumentPdf::montant($ligne->montantHt())); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('pdf.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\gestion-facturation\resources\views/pdf/engagement.blade.php ENDPATH**/ ?>