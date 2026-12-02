<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class InvalidParticipant extends Model
{
    use HasFactory;

    protected $table = 'invalid_participants';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = ['id' => 'string'];

    protected $with = [];

    protected $fillable = [
        'id',
        'ci_number',
    ];

    public static function boot()
    {
        parent::boot();
        self::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public $timestamps = true;

    protected $hidden = [];

    protected $es = 'Lista negra';

    protected $en = 'Lista negra';

    public function getLang($lang)
    {
        return $this->$lang;
    }
}
