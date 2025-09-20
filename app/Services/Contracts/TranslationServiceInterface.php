<?php

namespace App\Services\Contracts;

use App\Models\Translation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TranslationServiceInterface
{
    public function find(int $id): ?Translation;
    public function create(array $data, array $tags = []): Translation;
    public function update(Translation $translation, array $data, array $tags = []): Translation;
    public function delete(Translation $translation): void;
    public function search(?string $locale, ?string $key, ?string $content, array $tags = [], int $perPage = 50): LengthAwarePaginator;
}
