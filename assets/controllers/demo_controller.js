import { Controller } from '@hotwired/stimulus';
import { toast, confirm } from '@imamx95/bip';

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
}
