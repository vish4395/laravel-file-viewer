# Good first issues (to file with the `good first issue` label)

## Add a German (de) translation
Copy `resources/lang/hi.json` to `resources/lang/de.json`, translate every value and add German to the language table in the README. Done when `composer test` passes and `->locale('de')` shows German in the demo.

## Add a Japanese (ja) translation
Copy `resources/lang/hi.json` to `resources/lang/ja.json`, translate every value and add Japanese to the language table in the README. Done when `composer test` passes and `->locale('ja')` shows Japanese.

## Review one of the existing translations
The non-English files in `resources/lang/` would benefit from native-speaker review. Pick your language and fix wording that reads unnaturally.

## Support Draco-compressed 3D models
Compressed glTF/GLB files (Draco) do not open in the 3D viewer. Vendor the Draco decoder from an upstream release (no CDN), wire it into the viewer and add a sample to the browser tests.

## Add a Jupyter notebook (.ipynb) viewer
Render cells and outputs in the browser, sanitizing any HTML with the vendored DOMPurify. Add a `ViewRenderer` in `RendererRegistry::defaults()`, a view, a row in `RendererResolutionTest::files()` and a README row.

## Accessibility pass on the viewer toolbar
Check keyboard order, visible focus, labels and screen-reader announcements in `previewFileDetails.blade.php` and the viewer toolbars. Report findings and fix what you can.

## Verify the Livewire example
The Livewire 3 example in `docs/integrations.md` is marked "Illustrative". Run it in a real app, fix anything wrong and update its status.

## Verify the Laravel Nova example
The Nova example in `docs/integrations.md` is marked "Illustrative". Run it in a Nova app (needs a licence), fix anything wrong and update its status.
