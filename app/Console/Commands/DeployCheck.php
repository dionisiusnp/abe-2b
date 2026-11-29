<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Pemeriksaan pra-deploy (Section 10.1). Semua butir yang bisa diperiksa dari
 * dalam aplikasi dijalankan di sini, supaya kesalahan konfigurasi ketahuan
 * sebelum domain dibuka — bukan setelah pengguna pertama masuk.
 *
 * Butir yang hanya bisa diperiksa di cPanel (document root, SSL, cron,
 * versi PHP di panel) tetap dicatat di `docs/deployment.md`.
 */
class DeployCheck extends Command
{
    protected $signature = 'deploy:check {--production : Anggap pemeriksaan ini untuk server produksi}';

    protected $description = 'Memeriksa kesiapan konfigurasi sebelum deploy (Section 10.1)';

    /** @var list<array{0: string, 1: string, 2: string}> */
    private array $rows = [];

    private int $failures = 0;

    private int $warnings = 0;

    public function handle(): int
    {
        $production = (bool) $this->option('production');

        $this->checkEnvironment($production);
        $this->checkSecrets();
        $this->checkLegal();
        $this->checkAssets();
        $this->checkRuntime();
        $this->checkStorage();
        $this->checkQueue();

        $this->newLine();
        $this->table(['Status', 'Butir', 'Keterangan'], $this->rows);

        $this->newLine();

        if ($this->failures > 0) {
            $this->error("{$this->failures} butir gagal, {$this->warnings} peringatan. Perbaiki sebelum deploy.");

            return self::FAILURE;
        }

        if ($this->warnings > 0) {
            $this->markWarn("Semua butir wajib lulus. {$this->warnings} peringatan perlu ditinjau.");
        } else {
            $this->info('deploy:check bersih.');
        }

        return self::SUCCESS;
    }

    private function checkEnvironment(bool $production): void
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');

        if ($production) {
            $this->assert($env === 'production', 'APP_ENV', "nilai saat ini: {$env}", 'production');
            $this->assert($debug === false, 'APP_DEBUG', 'harus false di produksi', 'false');
        } else {
            $this->markNote('APP_ENV', "nilai saat ini: {$env}");
            $this->markNote('APP_DEBUG', $debug ? 'true (jangan dipakai di produksi)' : 'false');
        }

        $key = (string) config('app.key');
        $this->assert($key !== '', 'APP_KEY', 'wajib terisi; kehilangan kunci ini membuat data terenkripsi tidak terbaca', 'terisi');

        $this->assert(
            in_array(config('app.locale'), config('app.supported_locales'), true),
            'APP_LOCALE',
            'nilai saat ini: '.config('app.locale'),
            implode('/', config('app.supported_locales')),
        );

        $this->assert(
            config('app.timezone') === 'UTC',
            'APP_TIMEZONE',
            'penyimpanan wajib UTC (Section 14.9), nilai saat ini: '.config('app.timezone'),
            'UTC',
        );

        $display = (string) config('app.display_timezone');
        $this->assert(
            in_array($display, config('app.timezone_choices'), true),
            'DEFAULT_DISPLAY_TIMEZONE',
            "nilai saat ini: {$display}",
            'salah satu pilihan di config/app.php',
        );

        $version = app_version();
        $this->assert($version !== '0.0.0', 'APP_VERSION', 'format MAJOR.MINOR.PATCH, nilai saat ini: '.(string) config('app.version'), 'mis. 1.0.0');

        $url = (string) config('app.url');
        $https = Str::startsWith($url, 'https://');
        $localHost = Str::contains($url, ['localhost', '127.0.0.1', '.test']);

        if ($production) {
            $this->assert($https && ! $localHost, 'APP_URL', "nilai saat ini: {$url}", 'https://domain-produksi');
        } else {
            $this->markNote('APP_URL', "nilai saat ini: {$url}");
        }

        $this->assert(
            (string) config('logging.default') === 'daily',
            'LOG_CHANNEL',
            'pakai daily agar log tidak membesar tanpa batas, nilai saat ini: '.config('logging.default'),
            'daily',
        );

