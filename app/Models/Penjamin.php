<?php

namespace App\Models;

use App\Models\Concerns\Diaudit;
use Illuminate\Database\Eloquent\Model;

class Penjamin extends Model
{
    use Diaudit;

    protected $table = 'penjamin';

    protected $primaryKey = 'id_penjamin';

    protected $fillable = ['nama_penjamin'];
}
