<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\Expense;

interface ExpenseRepositoryInterface
{
    public function index(Request $request);

    public function store(Request $request);

    public function update(Request $request, Expense $expense);

    public function delete(Expense $expense);

public function status(Request $request, Expense $expense);
}
