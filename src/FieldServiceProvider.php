<?php

namespace Concept24\FreeformPreview;

use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Nova;

class FieldServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Nova::serving(function (ServingNova $event): void {
            Nova::script('freeform-preview', __DIR__.'/../dist/js/field.js');
        });
    }
}
