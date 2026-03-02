<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Prescription extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'user_id',
        'date_checked',
        'doctor_name',
        'r_sph', 'r_cyl', 'r_axis', 'r_add',
        'l_sph', 'l_cyl', 'l_axis', 'l_add',
        'pd_right', 'pd_left',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_checked' => 'date',
            'r_sph' => 'decimal:2',
            'r_cyl' => 'decimal:2',
            'r_axis' => 'decimal:2',
            'r_add' => 'decimal:2',
            'l_sph' => 'decimal:2',
            'l_cyl' => 'decimal:2',
            'l_axis' => 'decimal:2',
            'l_add' => 'decimal:2',
            'pd_right' => 'decimal:1',
            'pd_left' => 'decimal:1',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function examiner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
