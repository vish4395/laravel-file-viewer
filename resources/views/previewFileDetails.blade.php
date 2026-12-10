@php
$friendlyTypes = [
    'application/pdf'                                                              => 'PDF document',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'     => 'Word document',
    'application/msword'                                                           => 'Word document',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'           => 'Excel spreadsheet',
    'application/vnd.ms-excel'                                                     => 'Excel spreadsheet',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation'   => 'PowerPoint presentation',
    'application/vnd.ms-powerpoint'                                                => 'PowerPoint presentation',
    'application/vnd.oasis.opendocument.text'                                     => 'OpenDocument text',
    'application/vnd.oasis.opendocument.spreadsheet'                              => 'OpenDocument spreadsheet',
    'application/vnd.oasis.opendocument.presentation'                             => 'OpenDocument presentation',
    'application/json'                                                             => 'JSON file',
    'application/zip'                                                              => 'ZIP archive',
    'application/x-zip-compressed'                                                 => 'ZIP archive',
    'application/x-rar-compressed'                                                 => 'RAR archive',
    'application/vnd.rar'                                                          => 'RAR archive',
    'application/x-tar'                                                            => 'TAR archive',
    'text/plain'                                                                   => 'Text file',
    'text/csv'                                                                     => 'CSV file',
    'text/html'                                                                    => 'HTML file',
    'text/markdown'                                                                => 'Markdown file',
    'image/jpeg'                                                                   => 'JPEG image',
    'image/png'                                                                    => 'PNG image',
    'image/gif'                                                                    => 'GIF image',
    'image/webp'                                                                   => 'WebP image',
    'image/avif'                                                                   => 'AVIF image',
    'image/svg+xml'                                                                => 'SVG image',
    'video/mp4'                                                                    => 'MP4 video',
    'video/webm'                                                                   => 'WebM video',
    'audio/mpeg'                                                                   => 'MP3 audio',
    'audio/ogg'                                                                    => 'OGG audio',
    'audio/wav'                                                                    => 'WAV audio',
    'audio/x-wav'                                                                  => 'WAV audio',
    'application/epub+zip'                                                         => 'EPUB eBook',
    'message/rfc822'                                                               => 'Email message',
    'application/vnd.ms-outlook'                                                   => 'Outlook message',
    'model/gltf-binary'                                                            => '3D model',
    'model/gltf+json'                                                              => '3D model',
    'model/stl'                                                                    => '3D model',
    'model/obj'                                                                    => '3D model',
    'application/geo+json'                                                         => 'GeoJSON map data',
    'application/gpx+xml'                                                          => 'GPS track',
    'application/vnd.google-earth.kml+xml'                                         => 'KML map data',
];

$cleanType   = strtolower(trim((string) strtok($type, ';')));
$displayType = isset($friendlyTypes[$cleanType])
    ? __($friendlyTypes[$cleanType])
    : __(':ext file', ['ext' => isset($extension) && $extension !== '' ? strtoupper($extension) : ucfirst(explode('/', $cleanType)[0])]);

$kinds = [
    'fa-file-pdf' => 'pdf', 'fa-file-word' => 'word', 'fa-file-excel' => 'excel',
    'fa-file-powerpoint' => 'powerpoint', 'fa-file-image' => 'image', 'fa-file-video' => 'video',
    'fa-file-audio' => 'audio', 'fa-file-csv' => 'csv', 'fa-file-code' => 'code', 'fa-file-zipper' => 'archive',
];
$kind = 'file';
foreach ($kinds as $iconKey => $kindName) {
    if (str_contains($iconClass, $iconKey)) {
        $kind = $kindName;
        break;
    }
}

// $viewer (ViewerOptions::resolve) carries per-preview overrides; views rendered without it use the config.
$fvCanDownload = $viewer['download'] ?? config('laravel-file-viewer.toolbar.download', true);
$showDownload = $fvCanDownload && isset($fileUrl);
// Opening or copying the file URL is as good as downloading it, so they follow the same switch.
$showNewTab   = $fvCanDownload && config('laravel-file-viewer.toolbar.open_in_new_tab', true) && isset($fileUrl);
$showCopy     = $fvCanDownload && config('laravel-file-viewer.toolbar.copy_link', true) && isset($fileUrl);
$showFull     = $viewer['fullscreen'] ?? config('laravel-file-viewer.toolbar.fullscreen', true);
$showTheme    = config('laravel-file-viewer.ui.theme_switcher', true);
@endphp

<header class="fv-header">
    <div class="fv-badge" data-kind="{{ $kind }}" aria-hidden="true">
        <i class="{{ $iconClass }}"></i>
    </div>

    <div class="fv-heading">
        <h1 class="fv-title" title="{{ $fileName }}">{{ $fileName }}</h1>
        <p class="fv-meta" data-fv-meta>
            <span>{{ $displayType }}</span>
            <span>{{ $filesizebyteformat }}</span>
            @foreach ($fileData as $fd)
                <span class="fv-hide-sm">{{ $fd['label'] }}: {{ $fd['value'] }}</span>
            @endforeach
        </p>
    </div>

    <nav class="fv-actions" aria-label="{{ __('File actions') }}">
        @if ($showNewTab)
            <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer"
               class="fv-btn fv-hide-sm" aria-label="{{ __('Open in new tab') }}" data-tip="{{ __('Open in new tab') }}">
                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
            </a>
        @endif
        @if ($showCopy)
            <button type="button" class="fv-btn fv-hide-sm" data-fv-action="copy" data-fv-url="{{ $fileUrl }}"
                    aria-label="{{ __('Copy link') }}" data-tip="{{ __('Copy link') }}">
                <i class="fa-solid fa-link" aria-hidden="true"></i>
            </button>
        @endif
        @if ($showTheme)
            <button type="button" class="fv-btn" data-fv-action="theme" aria-label="{{ __('Theme') }}" data-tip="{{ __('Theme') }}">
                <i class="fa-solid fa-circle-half-stroke" aria-hidden="true"></i>
            </button>
        @endif
        @if ($showFull)
            <button type="button" class="fv-btn" data-fv-action="fullscreen" aria-label="{{ __('Fullscreen (F)') }}" data-tip="{{ __('Fullscreen (F)') }}">
                <i class="fa-solid fa-expand" aria-hidden="true"></i>
            </button>
        @endif
        @if ($showDownload)
            <span class="fv-divider fv-hide-sm" aria-hidden="true"></span>
            <a href="{{ $downloadUrl ?? $fileUrl }}" download="{{ $fileName }}" class="fv-btn fv-btn--primary" aria-label="{{ __('Download') }}">
                <i class="fa-solid fa-download" aria-hidden="true"></i>
                <span class="fv-hide-sm">{{ __('Download') }}</span>
            </a>
        @endif
    </nav>
</header>
