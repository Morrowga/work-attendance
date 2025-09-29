<?php

namespace App\Http\Controllers\System;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\System\Expense;
use App\Http\Controllers\Controller;
use App\Interfaces\ExpenseRepositoryInterface;
use App\Http\Requests\System\ExpenseActionRequest;

class ExpenseController extends Controller
{
    private ExpenseRepositoryInterface $expenseRepository;

    public function __construct(ExpenseRepositoryInterface $expenseRepository)
    {
        $this->expenseRepository = $expenseRepository;
    }
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request)
    {

        $expenses = $this->expenseRepository->index($request);

        // Check if user has admin role and render appropriate view
        if (!auth()->user()->hasRole('employee')) {
            if (!hasPermission('view-expenses')) {
                return redirect()->back()->with('error', 'You have no permission to view expenses.');
            }

            return Inertia::render('system/expenses/Index', [
                "expenses" => $expenses
            ]);
        }

        if (!hasPermission('view-employee-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to view expenses.');
        }

        // Default view for non-admin users
        return Inertia::render('system/employee-expenses/Index', [
            "expenses" => $expenses
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!hasPermission('create-employee-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to create expenses.');
        }

        return Inertia::render('system/employee-expenses/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ExpenseActionRequest $request)
    {
        if (!hasPermission('create-employee-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to create expenses.');
        }

        $expense = $this->expenseRepository->store($request);


        if ($expense['success']) {
            return redirect()->route('expenses.index')->with('success', $expense['message']);
        } else {
            return redirect()->route('expenses.index')->withErrors([
                'success' => $expense['message']
            ]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Expense $expense)
    {
        if (!hasPermission('edit-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to edit expenses.');
        }

        $expense->load('user', 'media');

        // Check if user has admin role and render appropriate view
        if (auth()->user()->hasRole('admin')) {
            return Inertia::render('system/expenses/Show', [
                "expense" => $expense,
            ]);
        }

        return abort(404);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Expense $expense)
    {
        if (!hasPermission('edit-employee-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to edit expenses.');
        }

        $expense->load('user', 'media');

        return Inertia::render('system/employee-expenses/Edit', [
            "expense" => $expense,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ExpenseActionRequest $request, Expense $expense)
    {
        if (!hasPermission('edit-employee-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to edit expenses.');
        }

        $updateExpense = $this->expenseRepository->update($request, $expense);

        if ($updateExpense['success']) {
            return redirect()->route('expenses.index')->with('success', $updateExpense['message']);
        } else {
            return redirect()->route('expenses.index')->withErrors([
                'success' => $updateExpense['message']
            ]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Expense $expense)
    {
        if (!hasPermission('delete-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to delete expenses.');
        }

        $deleteExpense = $this->expenseRepository->delete($expense);

        return redirect()->back();
    }

    public function status(Request $request, Expense $expense)
    {
        if (!hasPermission('edit-expenses')) {
            return redirect()->back()->with('error', 'You have no permission to edit expenses.');
        }

        $result = $this->expenseRepository->status($request, $expense);

        if ($result['success']) {
            return redirect()->route('expenses.index')->with('success', $result['message']);
        } else {
            return redirect()->route('expenses.index')->withErrors([
                'success' => $result['message']
            ]);
        }
    }
}
