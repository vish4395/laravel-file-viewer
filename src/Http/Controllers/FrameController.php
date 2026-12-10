<?php

namespace Vish4395\LaravelFileViewer\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Vish4395\LaravelFileViewer\ViewerOptions;

/**
 * Iframe documents for the DOCX and ODF viewers. Both routes are signed, so the
 * ?url= parameter cannot be changed by a third party.
 */
class FrameController
{
    public function docx(Request $request): View
    {
        $this->applyLocale($request);

        return view('laravel-file-viewer::docxFrame', ['fileUrl' => $this->fileUrl($request)]);
    }

    public function odf(Request $request): View
    {
        $this->applyLocale($request);

        $fileType = $request->query('type');
        abort_unless(in_array($fileType, ['odt', 'ods', 'odp'], true), 400);

        return view('laravel-file-viewer::odfFrame', ['fileUrl' => $this->fileUrl($request), 'fileType' => $fileType]);
    }

    /**
     * Accept absolute http(s) URLs and same-origin paths ("/storage/a.docx"), nothing else.
     */
    private function fileUrl(Request $request): string
    {
        $url = $request->query('url');

        abort_unless(is_string($url) && (
            preg_match('#^https?://#i', $url) === 1
            || (str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_starts_with($url, '/\\'))
        ), 400);

        return $url;
    }

    /** The frame is a separate request: follow the language of the page that embeds it. */
    private function applyLocale(Request $request): void
    {
        ViewerOptions::applyLocale(ViewerOptions::normalize(['locale' => $request->query('locale')]));
    }
}
