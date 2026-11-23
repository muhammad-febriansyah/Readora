<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property int $blocked_user_id
 */
#[Fillable(['user_id', 'blocked_user_id'])]
class UserBlock extends Model {}
