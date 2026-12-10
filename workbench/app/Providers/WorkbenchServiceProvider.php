<?php

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Files dropped into workbench/samples are listed on the demo page.
        config()->set('filesystems.disks.samples', [
            'driver' => 'local',
            'root' => dirname(__DIR__, 2).'/samples',
            'throw' => false,
        ]);
        config()->set('laravel-file-viewer.default_disk', 'samples');

        // Demo only: conversion on, so PDF thumbnails work with poppler's pdftoppm when it is installed.
        // Formats whose converter (LibreOffice, FFmpeg, ImageMagick) is missing get the download page.
        config()->set('laravel-file-viewer.conversion.enabled', true);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(dirname(__DIR__, 2).'/resources/views', 'demo');
    }
}
