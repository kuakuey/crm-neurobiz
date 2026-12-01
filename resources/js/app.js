import './bootstrap';

/**
 * Notificaciones de escritorio (permiso del navegador + preferencia local).
 */
window.neurobizDesktopNotifier = (options = {}) => ({
    appName: options.appName || 'NeuroBiz Suite',
    icon: options.icon || '/brand/mark.svg',
    prefKey: 'neurobiz:desktop-notifications',
    seenKey: 'neurobiz:desktop-seen',

    isEnabled() {
        return typeof Notification !== 'undefined'
            && Notification.permission === 'granted'
            && localStorage.getItem(this.prefKey) === '1';
    },

    enablePreference() {
        localStorage.setItem(this.prefKey, '1');
    },

    disablePreference() {
        localStorage.setItem(this.prefKey, '0');
    },

    preferenceOn() {
        return localStorage.getItem(this.prefKey) === '1';
    },

    readSeen() {
        try {
            return JSON.parse(localStorage.getItem(this.seenKey) || '{}');
        } catch {
            return {};
        }
    },

    writeSeen(seen) {
        const cutoff = Date.now() - (3 * 24 * 60 * 60 * 1000);
        const pruned = {};
        Object.entries(seen || {}).forEach(([key, ts]) => {
            if (Number(ts) >= cutoff) {
                pruned[key] = ts;
            }
        });
        localStorage.setItem(this.seenKey, JSON.stringify(pruned));
    },

    show(alert) {
        if (! this.isEnabled() || ! alert?.key) {
            return;
        }

        const note = new Notification(alert.title || this.appName, {
            body: alert.body || '',
            icon: this.icon,
            tag: alert.key,
        });

        note.onclick = () => {
            window.focus();
            if (alert.url) {
                window.Livewire?.navigate
                    ? window.Livewire.navigate(alert.url)
                    : (window.location.href = alert.url);
            }
            note.close();
        };
    },

    handleAlerts(alerts) {
        if (! this.isEnabled() || ! Array.isArray(alerts) || alerts.length === 0) {
            return;
        }

        const seen = this.readSeen();
        let changed = false;

        alerts.forEach((alert) => {
            if (! alert?.key || seen[alert.key]) {
                return;
            }
            seen[alert.key] = Date.now();
            changed = true;
            this.show(alert);
        });

        if (changed) {
            this.writeSeen(seen);
        }
    },
});

/**
 * Capa AJAX global.
 *
 * - La navegación va por `wire:navigate` (sin recargar la página).
 * - Formularios y acciones se envían con Livewire (peticiones AJAX).
 * - Aquí: indicador global de actividad y aviso si se pierde la conexión.
 */
document.addEventListener('livewire:init', () => {
    let inFlight = 0;
    const root = document.documentElement;

    Livewire.hook('request', ({ respond, fail }) => {
        let done = false;
        const finish = () => {
            if (done) return;
            done = true;
            inFlight = Math.max(0, inFlight - 1);
            root.classList.toggle('is-busy', inFlight > 0);
        };

        inFlight++;
        root.classList.add('is-busy');

        respond(finish);

        fail(({ content }) => {
            finish();

            // Sin contenido = la petición ni siquiera llegó al servidor.
            if (content === null) {
                window.dispatchEvent(new CustomEvent('toast', {
                    detail: { message: 'Sin conexión con el servidor. Inténtalo de nuevo.', type: 'error' },
                }));
            }
        });
    });
});
