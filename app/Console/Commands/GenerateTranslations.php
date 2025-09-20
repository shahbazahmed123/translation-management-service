<?php

namespace App\Console\Commands;

use App\Models\Tag;
use App\Models\Translation;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class GenerateTranslations extends Command
{
    protected $signature = 'tms:generate {count=100000} {--attach-tags} {--batch=1000} {--auto}';

    protected $description = 'Generate a large number of translation records for performance testing';

    public function handle(): int
    {
        $count = (int) $this->argument('count');
        $attachTags = (bool) $this->option('attach-tags');

        $this->info("Generating {$count} translations...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        $batchSize = max(100, (int) $this->option('batch') ?: 1000);
        $created = 0;
        $now = now();
        $tagIds = [];
        if ($attachTags) {
            $tagIds = Tag::pluck('id')->all();
        }
        $auto = (bool) $this->option('auto');
        $memLimit = $this->memoryLimitBytes();
        $memHighWater = 0.70; // 70% usage threshold to shrink batch
        $memLowWater  = 0.40; // 40% usage threshold to gently grow batch

        while ($created < $count) {
            $left = $count - $created;
            $take = min($batchSize, $left);

            // Generate and insert in small micro-chunks to minimize memory
            $genChunk = min(200, $take); // micro-chunk size
            $insertedThisBatch = 0;

            while ($insertedThisBatch < $take) {
                $cur = min($genChunk, $take - $insertedThisBatch);

                // Generate a micro-chunk of rows
                $rows = Translation::factory()->count($cur)->make()->map(function ($m) use ($now) {
                    $arr = $m->toArray();
                    $arr['created_at'] = $now;
                    $arr['updated_at'] = $now;
                    return $arr;
                })->all();

                // Dedupe inside micro-chunk for safety
                $seen = [];
                $rows = array_values(array_filter($rows, function ($row) use (&$seen) {
                    $k = $row['t_key'].'|'.$row['locale'];
                    if (isset($seen[$k])) return false;
                    $seen[$k] = true;
                    return true;
                }));

                if (!empty($rows)) {
                    DB::table('translations')->insert($rows);

                    if ($attachTags && !empty($tagIds)) {
                        $firstId = (int) DB::getPdo()->lastInsertId();
                        if ($firstId > 0) {
                            $endId = $firstId + count($rows) - 1;
                            // Build and insert pivot rows in small chunks
                            $pivotChunk = [];
                            $pivotChunkSize = 1000;
                            for ($tid = $firstId; $tid <= $endId; $tid++) {
                                $countTags = min(3, max(1, count($tagIds)));
                                $num = random_int(1, $countTags);
                                $randKeys = (array) array_rand($tagIds, $num);
                                foreach ($randKeys as $rk) {
                                    $pivotChunk[] = [
                                        'tag_id' => $tagIds[$rk],
                                        'translation_id' => $tid,
                                        'created_at' => $now,
                                        'updated_at' => $now,
                                    ];
                                }
                                if (count($pivotChunk) >= $pivotChunkSize) {
                                    DB::table('tag_translation')->insert($pivotChunk);
                                    $pivotChunk = [];
                                }
                            }
                            if (!empty($pivotChunk)) {
                                DB::table('tag_translation')->insert($pivotChunk);
                            }
                        }
                    }

                    $inserted = count($rows);
                    $created += $inserted;
                    $insertedThisBatch += $inserted;
                    $bar->advance($inserted);
                }

                unset($rows, $seen, $pivotChunk);
                gc_collect_cycles();
            }

            // Adaptive batch tuning based on memory usage
            if ($auto && $memLimit > 0) {
                $usage = memory_get_usage(true);
                $ratio = $usage / $memLimit;
                if ($ratio > $memHighWater) {
                    // Decrease batch size by 25%
                    $batchSize = max(100, (int) floor($batchSize * 0.75));
                } elseif ($ratio < $memLowWater && $batchSize < 4000) {
                    // Gently increase by 10%
                    $batchSize = min(4000, (int) ceil($batchSize * 1.10));
                }
            }
        }

        $bar->finish();
        $this->newLine();
        $this->info('Done.');

        return self::SUCCESS;
    }

    private function memoryLimitBytes(): int
    {
        $val = ini_get('memory_limit');
        if ($val === false || $val === '' || $val === '-1') {
            return -1;
        }
        $unit = strtolower(substr($val, -1));
        $n = (int) $val;
        return match ($unit) {
            'g' => $n * 1024 * 1024 * 1024,
            'm' => $n * 1024 * 1024,
            'k' => $n * 1024,
            default => (int) $val,
        };
    }
}
