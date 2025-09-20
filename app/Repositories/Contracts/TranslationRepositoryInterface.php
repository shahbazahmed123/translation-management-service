<?php

namespace App\Repositories\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface TranslationRepositoryInterface
{
    public function find(int $id): ?Translation;

    public function create(array $data, array $tags = []): Translation;

    public function update(Translation $translation, array $data, array $tags = []): Translation;

    public function delete(Translation $translation): void;

    public function search(?string $locale, ?string $key, ?string $content, array $tags = [], int $perPage = 50): LengthAwarePaginator;

    public function exportByLocale(string $locale, ?array $tags = null, ?string $namespace = null, ?string $group = null): \Generator;
}
