<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Models\Translation;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Http\Request;

class TranslationController extends Controller
{
    public function __construct(private readonly TranslationServiceInterface $service)
    {
    }

    public function index(Request $request)
    {
        $tags = $request->filled('tags') ? array_filter(array_map('trim', explode(',', $request->string('tags')))) : [];
        $perPage = min(200, max(1, (int) $request->query('per_page', 50)));
        $result = $this->service->search(
            $request->query('locale'),
            $request->query('key'),
            $request->query('content'),
            $tags,
            $perPage
        );
        return response()->json($result);
    }

    public function store(StoreTranslationRequest $request)
    {
        $data = $request->validated();
        $tags = $data['tags'] ?? [];
        unset($data['tags']);
        $translation = $this->service->create($data, $tags);
        return response()->json($translation, 201);
    }

    public function show(Translation $translation)
    {
        return response()->json($translation->load('tags'));
    }

    public function update(UpdateTranslationRequest $request, Translation $translation)
    {
        $data = $request->validated();
        $tags = $data['tags'] ?? [];
        // Safety: do not allow changing unique pair (t_key, locale) via PATCH
        unset($data['t_key'], $data['locale']);
        // if tags is not provided, do not modify tags
        $translation = $this->service->update($translation, $data, $request->has('tags') ? $tags : []);
        return response()->json($translation);
    }

    public function destroy(Translation $translation)
    {
        $this->service->delete($translation);
        return response()->json(status: 204);
    }
}
