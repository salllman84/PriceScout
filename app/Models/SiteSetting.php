<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key-value site & marketing configuration persisted in the database.
 */
class SiteSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];
}
