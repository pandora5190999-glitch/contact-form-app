<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class ContactTag extends Pivot
{
    protected $table = 'contact_tag';

    public $incrementing = true;

    protected $fillable = [
        'contact_id',
        'tag_id',
    ];
}
