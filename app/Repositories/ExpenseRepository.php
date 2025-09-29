<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\System\Expense;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Interfaces\ExpenseRepositoryInterface;

class ExpenseRepository implements ExpenseRepositoryInterface
{
   public function index(Request $request)
    {
        try {
            $query = Expense::query();

            // Filter by user_id if current user has employee role
            if (Auth::user()->hasRole('employee')) {
                $query->where('user_id', Auth::id());
            }

            $expenses = $query->with('user')
                            ->orderBy('created_at', 'DESC')
                            ->paginate(10)
                            ->withQueryString();

            return $expenses;

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function store(Request $request)
    {
        try {

            $expense = Expense::create(
                $request->merge(['user_id' => Auth::id()])->all()
            );

            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $expense->addMediaFromRequest('files')
                        ->usingFileName($file->getClientOriginalName())
                        ->usingName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                        ->toMediaCollection('documents');
                }
            }


            return [
                'success' => true,
                'message' => 'Expense requested successfully.'
            ];

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }

    public function update(Request $request, Expense $expense)
    {
        DB::beginTransaction();

        try {
            if($expense)
            {
                $expense->update($request->all());

                if ($request->hasFile('files')) {
                    foreach ($request->file('files') as $file) {
                        $expense->addMediaFromRequest('files')
                            ->usingFileName($file->getClientOriginalName())
                            ->usingName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                            ->toMediaCollection('documents');
                    }
                }

                DB::commit();
            }

            return [
                'success' => true,
                'message' => 'Expense updated successfully.'
            ];


        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }

    public function delete(Expense $expense)
    {
        try {
            if($expense)
            {
                $expense->delete();
            }

            return '';

        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }

    public function status(Request $request, Expense $expense)
    {
        $expense->status = $request->status;
        $expense->save();

        return [
            'success' => true,
            'message' => 'Expense ' . ($expense->status == 'completed' ? 'approved' : 'canceled')  .' successfully.'
        ];
    }

}
