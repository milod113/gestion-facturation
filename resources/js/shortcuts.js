// Single source of truth for keyboard shortcuts: the help page renders this list,
// and Components/KeyboardShortcuts.jsx reads it too, so documentation and behaviour stay in sync.
//
// keys: sequence of steps; each step lists the keys pressed together.
//   [['Ctrl', 'K']]  -> Ctrl + K
//   [['G'], ['D']]   -> G, then D
// available: set to false to list a shortcut as "Bientot" without activating it.
// permission / adminOnly: shortcut is only listed for users who can use it.

export const shortcutGroups = [
    {
        id: 'navigation',
        title: 'Navigation',
        description: 'Tapez G, relachez, puis la lettre de la page a ouvrir.',
        icon: 'compass',
        items: [
            { keys: [['G'], ['D']], label: 'Tableau de bord', route: 'dashboard', permission: 'dashboard.view', available: true },
            { keys: [['G'], ['F']], label: 'Factures', route: 'factures.index', permission: 'factures.view', available: true },
            { keys: [['G'], ['B']], label: "Bordereaux d'envoi", route: 'bordereaux.index', permission: 'bordereaux.view', available: true },
            { keys: [['G'], ['M']], label: 'Marches et bons de commande', route: 'marches.index', permission: 'marches.view', available: true },
            { keys: [['G'], ['R']], label: 'Fournisseurs', route: 'fournisseurs.index', permission: 'fournisseurs.view', available: true },
            { keys: [['G'], ['X']], label: 'Exercices', route: 'exercices.index', permission: 'exercices.manage', available: true },
            { keys: [['G'], ['Q']], label: 'Qualite des donnees', route: 'qualite.index', permission: 'factures.view', available: true },
            { keys: [['G'], ['E']], label: 'Rapports officiels (etats a imprimer)', route: 'rapports.index', permission: 'factures.view', available: true },
            { keys: [['G'], ['S']], label: 'Suivi des finances (relances, retours)', route: 'suivi-finances.index', permission: 'factures.view', available: true },
            { keys: [['G'], ['T']], label: 'Factures en retard', route: 'retards.index', permission: 'factures.view', available: true },
            { keys: [['G'], ['P']], label: 'Mes rappels', route: 'rappels.index', available: true },
            { keys: [['G'], ['H']], label: 'Aide et raccourcis', route: 'help', available: true },
        ],
    },
    {
        id: 'actions',
        title: 'Actions rapides',
        description: 'Disponibles depuis n importe quelle page.',
        icon: 'bolt',
        items: [
            { keys: [['Ctrl', 'K']], label: 'Recherche globale', hint: 'Trouver une facture, un fournisseur, un marche, un bordereau ou une page', available: true },
            { keys: [['N'], ['F']], label: 'Nouvelle facture', route: 'factures.create', permission: 'factures.create', available: true },
            { keys: [['N'], ['B']], label: "Nouveau bordereau d'envoi", route: 'bordereaux.create', permission: 'bordereaux.create', available: true },
            { keys: [['N'], ['M']], label: 'Nouveau marche ou bon de commande', route: 'marches.create', permission: 'marches.create', available: true },
            { keys: [['N'], ['R']], label: 'Nouveau fournisseur', route: 'fournisseurs.create', permission: 'fournisseurs.create', available: true },
            { keys: [['?']], label: 'Afficher l aide des raccourcis', route: 'help', available: true },
        ],
    },
    {
        id: 'pages',
        title: 'Dans les pages',
        description: 'Actifs uniquement dans le contexte indique.',
        icon: 'cursor',
        items: [
            { keys: [['/']], label: 'Aller au champ de recherche', context: 'Listes', available: true },
            { keys: [['Ctrl', 'S']], label: 'Enregistrer le formulaire', context: 'Formulaires', available: true },
            { keys: [['Echap']], label: 'Annuler ou fermer', context: 'Formulaires, fenetres', available: true },
            { keys: [['←']], label: 'Page precedente', context: 'Listes paginees', available: true },
            { keys: [['→']], label: 'Page suivante', context: 'Listes paginees', available: true },
        ],
    },
];

export const isMac = typeof navigator !== 'undefined' && /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

// Shortcuts the given user is allowed to use.
export function visibleShortcutGroups(user) {
    const isAdministrator = user?.roles?.includes('Administrateur');
    const permissions = user?.permissions || [];

    return shortcutGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => (!item.adminOnly || isAdministrator) && (!item.permission || permissions.includes(item.permission))),
        }))
        .filter((group) => group.items.length > 0);
}

// Keys of the active shortcut leading to a route, to display next to matching buttons.
export function shortcutKeys(routeName) {
    return shortcutGroups.flatMap((group) => group.items).find((item) => item.available && item.route === routeName)?.keys ?? null;
}
