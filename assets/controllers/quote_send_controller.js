import { Controller } from '@hotwired/stimulus';
import { toast } from '@imamx95/bip';

/**
 * Envoi d'un devis en fetch() : toast « chargement » puis transformation sur place en succès ou en erreur
 * (même id). Le formulaire garde son jeton CSRF (généré par csrf_protection_controller au submit).
 */
export default class extends Controller {
    static values = { number: String };

    async send(event) {
        event.preventDefault(); // Turbo ne traite pas ce formulaire : on gère la réponse JSON nous-mêmes
        const form = this.element;
        const button = event.submitter ?? form.querySelector('button');
        const id = `send-${this.numberValue}`;

        button.disabled = true;
        toast.loading(`Envoi du devis ${this.numberValue}…`, { id, description: 'Génération du PDF' });

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            const data = await response.json();

            if (!response.ok) {
                toast.error(data.title, { id, description: data.description });
                button.disabled = false;
                return;
            }

            toast.success(data.title, { id, description: data.description });
            window.Turbo?.visit(window.location.href, { action: 'replace' }); // rafraîchit le statut ; le toast reste
        } catch {
            toast.error('Envoi impossible', { id, description: 'Le serveur ne répond pas. Réessayez.' });
            button.disabled = false;
        }
    }
}
