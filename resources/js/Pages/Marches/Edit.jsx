import PageHeader from '@/Components/PageHeader';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import MarcheForm from './Form';

export default function Edit(props) {
    return (
        <AuthenticatedLayout header={<PageHeader eyebrow="Marchés et bons de commande" title={`Modifier ${props.types[props.marche.type]} ${props.marche.numero}`} />}>
            <Head title={`Modifier ${props.marche.numero}`} />
            <MarcheForm {...props} />
        </AuthenticatedLayout>
    );
}
