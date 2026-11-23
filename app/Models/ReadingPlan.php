<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $goal
 * @property Carbon|null $target_date
 */
#[Fillable(['user_id', 'title', 'goal', 'target_date'])]
class ReadingPlan extends Model
{
    /**
     * @return BelongsToMany<Book, $this>
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'reading_plan_items')->withPivot(['position', 'completed_at'])->withTimestamps()->orderByPivot('position');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['target_date' => 'date'];
    }
}
