<div
    class="space-y-6"
    x-data="{
        notifier: window.neurobizDesktopNotifier({
            appName: @js($appName),
            icon: @js(asset('brand/mark.svg')),
        }),
        supported: typeof window !== 'undefined' && 'Notification' in window,
        permission: (typeof window !== 'undefined' && 'Notification' in window) ? Notification.permission : 'denied',
        preferenceOn: false,
        message: '',
        error: '',
        init() {
            this.preferenceOn = this.notifier.preferenceOn();
        },
        async enable() {
            this.message = '';
            this.error = '';
            if (! this.supported) {
                this.error = 'Este navegador no soporta notificaciones de escritorio.';
                return;
            }
            try {
                this.permission = await Notification.requestPermission();
                if (this.permission === 'granted') {
                    this.notifier.enablePreference();
                    this.preferenceOn = true;
                    this.message = 'Listo. Te avisaremos por deadline, mensajes de Hey! y eventos de hoy.';
                } else if (this.permission === 'denied') {
                    this.error = 'Permiso denegado. Actívalo en la configuración del navegador.';
                } else {
                    this.message = 'Permiso pendiente. Inténtalo de nuevo.';
                }
            } catch (e) {
                this.error = 'No se pudo solicitar el permiso.';
            }
        },
        togglePreference() {
            this.message = '';
            this.error = '';
            if (! this.preferenceOn) {
                if (this.permission !== 'granted') {
                    this.enable();
                    return;
                }
                this.notifier.enablePreference();
                this.preferenceOn = true;
                this.message = 'Notificaciones activadas.';
                return;
            }
            this.notifier.disablePreference();
            this.preferenceOn = false;
            this.message = 'Notificaciones desactivadas en este navegador.';
        },
        sendTest() {
            this.message = '';
            this.error = '';
            if (! this.supported) {
                this.error = 'Este navegador no soporta notificaciones de escritorio.';
                return;
            }
            if (Notification.permission !== 'granted') {
                this.error = 'Primero activa las notificaciones con el botón de habilitar.';
                return;
            }
            this.notifier.enablePreference();
            this.preferenceOn = true;
            this.notifier.show({
                key: 'neurobiz-test-' + Date.now(),
                title: @js($appName),
                body: 'Prueba: así te avisaremos por tareas de hoy, mensajes de Hey! y eventos.',
            });
            this.message = 'Notificación de prueba enviada. Revisa la esquina de tu escritorio.';
        },
        label() {
            if (! this.supported) return 'No disponible';
            if (this.permission === 'denied') return 'Bloqueadas';
            if (this.permission === 'granted' && this.preferenceOn) return 'Activadas';
            if (this.permission === 'granted') return 'Permiso OK · pausadas';
            return 'Sin activar';
        },
        tone() {
            if (! this.supported || this.permission === 'denied') return 'bg-rose-50 text-rose-700';
            if (this.permission === 'granted' && this.preferenceOn) return 'bg-emerald-50 text-emerald-700';
            return 'bg-amber-50 text-amber-800';
        },
    }"
>
    <div>
        <h2 class="text-xl font-semibold text-navy">Notificaciones</h2>
        <p class="mt-1 text-sm text-slate-500">Avisos del navegador en tu computadora, aunque la pestaña esté en segundo plano.</p>
    </div>

    <section class="max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="font-semibold text-navy">Notificaciones de escritorio</h3>
                <p class="mt-1 text-sm text-slate-500">Usa el permiso nativo del navegador (Chrome, Edge, Firefox, etc.).</p>
            </div>
            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-medium" :class="tone()" x-text="label()"></span>
        </div>

        <ul class="mt-4 space-y-1.5 text-sm text-slate-600">
            <li>• Tareas con deadline <strong>hoy</strong></li>
            <li>• Mensajes nuevos en <strong>Hey!</strong></li>
            <li>• Eventos/reuniones de <strong>hoy</strong></li>
        </ul>

        <div class="mt-5 flex flex-wrap gap-2">
            <button
                type="button"
                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                @click="enable()"
                x-show="supported && permission !== 'granted'"
            >
                Activar notificaciones
            </button>
            <button
                type="button"
                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                @click="togglePreference()"
                x-show="supported && permission === 'granted'"
                x-text="preferenceOn ? 'Pausar avisos' : 'Reanudar avisos'"
            ></button>
            <button
                type="button"
                class="rounded-lg bg-navy px-3 py-2 text-sm font-medium text-white hover:bg-navy-700 disabled:cursor-not-allowed disabled:opacity-50"
                @click="sendTest()"
                :disabled="!supported || permission !== 'granted'"
            >
                Enviar notificación de prueba
            </button>
        </div>

        <p class="mt-4 text-sm text-emerald-700" x-show="message" x-text="message" x-cloak></p>
        <p class="mt-4 text-sm text-rose-600" x-show="error" x-text="error" x-cloak></p>

        <ul class="mt-5 space-y-1.5 text-xs text-slate-500">
            <li>Si el permiso aparece como bloqueado, ábrelo en el candado de la barra de dirección del navegador.</li>
            <li>En macOS, también revisa Ajustes del sistema → Notificaciones para el navegador.</li>
            <li>Cada aviso se muestra una sola vez (los mensajes nuevos de Hey! vuelven a avisar cuando hay un mensaje distinto).</li>
        </ul>
    </section>
</div>
