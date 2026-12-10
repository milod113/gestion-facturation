import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FactureForm from './Form';

export default function Create(props) {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Factures" title="Nouvelle facture" description="La facture démarre à l'étape « Reçue »." />}>
            <Head title="Nouvelle facture" />
            <FactureForm {...props} />
        </AuthenticatedLayout>
    );
}
