<?php

namespace App\Providers;

use App\Events\DocumentCompleted;
use App\Events\DocumentForwarded;
use App\Events\DocumentReceived;
use App\Events\DocumentRegistered;
use App\Events\DocumentReturned;
use App\Listeners\LogDocumentAction;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        DocumentRegistered::class => [
            LogDocumentAction::class . '@handleDocumentRegistered',
        ],
        DocumentReceived::class => [
            LogDocumentAction::class . '@handleDocumentReceived',
        ],
        DocumentForwarded::class => [
            LogDocumentAction::class . '@handleDocumentForwarded',
        ],
        DocumentReturned::class => [
            LogDocumentAction::class . '@handleDocumentReturned',
        ],
        DocumentCompleted::class => [
            LogDocumentAction::class . '@handleDocumentCompleted',
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
