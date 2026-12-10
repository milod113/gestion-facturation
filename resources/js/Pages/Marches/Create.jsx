import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import MarcheForm from './Form';

export default function Create(props) {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Marchés et bons de commande" title="Nouveau marché ou bon de commande" />}>
            <Head title="Nouveau marché" />
            <MarcheForm {...props} />
        </AuthenticatedLayout>
    );
}
