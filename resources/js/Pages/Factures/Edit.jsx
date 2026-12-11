import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import FactureForm from './Form';

export default function Edit(props) {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Factures" title={`Modifier la facture ${props.facture.numero_facture}`} description="Modifiable tant qu'elle n'est pas transmise aux finances, ou après un retour." />}>
            <Head title={`Modifier ${props.facture.numero_facture}`} />
            <FactureForm {...props} editing />
        </AuthenticatedLayout>
    );
}
