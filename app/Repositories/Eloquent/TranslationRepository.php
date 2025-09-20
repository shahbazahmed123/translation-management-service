<?php

namespace App\Repositories\Eloquent;

use App\Models\Tag;
use App\Models\Translation;
use App\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

class TranslationRepository implements TranslationRepositoryInterface
{
    protected function baseQuery(): Builder
    {
        return Translation::query()->with(['tags' => function ($q) {
            $q->select('tags.id', 'name');
        }])->select(['id','t_key','locale','content','namespace','group','created_at','updated_at']);
    }

    public function find(int $id): ?Translation
    {
        return $this->baseQuery()->find($id);
    }

    public function create(array $data, array $tags = []): Translation
    {
        $translation = Translation::create(Arr::only($data, ['t_key','locale','content','namespace','group']));
        if (!empty($tags)) {
            $this->syncTags($translation, $tags);
        }
        return $translation->load('tags');
    }

    public function update(Translation $translation, array $data, array $tags = []): Translation
    {
        $translation->fill(Arr::only($data, ['t_key','locale','content','namespace','group']))->save();
        if ($tags !== []) {
            $this->syncTags($translation, $tags);
        }
        return $translation->load('tags');
    }

    public function delete(Translation $translation): void
    {
        $translation->delete();
    }

    public function search(?string $locale, ?string $key, ?string $content, array $tags = [], int $perPage = 50): LengthAwarePaginator
    {
        $query = $this->baseQuery()
            ->when($locale, fn($q) => $q->where('locale', $locale))
            ->when($key, fn($q) => $q->where('t_key', 'like', $key.'%'));

        if ($content) {
            $driver = $query->getModel()->getConnection()->getDriverName();
            if ($driver === 'mysql') {
                $query->whereRaw('MATCH(content) AGAINST(? IN BOOLEAN MODE)', [$content.'*']);
            } else {
                $query->where('content', 'LIKE', '%'.$content.'%');
            }
        }

        if (!empty($tags)) {
            $query->whereHas('tags', function ($q) use ($tags) {
                $q->whereIn('name', $tags);
            });
        }

        return $query->orderBy('t_key')->paginate($perPage);
    }

    public function exportByLocale(string $locale, ?array $tags = null, ?string $namespace = null, ?string $group = null): \Generator
    {
        $query = Translation::query()
            ->where('locale', $locale)
            ->select(['t_key','content','namespace','group'])
            ->when($namespace, fn($q) => $q->where('namespace', $namespace))
            ->when($group, fn($q) => $q->where('group', $group));

        if (!empty($tags)) {
            $query->whereHas('tags', function ($q) use ($tags) {
                $q->whereIn('name', $tags);
            });
        }

        $query->orderBy('t_key');

        foreach ($query->cursor() as $t) {
            yield [
                't_key' => $t->t_key,
                'content' => $t->content,
                'namespace' => $t->namespace,
                'group' => $t->group,
            ];
        }
    }

    private function syncTags(Translation $translation, array $tags): void
    {
        $tagIds = [];
        foreach ($tags as $name) {
            $name = trim($name);
            if ($name === '') continue;
            $tag = Tag::firstOrCreate(['name' => $name]);
            $tagIds[] = $tag->id;
        }
        $translation->tags()->sync($tagIds);
    }

}
