<p align="center"><a href="https://www.concept24.ro" target="_blank"><img src="https://www.concept24.ro/images/settings/cRMRwgu8VIrFOtTQYJbAOzRkhV8jdMOL8Yy7qQcJ.png" width="400" alt="C24 CMS"></a></p>

# Freeform Preview

A Laravel Nova field with a live preview and an AI editing chat for a `freeform` content band. A button in the form opens the preview in a side panel.

> Part of the **C24CMS** e-commerce platform. The field works with the platform's own models and tables (listed under *Requirements*), so it is not a general purpose field.

## Requirements

| | Versions |
|---|---|
| PHP | 8.4 or newer |
| Laravel Nova | 5 |
| Package | [concept24/freeform-strings](https://packagist.org/packages/concept24/freeform-strings) |
| Platform code | the `freeform.preview.*` routes of the `Blocktext` module |

## Installation

```bash
composer require concept24/freeform-preview
```

The service provider is discovered automatically; there is nothing to publish.

## Usage

```php
use Concept24\FreeformPreview\FreeformPreview;
use Concept24\FreeformStrings\FreeformStrings;
use Laravel\Nova\Fields\Code;

Code::make('HTML', 'html')->language('htmlmixed'),
FreeformStrings::make(__('Texts'), 'strings'),
FreeformPreview::make(__('Preview & AI'), 'freeform_preview'),
```

The field appears only in forms and saves nothing by itself.

## What it does

- Shows the draft of the band, including changes that are not saved yet.
- Lets you ask an AI model for a change, for the whole band or for one element picked in the preview. The proposal can be accepted or rejected.
- Lets you edit in the preview the elements whose text is exactly one `{{s:key}}` token or one band field (title, subtitle, button name).

An accepted proposal only changes the form. It is saved when you press the Nova update button.

## Versions

| Version | Changes |
|---|---|
| 1.0.0 | First public version |

## License

MIT
