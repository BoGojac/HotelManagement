<?php // BranchController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;

class BranchController extends Controller
{
    public function index()
    {
        return ['data' => Branch::where('status', 'active')->get(['id', 'name', 'city'])];
    }
}
