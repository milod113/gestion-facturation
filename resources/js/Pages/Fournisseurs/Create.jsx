import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FournisseurForm from './Form';

export default function Create() {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Fournisseurs" title="Nouveau fournisseur" />}>
            <Head title="Nouveau fournisseur" />
            <FournisseurForm />
        </AuthenticatedLayout>
    );
}
