<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly TranslationRepositoryInterface $repo)
    {
    }

    public function byLocale(Request $request, string $locale): StreamedResponse
    {
        $tags = $request->filled('tags') ? array_filter(array_map('trim', explode(',', (string) $request->query('tags')))) : null;
        $namespace = $request->query('namespace');
        $group = $request->query('group');

        // Compute ETag based on latest update for this locale and filters
        $hashBase = DB::table('translations')
            ->when($locale, fn($q) => $q->where('locale', $locale))
            ->when($namespace, fn($q) => $q->where('namespace', $namespace))
            ->when($group, fn($q) => $q->where('group', $group))
            ->max('updated_at');
        $etag = 'W/"tms-'.md5(json_encode([$locale, $tags, $namespace, $group, $hashBase])).'"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response()->noContent(304)->setEtag($etag);
        }

        $generator = $this->repo->exportByLocale($locale, $tags, $namespace, $group);

        $callback = function () use ($generator) {
            echo '{"data":[';
            $first = true;
            foreach ($generator as $item) {
                if (!$first) {
                    echo ',';
                }
                echo json_encode($item, JSON_UNESCAPED_UNICODE);
                $first = false;
            }
            echo ']}';
        };

        return response()->stream($callback, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Cache-Control' => 'public, max-age=0, must-revalidate',
        ])->setEtag($etag);
    }
}
