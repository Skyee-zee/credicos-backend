<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evaluation extends Model
{
    use HasFactory;

    protected $table = 'evaluations';
    protected $fillable = ['customer_id', 'criteria_id', 'value'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function criteria()
    {
        return $this->belongsTo(Criteria::class);
    }
}