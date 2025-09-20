<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        't_key',
        'locale',
        'content',
        'namespace',
        'group',
    ];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    // Scopes
    public function scopeLocale($query, ?string $locale)
    {
        if ($locale) {
            $query->where('locale', $locale);
        }
        return $query;
    }

    public function scopeKey($query, ?string $key)
    {
        if ($key) {
            $query->where('t_key', 'LIKE', $key . '%');
        }
        return $query;
    }

    public function scopeContent($query, ?string $content)
    {
        if ($content) {
            // Use fulltext if available, fallback to LIKE
            $driver = $query->getModel()->getConnection()->getDriverName();
            if ($driver === 'mysql') {
                $query->whereRaw('MATCH(content) AGAINST(? IN BOOLEAN MODE)', [$content . '*']);
            } else {
                $query->where('content', 'LIKE', '%' . $content . '%');
            }
        }
        return $query;
    }

    public function scopeWithTags($query, array $tags = [])
    {
        if (!empty($tags)) {
            $query->whereHas('tags', function ($q) use ($tags) {
                $q->whereIn('name', $tags);
            });
        }
        return $query;
    }
}
