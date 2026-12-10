<?php
$page_title = $fileName;
$odfType = in_array($extension ?? '', ['odt', 'ods', 'odp'], true) ? $extension : match (strtok($type, ';')) {
    'application/vnd.oasis.opendocument.spreadsheet' => 'ods',
    'application/vnd.oasis.opendocument.presentation' => 'odp',
    default => 'odt',
};
?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main"><div class="fv-stage">
        <iframe id="odf-frame"
                class="w-full h-full border-0 block"
                src="{{ URL::temporarySignedRoute('laravel-file-viewer.odf-frame', now()->addHour(), ['url' => $fileUrl, 'type' => $odfType, 'locale' => app()->getLocale()]) }}"
                title="{{ $fileName }}">
        </iframe>
    </div></main>
</div>
@endsection