        $days = (int) config('logging.channels.daily.max_files');
        $this->assert($days > 0 && $days <= 30, 'LOG_DAILY_DAYS', "nilai saat ini: {$days}", '1-30');
    }

    private function checkSecrets(): void
    {
        $email = (string) config('auth.superadmin.email');
        $password = (string) config('auth.superadmin.password');

        $this->assert($email !== '', 'SUPERADMIN_EMAIL', 'wajib diisi agar seeder membuat superadmin', 'email unik per deployment');
        $this->assert($password !== '', 'SUPERADMIN_PASSWORD', 'wajib diisi; akun wajib mengganti password saat login pertama', 'password kuat unik');

        $placeholder = ['ChangeMe-Strong-Pass1!', 'password', 'secret'];

        if (in_array($password, $placeholder, true)) {
            // Nilai contoh masih wajar di mesin pengembang; di produksi ini
            // berarti superadmin pertama memakai kata sandi publik.
            $this->option('production')
                ? $this->markFail('SUPERADMIN_PASSWORD', 'masih memakai nilai contoh; ganti sebelum seeder produksi dijalankan')
                : $this->markWarn('SUPERADMIN_PASSWORD', 'masih memakai nilai contoh; wajib diganti sebelum seeder produksi');
        } elseif (mb_strlen($password) < 12) {
            $this->markWarn('SUPERADMIN_PASSWORD', 'kurang dari 12 karakter');
        } else {
            $this->markPass('SUPERADMIN_PASSWORD', 'tidak memakai nilai contoh');
        }

        if (Str::endsWith($email, ['@example.test', '@example.com'])) {
            $this->markWarn('SUPERADMIN_EMAIL', 'memakai domain contoh; ganti dengan email nyata');
        }

        $this->assert(
            File::exists(base_path('.gitignore')) && Str::contains(File::get(base_path('.gitignore')), '.env'),
            '.gitignore',
            '.env wajib diabaikan agar kredensial tidak masuk repo',
            'memuat .env',
        );
    }

    private function checkLegal(): void
    {
        $required = [
            'SUPPORT_EMAIL' => config('legal.support_email'),
            'LEGAL_ENTITY_NAME' => config('legal.entity_name'),
            'LEGAL_GOVERNING_COUNTRY' => config('legal.governing_country'),
            'LEGAL_VERSION' => config('legal.version'),
            'LEGAL_EFFECTIVE_DATE' => config('legal.effective_date'),
            'SLA_VERSION' => config('legal.sla.version'),
            'SLA_EFFECTIVE_DATE' => config('legal.sla.effective_date'),
        ];

        foreach ($required as $key => $value) {
            $this->assert(
                is_string($value) && trim($value) !== '',
                $key,
                'nilai kosong membuat halaman legal menampilkan placeholder (Section 12.3)',
                'terisi',
            );
        }

        $support = (string) config('legal.support_email');

        if ($support !== '' && ! filter_var($support, FILTER_VALIDATE_EMAIL)) {
            $this->markFail('SUPPORT_EMAIL', "bukan alamat email yang valid: {$support}");
        }

        $sla = (string) config('legal.sla.uptime_target');
        $this->markNote('SLA_UPTIME_TARGET', $sla === '' ? 'kosong = upaya terbaik tanpa persentase (boleh)' : $sla);

        $this->assert(
            ! config('legal.sla.credit_enabled'),
            'SLA_CREDIT_ENABLED',
            'project free tidak boleh menjanjikan kompensasi',
            'false',
        );
    }

    private function checkAssets(): void
    {
        $manifest = public_path('build/manifest.json');
        $this->assert(File::exists($manifest), 'public/build/manifest.json', 'wajib ikut ter-upload; tanpa ini @vite melempar error 500', 'ada');

        if (File::exists($manifest)) {
            $data = json_decode((string) File::get($manifest), true);

            if (! is_array($data) || $data === []) {
                $this->markFail('public/build/manifest.json', 'isi tidak terbaca sebagai JSON objek');
            } else {
                $this->markPass('public/build/manifest.json', count($data).' entri aset');
            }
        }

        $fonts = [
            'inter-latin.woff2',
            'plus-jakarta-sans-latin.woff2',
        ];

        foreach ($fonts as $font) {
            $this->assert(
                File::exists(public_path("fonts/{$font}")),
                "public/fonts/{$font}",
                'font lokal wajib ada; tanpa ini tipografi jatuh ke font sistem (Section 11.3)',
                'ada',
            );
        }

        // SweetAlert2 dan Alpine harus ikut bundle, bukan dari CDN.
        $bundled = File::glob(public_path('build/assets/app-*.js'));
        $this->assert($bundled !== [], 'bundle JS', 'hasil npm run build wajib ikut ter-upload', 'ada');

        if ($bundled !== []) {
            $contents = (string) File::get($bundled[0]);
            $hasSwal = Str::contains($contents, 'swal2');
            $hasAlpine = Str::contains($contents, 'Alpine');

            $this->assert($hasSwal, 'SweetAlert2 ter-bundle', 'tidak boleh memuat dari CDN (Section 11.6.A)', 'ada di bundle');
            $this->assert($hasAlpine, 'Alpine ter-bundle', 'komponen panel membutuhkan Alpine', 'ada di bundle');
        }
    }

    private function checkRuntime(): void
    {
        $required = [
            'bcmath', 'ctype', 'curl', 'fileinfo', 'gd', 'mbstring',
            'openssl', 'pdo_mysql', 'tokenizer', 'xml', 'zip',
        ];

        $missing = array_values(array_filter(
            $required,
            fn (string $extension): bool => ! extension_loaded($extension),
        ));

        if ($missing === []) {
            $this->markPass('Ekstensi PHP', count($required).' ekstensi wajib tersedia');
        } else {
            $this->markFail('Ekstensi PHP', 'belum aktif: '.implode(', ', $missing).' — aktifkan di cPanel (Select PHP Version)');
        }

        if (extension_loaded('intl')) {
            $this->markNote('intl', 'tersedia');
        } else {
            $this->markWarn('intl', 'tidak tersedia; format waktu memakai fallback (Section 14.6)');
        }

        $this->assert(PHP_VERSION_ID >= 80300, 'Versi PHP', 'saat ini '.PHP_VERSION, '>= 8.3');

        $limit = (string) ini_get('upload_max_filesize');
        $post = (string) ini_get('post_max_size');
        $this->markNote('Batas upload server', "upload_max_filesize={$limit}, post_max_size={$post}");

        if ($this->toBytes($limit) > 0 && $this->toBytes($limit) < 2 * 1024 * 1024) {
            $this->markWarn('upload_max_filesize', "{$limit} lebih kecil dari batas foto 2048 KB; unggahan akan ditolak server");
        }
    }

    private function checkStorage(): void
    {
        $link = public_path('storage');

        // Windows memakai junction, bukan symlink POSIX; `is_dir` tanpa
        // pemisah di belakang gagal pada junction, jadi realpath dipakai.
        if (is_link($link) || (realpath($link) !== false && is_dir($link.DIRECTORY_SEPARATOR))) {
            $this->markPass('public/storage', 'symlink tersedia');
        } else {
            $this->markFail('public/storage', 'jalankan php artisan storage:link; tanpa ini foto kasus tidak tampil');
        }

        $this->markNote('Disk foto', (string) config('filesystems.default'));

        foreach (['storage', 'storage/app', 'storage/framework', 'storage/logs', 'bootstrap/cache'] as $dir) {
            $path = base_path($dir);

            if (! File::isDirectory($path)) {
                $this->markFail($dir, 'folder tidak ada');

                continue;
            }

            if (! is_writable($path)) {
                $this->markFail($dir, 'folder tidak dapat ditulis proses PHP');
            } else {
                $this->markPass($dir, 'dapat ditulis');
            }
        }
    }

    private function checkQueue(): void
    {
        $runner = (string) config('queue.runner');
        $connection = (string) config('queue.default');

        $this->markNote('QUEUE_CONNECTION', $connection);
        $this->markNote('QUEUE_RUNNER', $runner);

        $this->assert(
            in_array($runner, ['scheduler', 'daemon'], true),
            'QUEUE_RUNNER',
            'shared hosting memakai scheduler (cron schedule:run memicu queue:work)',
            'scheduler',
        );

        if ($connection === 'database') {
            $this->markNote('Tabel antrian', 'wajib ada: jobs, job_batches, failed_jobs');
        }

        $this->markNote('Cron wajib', '* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1');
    }

    private function assert(bool $condition, string $item, string $detail, string $expected): void
    {
        $condition
            ? $this->markPass($item, $expected)
            : $this->markFail($item, $detail);
    }

    private function markPass(string $item, string $detail): void
    {
        $this->rows[] = ['<fg=green>lulus</>', $item, $detail];
    }

    private function markFail(string $item, string $detail): void
    {
        $this->failures++;
        $this->rows[] = ['<fg=red>gagal</>', $item, $detail];
    }

    private function markWarn(string $item, string $detail): void
    {
        $this->warnings++;
        $this->rows[] = ['<fg=yellow>tinjau</>', $item, $detail];
    }

    private function markNote(string $item, string $detail): void
    {
        $this->rows[] = ['info', $item, $detail];
    }

    /** "2M" → byte. Nilai tanpa akhiran dianggap byte. */
    private function toBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
