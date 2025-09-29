<?php

namespace App\Http\Controllers\System;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Models\System\Project;
use App\Http\Controllers\Controller;
use App\Interfaces\ProjectRepositoryInterface;
use App\Http\Requests\System\ProjectActionRequest;

class ProjectController extends Controller
{
    private ProjectRepositoryInterface $projectRepository;

    public function __construct(ProjectRepositoryInterface $projectRepository)
    {
        $this->projectRepository = $projectRepository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (!hasPermission('view-projects')) {
            return redirect()->back()->with('error', 'You have no permission to view projects.');
        }

        $projects = $this->projectRepository->index($request);

        return Inertia::render('system/projects/Index', [
            "projects" => $projects
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (!hasPermission('create-projects')) {
            return redirect()->back()->with('error', 'You have no permission to create projects.');
        }

        return Inertia::render('system/projects/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(ProjectActionRequest $request)
    {
        if (!hasPermission('create-projects')) {
            return redirect()->back()->with('error', 'You have no permission to create projects.');
        }

        $this->projectRepository->store($request);

        return redirect()->route('projects.index');
    }

    /**
     * Display the specified resource.
     */
    // public function show(string $id)
    // {
    //     //
    // }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Project $project)
    {
        if (!hasPermission('edit-projects')) {
            return redirect()->back()->with('error', 'You have no permission to edit projects.');
        }

        return Inertia::render('system/projects/Edit', [
            "project" => $project,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(ProjectActionRequest $request, Project $project)
    {
        if (!hasPermission('edit-projects')) {
            return redirect()->back()->with('error', 'You have no permission to edit projects.');
        }

        $updateProject = $this->projectRepository->update($request, $project);

        return redirect()->route('projects.index')->with('success', 'Form submitted successfully');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Project $project)
    {
        if (!hasPermission('delete-projects')) {
            return redirect()->back()->with('error', 'You have no permission to delete projects.');
        }

        $deleteProject = $this->projectRepository->delete($project);

        return redirect()->back();
    }
}
