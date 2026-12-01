import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['drawer', 'backdrop', 'toggleButton'];

    connect() {
        this.handleKeydown = this.handleKeydown.bind(this);
        document.addEventListener('keydown', this.handleKeydown);
    }

    disconnect() {
        document.removeEventListener('keydown', this.handleKeydown);
    }

    open() {
        this.drawerTarget.classList.remove('-translate-x-full');
        this.backdropTarget.classList.remove('hidden');
        if (this.hasToggleButtonTarget) {
            this.toggleButtonTarget.setAttribute('aria-expanded', 'true');
        }
    }

    close() {
        this.drawerTarget.classList.add('-translate-x-full');
        this.backdropTarget.classList.add('hidden');
        if (this.hasToggleButtonTarget) {
            this.toggleButtonTarget.setAttribute('aria-expanded', 'false');
        }
    }

    handleKeydown(event) {
        if (event.key === 'Escape') {
            this.close();
        }
    }
}
