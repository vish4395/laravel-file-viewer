<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@php
    $fallbackKind = match (true) {
        str_contains($iconClass, 'word') => 'word',
        str_contains($iconClass, 'excel') => 'excel',
        str_contains($iconClass, 'powerpoint') => 'powerpoint',
        str_contains($iconClass, 'zipper') => 'archive',
        str_contains($iconClass, 'pdf') => 'pdf',
        default => 'file',
    };
@endphp

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage">
            <div class="fv-state" role="status">
                <div class="fv-badge" data-kind="{{ $fallbackKind }}" style="width:72px;height:72px;border-radius:20px;font-size:30px" aria-hidden="true">
                    <i class="{{ $iconClass }}"></i>
                </div>
                <p class="fv-state-title">{{ __('No preview available') }}</p>
                <p class="fv-state-text">
                    {{ __('Files of this type (:ext) can’t be shown in the browser. Download the file to open it in an app on your device.', ['ext' => strtoupper((string) ($extension ?: 'unknown'))]) }}
                </p>
                @if (isset($fileUrl) && ($viewer['download'] ?? true))
                    <div class="fv-state-actions">
                        <a href="{{ $downloadUrl ?? $fileUrl }}" download="{{ $fileName }}" class="fv-btn fv-btn--primary">
                            <i class="fa-solid fa-download" aria-hidden="true"></i>
                            <span>{{ __('Download :size', ['size' => $filesizebyteformat]) }}</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </main>
</div>
@endsection
