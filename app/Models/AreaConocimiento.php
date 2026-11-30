<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AreaConocimiento extends Model
{
    protected $table = 'Area_conocimiento';

    protected $primaryKey = 'id_area_conocimiento';

    public $timestamps = false;

    protected $fillable = ['nombre'];
}
