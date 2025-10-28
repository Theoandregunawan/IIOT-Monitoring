<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompressorData extends Model
{
    protected $table = 'compressor_data';
    public $timestamps = false; // karena pakai created_at default SYSDATETIME
    protected $fillable = [
        'compressor_id','ts','pressure','roc','dev','anomaly_score','status_cm','label_anomaly','created_at'
    ];
}

//CompressorData.php