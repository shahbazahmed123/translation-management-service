<?php

namespace App\Services;

use App\Models\Translation;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use App\Services\Contracts\TranslationServiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TranslationService implements TranslationServiceInterface
{
    public function __construct(private readonly TranslationRepositoryInterface $repo)
    {
    }

    public function find(int $id): ?Translation
    {
        return $this->repo->find($id);
    }

    public function create(array $data, array $tags = []): Translation
    {
        return $this->repo->create($data, $tags);
    }

    public function update(Translation $translation, array $data, array $tags = []): Translation
    {
        return $this->repo->update($translation, $data, $tags);
    }

    public function delete(Translation $translation): void
    {
        $this->repo->delete($translation);
    }

    public function search(?string $locale, ?string $key, ?string $content, array $tags = [], int $perPage = 50): LengthAwarePaginator
    {
        return $this->repo->search($locale, $key, $content, $tags, $perPage);
    }
}
