# Local patches to PPTXjs

PPTXjs (https://github.com/meshesha/PPTXjs, MIT) has had no release since 2021, so laravel-file-viewer
carries these minimal fixes in `js/pptxjs.js`. The package loads `js/pptxjs.js`; `js/pptxjs.min.js`
is the unmodified upstream build and is not used. Search the file for `laravel-file-viewer patch` to find them.

1. **Empty table style list.** A presentation whose `ppt/tableStyles.xml` has an empty
   `<a:tblStyleLst>` (valid OOXML, written by python-pptx and some exporters) crashed `genTable`
   with "Cannot read properties of undefined (reading 'constructor')", and no slide rendered.
   Reads of `a:tblStyleLst/a:tblStyle` now tolerate a missing list, and a table whose style id is
   not found falls back to default styling.
2. **Per-shape isolation.** `processNodesInSlide` now catches exceptions thrown while rendering
   a single shape, logs a console warning and skips that shape, instead of aborting the whole
   presentation.
4. **Missing optional parts.** `readXmlFile` threw when a part was absent. `ppt/tableStyles.xml`
   is optional in OOXML and Canva exports (for example SlidesCarnival templates) leave it out, so
   no slide rendered. Missing parts now read as `null`, and table styles default to none.
5. **Hyperlink injection (security).** Link targets from the relationship files were concatenated
   raw into a single-quoted `href` attribute. A target containing `'` could add attributes such as
   `autofocus onfocus=...` and run script as soon as the slide rendered. Targets are now limited to
   `http`, `https` and `mailto`, and escaped.
6. **Sanitized slide HTML (security).** Shape names and other values are also concatenated into
   attributes, so every slide's HTML now passes through `window.FileViewerSanitizeSlide` (DOMPurify,
   defined in `previewFilePptx.blade.php`) before it is inserted. Without that function, slides are
   not inserted at all.

When upgrading PPTXjs, re-apply these patches or check that upstream has fixed both cases.
3. **No phantom outlines.** `getBorder` drew a black 1pt border around every HTML shape without
   an outline (text placeholders, text boxes), which PowerPoint does not. Shapes with no line colour,
   or with `a:ln/a:noFill`, now get no border. Outlines defined in the file are unchanged.
