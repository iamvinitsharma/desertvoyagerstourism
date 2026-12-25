<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Website backups made from the admin: one zip per backup holding
 *  - database.sql: every table (structure + data), except caches, sessions and queues
 *  - media/…: uploaded photos and files (storage/app/public)
 * Stored privately in storage/app/backups. Hostinger's own daily backups (hPanel) remain the safety net.
 */
class BackupService
{
    private const SKIP_DATA = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs'];

    public function dir(): string
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);
        return $dir;
    }

    /** @return array<int, array{name: string, size: int, created: int}> newest first */
    public function list(): array
    {
        return collect(File::files($this->dir()))
            ->filter(fn ($f) => $f->getExtension() === 'zip')
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'created' => $f->getMTime()])
            ->sortByDesc('created')->values()->all();
    }

    public function path(string $name): string
    {
        $name = basename($name);
        $path = $this->dir() . DIRECTORY_SEPARATOR . $name;
        if (! preg_match('/^backup-[\w-]+\.zip$/', $name) || ! is_file($path)) throw new RuntimeException('Backup not found');
        return $path;
    }

    public function create(bool $withMedia = true): string
    {
        $name = 'backup-' . now()->format('Y-m-d-His') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($this->dir() . DIRECTORY_SEPARATOR . $name, ZipArchive::CREATE) !== true) throw new RuntimeException('Cannot create the backup file');

        $zip->addFromString('database.sql', $this->dumpDatabase());
        if ($withMedia) {
            $root = storage_path('app/public');
            foreach (File::exists($root) ? File::allFiles($root) : [] as $f) {
                $zip->addFile($f->getPathname(), 'media/' . str_replace('\\', '/', $f->getRelativePathname()));
            }
        }
        $zip->addFromString('README.txt', "Desert Voyagers website backup, " . now()->toDayDateTimeString() . "\n"
            . "database.sql: import in phpMyAdmin, or use Restore in the admin (Settings > Backups).\n"
            . "media/: copy into storage/app/public on the server.\n");
        $zip->close();

        return $name;
    }

    /** Replaces the database with the backup's database.sql (and puts back uploaded files). */
    public function restore(string $name, bool $withMedia = true): void
    {
        $zip = new ZipArchive();
        if ($zip->open($this->path($name)) !== true) throw new RuntimeException('Cannot open the backup');
        $sql = $zip->getFromName('database.sql');
        if ($sql === false) throw new RuntimeException('This backup has no database.sql');

        // Safety copy of the current state first
        $this->create(false);

        DB::unprepared($sql);

        if ($withMedia) {
            $root = storage_path('app/public');
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->getNameIndex($i);
                if (! str_starts_with($entry, 'media/') || str_ends_with($entry, '/') || str_contains($entry, '..')) continue;
                $target = $root . '/' . substr($entry, 6);
                File::ensureDirectoryExists(dirname($target));
                file_put_contents($target, $zip->getFromIndex($i));
            }
        }
        $zip->close();
    }

    public function delete(string $name): void
    {
        File::delete($this->path($name));
    }

    private function dumpDatabase(): string
    {
        $pdo = DB::connection()->getPdo();
        $out = "-- Desert Voyagers backup " . now()->toDateTimeString() . "\nSET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n\n";
        foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $row) {
            $table = array_values((array) $row)[0];
            $create = array_values((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"))[1];
            $out .= "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n";
            if (in_array($table, self::SKIP_DATA, true)) { $out .= "\n"; continue; }

            foreach (DB::table($table)->orderByRaw('1')->lazy(500) as $r) {
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $r);
                $out .= "INSERT INTO `{$table}` (`" . implode('`,`', array_keys((array) $r)) . "`) VALUES (" . implode(',', $vals) . ");\n";
            }
            $out .= "\n";
        }
        return $out . "SET FOREIGN_KEY_CHECKS=1;\n";
    }
}
