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

When upgrading PPTXjs, re-apply these patches or check that upstream has fixed both cases.
3. **No phantom outlines.** `getBorder` drew a black 1pt border around every HTML shape without
   an outline (text placeholders, text boxes), which PowerPoint does not. Shapes with no line colour,
   or with `a:ln/a:noFill`, now get no border. Outlines defined in the file are unchanged.
