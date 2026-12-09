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
<div class="flex flex-col h-screen">
    @include('laravel-file-viewer::previewFileDetails')

    <div class="flex-1 overflow-hidden bg-[#f8f8f8]">
        <iframe id="odf-frame"
                class="w-full h-full border-0 block"
                src="{{ URL::temporarySignedRoute('laravel-file-viewer.odf-frame', now()->addHour(), ['url' => $fileUrl, 'type' => $odfType]) }}"
                title="{{ $fileName }}">
        </iframe>
    </div>
</div>
@endsection
