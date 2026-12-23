<?php

namespace Concept24\FreeformPreview;

use Concept24\FreeformStrings\FreeformStrings;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Http\Requests\NovaRequest;

/**
 * "Previzualizare & AI" of a `freeform` band (a button on the form row that opens a right-side drawer): iframe preview of the live draft (routes
 * `freeform.preview.*`, App\Modules\Blocktext) + AI edit chat. Virtual field: it never fills the model.
 *
 * Event contract with the Nova `html` Code field and the FreeformStrings field (all via `Nova.$emit`):
 *  - `html-change` (Nova core, emitted by the Code field) → the live HTML.
 *  - `freeform-strings:state` {values: {locale: {key: text}}} ← FreeformStrings, on every change and on init.
 *  - `freeform-strings:set` {values} → FreeformStrings replaces its state (used by "Acceptă").
 *  - Inline text editing (iframe ⇄ this field, `postMessage`, same origin): `ff-mode {select, text}` →, and ←
 *    `ff-text {key|field, locale, text}`, `ff-focus`, `ff-blur` (the live refresh pauses while an element is focused and
 *    runs on blur). A `{{s:key}}` edit becomes `freeform-strings:set` with that key changed for that locale; a band
 *    field (`title`, `subtitle`, `button_name`) is written into the matching translatable Nova input
 *    (`{field}-{default|locale}-translatable-field`) with an `input` event. Limits: only elements whose own text is
 *    exactly one token; item data inside `<c24-each>`, `{{t:…}}` and mixed text + tokens are not editable.
 * "Acceptă" writes the HTML into the Code field's CodeMirror instance (which fires `html-change`); nothing persists
 * until the user presses Nova's Update.
 */
class FreeformPreview extends Field
{
    public $component = 'freeform-preview';

    public $showOnIndex = false;

    public $showOnDetail = false;

    public function __construct($name, $attribute = null, $resolveCallback = null)
    {
        parent::__construct($name, $attribute ?? 'freeform_preview', $resolveCallback);

        $this->onlyOnForms();
    }

    public function resolve($resource, $attribute = null): void
    {
        $this->withMeta([
            'blockId' => $resource->exists ? $resource->getKey() : null,
            'locales' => array_keys(FreeformStrings::locales()),
            'html'    => (string) ($resource->html ?? ''),
        ]);
    }

    protected function fillAttributeFromRequest(NovaRequest $request, $requestAttribute, $model, $attribute): void
    {
        // Virtual field: nothing to persist.
    }
}
