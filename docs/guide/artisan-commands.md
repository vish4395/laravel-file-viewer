[← Documentation](../README.md)

# Artisan commands

| Command | Purpose |
|---|---|
| `file-viewer:install` | Publish the viewer assets (and optionally config and views) |
| `file-viewer:doctor` | Check the installation |
| `file-viewer:formats` | List active viewers |
| `file-viewer:clear-cache` | Delete temporary copies, conversions and thumbnails |

## `file-viewer:install`

```bash
php artisan file-viewer:install            # assets → public/vendor/laravel-file-viewer
php artisan file-viewer:install --config   # also config/laravel-file-viewer.php
php artisan file-viewer:install --views    # also resources/views/vendor/laravel-file-viewer
```

Run it after every package update, ideally in your deploy script, so browsers get the scripts that match the package version.

## `file-viewer:doctor`

```bash
php artisan file-viewer:doctor
```

Checks PHP and Laravel versions, `APP_KEY`, published assets (missing or out of date), routes, disks, the gate, privacy-relevant options such as the Google fallback, the temporary disk, remote URL settings and which conversion programs are installed. It never prints credentials and exits with an error code when something is wrong:

```yaml
# a deploy step
- php artisan file-viewer:install
- php artisan file-viewer:doctor
```

## `file-viewer:formats`

```bash
php artisan file-viewer:formats
```

A table of every active renderer with its priority, extensions and MIME types, including your custom ones, and what happens to other files (download page or Google viewer).

## `file-viewer:clear-cache`

```bash
php artisan file-viewer:clear-cache              # use the configured ages
php artisan file-viewer:clear-cache --hours=6    # delete anything older than 6 hours
php artisan file-viewer:clear-cache --all        # delete everything
```

Deletes:

- copies made by `fromFile()` older than `sources.temporary_ttl` hours (24);
- converted files and thumbnails older than `conversion.cache_ttl` hours (168).

Schedule it:

```php
// routes/console.php
use Illuminate\Support\Facades\Schedule;

Schedule::command('file-viewer:clear-cache')->hourly();
```

Next: [Troubleshooting](troubleshooting.md)
