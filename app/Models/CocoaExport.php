<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CocoaExport extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'cocoa_beans_quantity_ton' => 'integer',
            'cocoa_beans_value_rm_thousand' => 'integer',
            'cocoa_beans_fob_rm_per_ton' => 'integer',
            'cocoa_shell_quantity_ton' => 'integer',
            'cocoa_shell_value_rm_thousand' => 'integer',
            'cocoa_shell_fob_rm_per_ton' => 'integer',
            'cocoa_cake_undefatted_quantity_ton' => 'integer',
            'cocoa_cake_undefatted_value_rm_thousand' => 'integer',
            'cocoa_cake_undefatted_fob_rm_per_ton' => 'integer',
            'cocoa_cake_defatted_quantity_ton' => 'integer',
            'cocoa_cake_defatted_value_rm_thousand' => 'integer',
            'cocoa_cake_defatted_fob_rm_per_ton' => 'integer',
            'cocoa_butter_quantity_ton' => 'integer',
            'cocoa_butter_value_rm_thousand' => 'integer',
            'cocoa_butter_fob_rm_per_ton' => 'integer',
            'cocoa_powder_quantity_ton' => 'integer',
            'cocoa_powder_value_rm_thousand' => 'integer',
            'cocoa_powder_fob_rm_per_ton' => 'integer',
            'chocolate_quantity_ton' => 'integer',
            'chocolate_value_rm_thousand' => 'integer',
            'chocolate_fob_rm_per_ton' => 'integer',
            'total_value_rm_thousand' => 'integer',
        ];
    }
}
