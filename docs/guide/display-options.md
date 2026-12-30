[← Documentation](../README.md)

# Display options, themes and languages

How the viewer looks and which buttons it shows. Set defaults in the [configuration](configuration.md); override them per preview with the builder or the Blade component.

```php
return LaravelFileViewer::disk('s3')
    ->file($document->path)
    ->theme('dark')                                // 'system', 'light' or 'dark'
    ->downloadable(false)                          // hide Download, Open in new tab and Copy link
    ->printable(false)                             // hide Print; printing from the browser gives a blank page
    ->fullscreen(false)                            // hide the fullscreen button
    ->watermark('Confidential · :name · :date')    // drawn across the preview
    ->locale('ar')                                 // interface language for this preview
    ->render();
```

## Theme

| Setting | Values |
|---|---|
| `ui.theme` / `FILE_VIEWER_THEME` | `system` (follows the operating system, default), `light`, `dark` |
| `ui.theme_switcher` / `FILE_VIEWER_THEME_SWITCHER` | Show the theme button in the header; the user's choice is remembered in the browser |
| `ui.accent` / `FILE_VIEWER_ACCENT` | Any hex colour for buttons and highlights (default `#4f46e5`) |
| `code_theme` / `FILE_VIEWER_CODE_THEME` | Syntax highlighting theme; `auto` picks a light or dark one to match |

`->theme('dark')` on a preview forces that theme: it wins over the user's saved choice.

## Toolbar

| Key | Env | Default |
|---|---|---|
| `toolbar.download` | `FILE_VIEWER_TOOLBAR_DOWNLOAD` | `true` |
| `toolbar.open_in_new_tab` | `FILE_VIEWER_TOOLBAR_NEW_TAB` | `true` |
| `toolbar.copy_link` | `FILE_VIEWER_TOOLBAR_COPY_LINK` | `true` |
| `toolbar.fullscreen` | `FILE_VIEWER_TOOLBAR_FULLSCREEN` | `true` |
| `toolbar.print` | `FILE_VIEWER_TOOLBAR_PRINT` | `true` |

`->downloadable(false)` hides download, open in new tab and copy link together, because each of them hands out the file.

## Watermark

```env
FILE_VIEWER_WATERMARK="Confidential · :name · :date"
```

The text is repeated diagonally across every preview, including when printed. Placeholders:

| Placeholder | Replaced with |
|---|---|
| `:name`, `:email` | The logged-in user's name and email (empty for guests) |
| `:date`, `:time`, `:datetime` | The moment the preview was opened, in the app's timezone |
| `:app` | `config('app.name')` |

Turn it off for one preview with `->watermark('')`.

> [!WARNING]
> **Watermarks, hidden buttons and disabled printing are deterrents, not access control.** Anyone who can see a file can take screenshots or use the browser's developer tools. Decide who may open a file with the [authorization gate](security.md#authorization-gate).

## Languages

The interface follows your app's locale (`App::setLocale()`) using Laravel's JSON translations. These languages ship with the package:

| Language | Locale | | Language | Locale |
|---|---|---|---|---|
| English | `en` | | French | `fr` |
| Chinese (Simplified) | `zh_CN` | | Bengali | `bn` |
| Hindi | `hi` | | Portuguese (Brazil) | `pt_BR` |
| Spanish | `es` | | Russian | `ru` |
| Arabic (right-to-left) | `ar` | | Indonesian | `id` |
| German | `de` | | Japanese | `ja` |

Pick a language for one preview with `->locale('fr')` or `locale="fr"` on the component.

### How the language is chosen

The viewer uses the closest translation it has, so you don't need to match its file names:

| Your locale | Viewer uses |
|---|---|
| `pt`, `pt-BR`, `pt_PT` | `pt_BR` |
| `es_MX`, `es-AR` | `es` |
| `zh`, `zh-CN`, `zh_Hans` | `zh_CN` |
| `zh_TW`, `zh_HK`, `zh_Hant` | your locale unchanged: Traditional Chinese is never shown as Simplified, so Laravel's fallback locale applies |
| `en_US`, `en_GB` | English, without changing your locale |
| anything else without a translation | your locale unchanged; Laravel's `fallback_locale` applies |

Your own translations count too: files in `lang/vendor/laravel-file-viewer/` and app-level `lang/{locale}.json` files that contain the viewer's strings.

Some controls are drawn by third-party libraries and stay in English, for example the spreadsheet grid's own menus.

To add a language or change wording, publish the translations:

```bash
php artisan vendor:publish --tag=lang --provider="Vish4395\LaravelFileViewer\LaravelFileViewerServiceProvider"
```

Then create `lang/vendor/laravel-file-viewer/{locale}.json`. Copy `hi.json` to get the full list of strings. You can also put the keys in your app's own `lang/{locale}.json`.

Right-to-left locales (Arabic, Hebrew, Persian, Urdu, …) get `dir="rtl"`: the layout mirrors, while numbers and file names keep their own direction. Document content is never translated.

## Customizing the views

```bash
php artisan file-viewer:install --views
```

This copies the Blade views to `resources/views/vendor/laravel-file-viewer`. Published views are not updated when the package is: re-publish and re-apply your changes after upgrading. Prefer configuration, CSS variables and [custom renderers](custom-renderers.md) where they are enough.

Next: [File sources and storage](file-sources.md)
