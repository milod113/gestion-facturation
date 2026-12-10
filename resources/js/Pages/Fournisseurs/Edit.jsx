import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FournisseurForm from './Form';

export default function Edit({ fournisseur }) {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Fournisseurs" title={`Modifier ${fournisseur.raison_sociale}`} />}>
            <Head title={`Modifier ${fournisseur.raison_sociale}`} />
            <FournisseurForm fournisseur={fournisseur} />
        </AuthenticatedLayout>
    );
}
