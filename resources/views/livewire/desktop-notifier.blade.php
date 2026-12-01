<div
    class="hidden"
    aria-hidden="true"
    wire:poll.45s="check"
    x-data="window.neurobizDesktopNotifier({
        appName: @js(config('app.name', 'CRM Neurobiz')),
        icon: @js(asset('brand/mark.svg')),
    })"
    @desktop-alerts.window="handleAlerts($event.detail?.alerts ?? [])"
></div>
