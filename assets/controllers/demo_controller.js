import { Controller } from '@hotwired/stimulus';
import { toast, confirm, prompt } from '@imamx95/bip';

/**
 * Démo de l'API JavaScript de Bip (import depuis '@imamx95/bip', ajouté à l'importmap par Flex).
 */
export default class extends Controller {
    morph() {
        const id = `save-${Date.now()}`;
        toast.loading('Génération du PDF…', { id });
        setTimeout(() => toast.success('PDF prêt', {
            id,
            description: 'FA-2026-118.pdf',
            actions: [{ label: 'Ouvrir', url: '#pdf' }],
        }), 1400);
    }

    undo() {
        toast.info('3 lignes supprimées', {
            actions: [{ label: 'Annuler', onClick: () => toast.success('Lignes restaurées') }],
        });
    }

    event() {
        window.dispatchEvent(new CustomEvent('bip:toast', {
            detail: { type: 'error', title: 'Échec de connexion', description: 'Envoyé par CustomEvent' },
        }));
    }

    async confirm(event) {
        const ok = await confirm({
            title: 'Valider la facture ?',
            message: 'Elle ne pourra plus être modifiée.',
            confirmLabel: 'Valider',
            trigger: event.currentTarget,
        });
        toast(ok ? { type: 'success', title: 'Facture validée' } : { type: 'info', title: 'Validation annulée' });
    }

    clear() {
        toast.clear();
    }

    /** Barre de progression : toast.progress() fait avancer la barre sans réafficher le toast. */
    progress() {
        const id = `import-${Date.now()}`;
        toast.loading('Import des articles…', { id, progress: 0 });

        let value = 0;
        const timer = setInterval(() => {
            value += 6 + Math.random() * 10;
            if (value >= 100) {
                clearInterval(timer);
                toast.success('Import terminé', { id, description: '1 284 articles importés' });
                return;
            }
            toast.progress(id, value);
        }, 250);
    }

    /** toast.promise() : chargement, puis succès ou erreur selon la réponse du serveur. */
    promise({ params: { url } }) {
        toast.promise(fetch(url, { method: 'POST' }), {
            loading: 'Export des clients…',
            success: { title: 'Export prêt', description: 'clients-2026-12.csv', actions: [{ label: 'Télécharger', url: '#csv' }] },
            error: (response) => ({ title: "L'export a échoué", description: `Le serveur a répondu ${response.status ?? 'une erreur'}.` }),
        }).catch(() => {});
    }

    async prompt(event) {
        const name = await prompt({
            title: 'Renommer le devis',
            label: 'Nom du devis',
            value: 'Devis bureau 2027',
            required: true,
            maxLength: 60,
            validate: (value) => (value.trim().length < 3 ? 'Au moins 3 caractères.' : null),
            confirmLabel: 'Renommer',
            trigger: event.currentTarget,
        });
        if (name === null) {
            toast.info('Renommage annulé');
        } else {
            toast.success('Devis renommé', { description: name });
        }
    }

    /** Pile repliée : un seul toast en entier, les autres dépassent derrière ; dépliée au survol. */
    stack(event) {
        const toaster = document.getElementById('bip-toaster').bipToaster;
        const collapsed = toaster.options.stack !== 'collapsed';
        toaster.configure({ ...toaster.options, stack: collapsed ? 'collapsed' : 'expanded' });
        event.currentTarget.textContent = `Pile repliée : ${collapsed ? 'oui' : 'non'}`;

        if (collapsed) {
            ['Commande 1042 expédiée', 'Commande 1043 expédiée', 'Commande 1044 expédiée'].forEach((title, index) => {
                setTimeout(() => toast.success(title), index * 250);
            });
        }
    }

    /** toast.mute() : l'utilisateur coupe son et vibration ; le choix est gardé dans le navigateur. */
    mute(event) {
        const muted = toast.mute(!toast.mute());
        event.currentTarget.textContent = muted ? 'Rétablir le son' : 'Couper le son';
        toast.info(muted ? 'Son et vibration coupés' : 'Son et vibration rétablis');
    }
}
