<?php

namespace App\Providers;

use App\Models\Deal;
use App\Models\Person;
use App\Observers\DealObserver;
use App\Observers\PersonObserver;
use App\Support\Livewire\FlashToast;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Debe registrarse aquí y no en boot(): Livewire engancha sus hooks de
        // componente durante su propio boot(), que ocurre antes del boot() de la app.
        Livewire::componentHook(FlashToast::class);
    }

    public function boot(): void
    {
        Person::observe(PersonObserver::class);
        Deal::observe(DealObserver::class);

    }
}
