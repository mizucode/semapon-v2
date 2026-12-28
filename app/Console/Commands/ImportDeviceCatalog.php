<?php

namespace App\Console\Commands;

use App\Models\DeviceCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class ImportDeviceCatalog extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'devices:import
        {path=storage/app/imports/device_specs_gsmarena : Folder containing GSMArena details.json files}
        {--from-year=2017 : Minimum release/announced year to import}
        {--all : Ignore year filter and import all devices}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import smartphone specifications from GSMArena JSON folders into device_catalogs';

    /** @var array<string, string> */
    private const BRAND_MAP = [
        'apple' => 'Apple',
        'samsung' => 'Samsung',
        'xiaomi' => 'Xiaomi',
        'oppo' => 'OPPO',
        'vivo' => 'Vivo',
        'realme' => 'Realme',
        'infinix' => 'Infinix',
        'tecno' => 'Tecno',
        'itel' => 'Itel',
        'google' => 'Google',
        'oneplus' => 'OnePlus',
        'motorola' => 'Motorola',
        'nokia' => 'Nokia',
        'sony' => 'Sony',
        'asus' => 'Asus',
        'huawei' => 'Huawei',
        'honor' => 'Honor',
        'nothing' => 'Nothing',
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $pathArg = (string) $this->argument('path');
        $basePath = is_dir($pathArg) ? $pathArg : base_path($pathArg);

        if (! is_dir($basePath)) {
            $this->error("Directory not found: {$basePath}");

            return self::FAILURE;
        }

        $minYear = (int) $this->option('from-year');
        $importAll = (bool) $this->option('all');

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($basePath));
        $imported = 0;
        $skippedOld = 0;
        $skippedInvalid = 0;

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getFilename() !== 'details.json') {
                continue;
            }

            $raw = file_get_contents($file->getPathname());
            if ($raw === false) {
                $skippedInvalid++;

                continue;
            }

            $decoded = json_decode($raw, true);
            $data = is_array($decoded) ? ($decoded['data'] ?? null) : null;
            if (! is_array($data) || empty($data['model'])) {
                $skippedInvalid++;

                continue;
            }

            $specs = is_array($data['specifications'] ?? null) ? $data['specifications'] : [];
            $year = $this->extractYear(
                (string) ($data['release_date'] ?? ''),
                (string) ($specs['Launch']['Announced'] ?? ''),
                (string) ($specs['Launch']['Status'] ?? '')
            );

            if (! $importAll && $year !== null && $year < $minYear) {
                $skippedOld++;

                continue;
            }

            $brand = $this->resolveBrand($file->getPathname(), (string) $data['model']);
            $modelName = $this->cleanModelName((string) $data['model'], $brand);

            if ($brand === '' || $modelName === '') {
                $skippedInvalid++;

                continue;
            }

            $chipset = $this->cleanText((string) ($specs['Platform']['Chipset'] ?? ''));
            $specsSummary = $this->buildSpecsSummary($specs);
            $colors = $this->parseColors((string) ($specs['Misc']['Colors'] ?? ''));
            $variants = $this->parseVariants((string) ($specs['Memory']['Internal'] ?? ''));

            DeviceCatalog::updateOrCreate(
                [
                    'store_id' => null,
                    'brand' => $brand,
                    'model_name' => $modelName,
                ],
                [
                    'chipset' => $chipset !== '' ? Str::limit($chipset, 250, '') : null,
                    'specs_summary' => $specsSummary !== '' ? $specsSummary : null,
                    'default_colors' => ! empty($colors) ? $colors : null,
                    'default_variants' => ! empty($variants) ? $variants : null,
                    'is_verified' => true,
                ]
            );

            $imported++;
        }

        $this->info("Import selesai: {$imported} perangkat disimpan/diperbarui, {$skippedOld} dilewati (< {$minYear}), {$skippedInvalid} tidak valid.");

        return self::SUCCESS;
    }

    private function extractYear(string ...$sources): ?int
    {
        foreach ($sources as $source) {
            if (preg_match('/\b(19\d{2}|20\d{2})\b/', $source, $match)) {
                return (int) $match[1];
            }
        }

        return null;
    }

    private function resolveBrand(string $filePath, string $fullModel): string
    {
        $normalized = str_replace('\\', '/', $filePath);
        if (preg_match('/\/([a-z0-9]+)-phones-\d+\//i', $normalized, $match)) {
            $slug = strtolower($match[1]);

            return self::BRAND_MAP[$slug] ?? ucfirst($slug);
        }

        $firstWord = strtok(trim($fullModel), ' ') ?: '';
        $slug = strtolower($firstWord);

        return self::BRAND_MAP[$slug] ?? $firstWord;
    }

    private function cleanModelName(string $fullModel, string $brand): string
    {
        $model = $this->cleanText($fullModel);
        $prefix = preg_quote($brand, '/');
        $stripped = preg_replace('/^'.$prefix.'\s+/i', '', $model);

        return trim((string) ($stripped ?: $model));
    }

    private function buildSpecsSummary(array $specs): string
    {
        $parts = [];

        $displaySize = $this->cleanText((string) ($specs['Display']['Size'] ?? ''));
        $displayType = $this->cleanText((string) ($specs['Display']['Type'] ?? ''));

        if (preg_match('/(\d+(?:\.\d+)?)\s*inches/i', $displaySize, $m)) {
            $shortType = trim(explode(',', $displayType)[0]);
            $parts[] = trim($m[1].'" '.$shortType);
        } elseif ($displayType !== '') {
            $parts[] = trim(explode(',', $displayType)[0]);
        }

        $battery = $this->cleanText((string) ($specs['Battery']['Type'] ?? ''));
        if (preg_match('/(\d{3,5}\s*mAh)/i', $battery, $m)) {
            $parts[] = $m[1];
        }

        return Str::limit(implode(', ', array_filter($parts)), 255, '');
    }

    /**
     * @return list<string>
     */
    private function parseColors(string $rawColors): array
    {
        $clean = $this->cleanText($rawColors);
        if ($clean === '') {
            return [];
        }

        $items = array_map('trim', explode(',', $clean));
        $items = array_values(array_unique(array_filter($items, fn (string $c): bool => $c !== '' && strlen($c) <= 40)));

        return array_slice($items, 0, 10);
    }

    /**
     * @return list<string>
     */
    private function parseVariants(string $rawInternal): array
    {
        $clean = $this->cleanText($rawInternal);
        if ($clean === '') {
            return [];
        }

        $variants = [];
        foreach (explode(',', $clean) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') {
                continue;
            }

            if (preg_match('/(\d+)\s*(GB|TB)\s+(\d+)\s*GB\s*RAM/i', $chunk, $m)) {
                $romUnit = strtoupper($m[2]);
                $variants[] = "{$m[3]}/{$m[1]} {$romUnit}";
            } elseif (preg_match('/(\d+)\s*GB\s*RAM\s+(\d+)\s*(GB|TB)/i', $chunk, $m)) {
                $romUnit = strtoupper($m[3]);
                $variants[] = "{$m[1]}/{$m[2]} {$romUnit}";
            } elseif (preg_match('/(\d+)\s*(GB|TB)/i', $chunk, $m)) {
                $variants[] = $m[1].' '.strtoupper($m[2]);
            }
        }

        return array_values(array_unique($variants));
    }

    private function cleanText(string $value): string
    {
        $decoded = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/', ' ', $decoded));
    }
}
