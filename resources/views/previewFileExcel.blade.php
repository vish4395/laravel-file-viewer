<?php $page_title = $fileName; ?>
@extends('laravel-file-viewer::layouts.blank_app_no_logo')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/luckysheet/plugins/css/pluginsCss.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/luckysheet/plugins/plugins.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/luckysheet/css/luckysheet.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/laravel-file-viewer/luckysheet/assets/iconfont/iconfont.css') }}">
@endpush

@section('content')
<div class="fv-app">
    @include('laravel-file-viewer::previewFileDetails')

    <main class="fv-main">
        <div class="fv-stage" id="fv-excel-stage" style="background:#fff">
            <div id="ls-wrap" style="position:absolute;inset:0" hidden>
                <div id="luckysheet" style="position:absolute;width:100%;height:100%;"></div>
            </div>
        </div>
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/laravel-file-viewer/luckysheet/plugins/js/plugin.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/luckysheet/luckysheet.umd.js') }}"></script>
<script src="{{ asset('vendor/laravel-file-viewer/luckyexcel/luckyexcel.umd.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var UI = window.FileViewerUI;
    var stage = document.getElementById('fv-excel-stage');
    var fileUrl = @json($fileUrl);
    var downloadUrl = @json($downloadUrl ?? $fileUrl);
    UI.state(stage, 'loading', { title: @json(__('Loading spreadsheet…')) });

    function failed() {
        UI.state(stage, 'error', {
            title: @json(__('This spreadsheet could not be displayed')),
            text: @json(__('The file may be damaged or use features the browser renderer does not support. You can still download it.')),
            retry: function () { window.location.reload(); },
            download: downloadUrl
        });
    }

    fetch(fileUrl)
        .then(function (r) {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.arrayBuffer();
        })
        .then(function (buf) {
            var file = new File([buf], 'spreadsheet.xlsx', {
                type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            });

            LuckyExcel.transformExcelToLucky(file, function (exportJson) {
                if (!exportJson || !exportJson.sheets || !exportJson.sheets.length) {
                    UI.state(stage, 'empty', { title: @json(__('This spreadsheet has no sheets.')), icon: 'fa-table' });
                    return;
                }

                UI.state(stage, false);
                document.getElementById('ls-wrap').hidden = false;
                UI.meta('sheets', exportJson.sheets.length + ' ' + (exportJson.sheets.length === 1 ? @json(__('sheet')) : @json(__('sheets'))));

                luckysheet.create({
                    container:              'luckysheet',
                    data:                   exportJson.sheets,
                    title:                  (exportJson.info && exportJson.info.name) || 'Spreadsheet',
                    lang:                   'en',
                    showtoolbar:            false,
                    showinfobar:            false,
                    showstatisticBar:       false,
                    sheetBottomConfig:      false,
                    allowEdit:              false,
                    enableAddRow:           false,
                    enableAddCol:           false,
                    showsheetbar:           true,
                    showConfigWindowResize: false,
                });
            });
        })
        .catch(failed);
});
</script>
@endpush
