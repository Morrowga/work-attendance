<?php

namespace App\Interfaces;

use Illuminate\Http\Request;

interface ComparisonRepositoryInterface
{
    public function index(Request $request);
}
