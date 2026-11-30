import './bootstrap';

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
