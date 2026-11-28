<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class I18nCheck extends Command
{
    protected $signature = 'i18n:check';

    protected $description = 'Memeriksa paritas kunci bahasa id/en, berkas panduan, dan view legal per bahasa';

    /** @var array<int, string> */
    private array $problems = [];

    public function handle(): int
    {
        $this->checkLangKeys();
        $this->checkGuideFiles();
        $this->checkLegalViews();

        if ($this->problems === []) {
            $this->info('i18n:check bersih — id dan en sinkron.');

            return self::SUCCESS;
        }

        foreach ($this->problems as $problem) {
            $this->error($problem);
        }

        $this->newLine();
        $this->error(count($this->problems). ' masalah ditemukan.');

        return self::FAILURE;
    }

    private function checkLangKeys(): void
    {
        $idKeys = $this->flattenLang('id');
        $enKeys = $this->flattenLang('en');

        foreach ($idKeys as $key) {
            if (! in_array($key, $enKeys, true)) {
                $this->problems[] = "lang/en kehilangan kunci: {$key}";
            }
        }

        foreach ($enKeys as $key) {
            if (! in_array($key, $idKeys, true)) {
                $this->problems[] = "lang/id kehilangan kunci: {$key}";
            }
        }

        $this->info(sprintf('Bahasa: %d kunci id, %d kunci en.', count($idKeys), count($enKeys)));
    }

    /**
     * @return array<int, string>
     */
    private function flattenLang(string $locale): array
    {
        $base = base_path("lang/{$locale}");

        if (! is_dir($base)) {
            $this->problems[] = "Folder bahasa tidak ada: lang/{$locale}";

            return [];
        }

        $keys = [];

        foreach (File::allFiles($base) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = str_replace('\\', '/', $file->getPathname());
            $group = substr($relative, strpos($relative, "lang/{$locale}/") + strlen("lang/{$locale}/"));
            $group = preg_replace('/\.php$/', '', $group);
            $group = str_replace('/', '.', $group);

            $data = File::getRequire($file->getPathname());
            $keys = array_merge($keys, $this->flatten($group, $data));
        }

        sort($keys);

        return $keys;
    }

    /**
     * @return array<int, string>
     */
    private function flatten(string $prefix, array $data): array
    {
        $keys = [];

        foreach ($data as $key => $value) {
            $full = "{$prefix}.{$key}";

            if (is_array($value)) {
                $keys = array_merge($keys, $this->flatten($full, $value));
            } else {
                $keys[] = $full;
            }
        }

        return $keys;
    }

    private function checkGuideFiles(): void
    {
        $idDir = resource_path('guides/id');
        $enDir = resource_path('guides/en');

        if (! is_dir($idDir) && ! is_dir($enDir)) {
            $this->info('Panduan: folder guides belum dibuat, dilewati.');

            return;
        }

        $idFiles = $this->markdownFiles($idDir);
        $enFiles = $this->markdownFiles($enDir);

        foreach ($idFiles as $file) {
            if (! in_array($file, $enFiles, true)) {
                $this->problems[] = "resources/guides/en kehilangan berkas: {$file}";
            }
        }

        foreach ($enFiles as $file) {
            if (! in_array($file, $idFiles, true)) {
                $this->problems[] = "resources/guides/id kehilangan berkas: {$file}";
            }
        }

        $this->info(sprintf('Panduan: %d berkas id, %d berkas en.', count($idFiles), count($enFiles)));
    }

    /**
     * @return array<int, string>
     */
    private function markdownFiles(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $files = [];

        foreach (File::files($dir) as $file) {
            if ($file->getExtension() === 'md') {
                $files[] = $file->getFilename();
            }
        }

        sort($files);

        return $files;
    }

    private function checkLegalViews(): void
    {
        $idDir = resource_path('views/landing/legal/id');
        $enDir = resource_path('views/landing/legal/en');

        if (! is_dir($idDir) && ! is_dir($enDir)) {
            $this->info('Legal: view per bahasa belum dibuat, dilewati.');

            return;
        }

        $idViews = $this->bladeFiles($idDir);
        $enViews = $this->bladeFiles($enDir);

        foreach ($idViews as $view) {
            if (! in_array($view, $enViews, true)) {
                $this->problems[] = "view legal en kehilangan: {$view}";
            }
        }

        foreach ($enViews as $view) {
            if (! in_array($view, $idViews, true)) {
                $this->problems[] = "view legal id kehilangan: {$view}";
            }
        }

        $this->info(sprintf('Legal: %d view id, %d view en.', count($idViews), count($enViews)));
    }

    /**
     * @return array<int, string>
     */
    private function bladeFiles(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $files = [];

        foreach (File::files($dir) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $files[] = $file->getFilename();
            }
        }

        sort($files);

        return $files;
    }
}
