<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Currency;

class CurrencyController extends Controller
{
    public function index()
    {
        return ['data' => Currency::where('is_active', true)->get(['code', 'name', 'symbol', 'decimals'])];
    }
}
