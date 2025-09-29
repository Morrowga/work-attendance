<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Http\Request;
use App\Models\System\Project;
use App\Models\System\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Interfaces\ProjectRepositoryInterface;

class ProjectRepository implements ProjectRepositoryInterface
{
    public function index(Request $request)
    {
        try {
            $query = Project::query();

            // Handle keyword search
            if ($request->filled('keyword')) {
                $keyword = $request->keyword;
                $query->where(function ($q) use ($keyword) {
                    $q->where('project_name', 'like', "%{$keyword}%")
                    ->orWhere('project_code', 'like', "%{$keyword}%");
                });
            }

            $projects = $query->orderBy('created_at', 'DESC')
                            ->paginate(10)
                            ->withQueryString(); // This preserves the search parameters in pagination links

            return $projects;

        } catch (\Exception $e) {

            return $e->getMessage();

        }
    }
    public function store(Request $request)
    {
        // try {
            $project = Project::create($request->all());

            return $project;

        // } catch (\Exception $e) {

        //     return $e->getMessage();

        // }
    }

    public function update(Request $request, Project $project)
    {
        DB::beginTransaction();

        try {
            if($project)
            {
                $project->update($request->all());

                DB::commit();

                return [];

            }

            return [];

        } catch (\Exception $e) {
            DB::rollback();

            return $e->getMessage();
        }
    }

    public function delete(Project $project)
    {
        try {
            if($project)
            {
                $project->delete();
            }

            return [];

        } catch (\Exception $e) {

            return $e->getMessage();
        }
    }

}
