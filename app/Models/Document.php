<?php

namespace App\Models;

use App\Support\EditorContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    use HasUlids;

    protected $fillable = ['owner_id', 'title', 'content', 'excerpt', 'version', 'updated_by'];

    protected $attributes = ['content' => EditorContent::EMPTY, 'excerpt' => '', 'version' => 1];

    protected function casts(): array
    {
        return ['version' => 'integer'];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DocumentShare::class);
    }

    /** The user's role on this document: owner, editor, viewer, or null for no access. */
    public function roleFor(User $user): ?string
    {
        if ($this->owner_id === $user->id) {
            return 'owner';
        }

        return $this->shares->firstWhere('user_id', $user->id)?->role;
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('owner_id', $user->id)
            ->orWhereHas('shares', fn (Builder $shares) => $shares->where('user_id', $user->id)));
    }
}
