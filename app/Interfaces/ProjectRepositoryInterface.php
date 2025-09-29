<?php

namespace App\Interfaces;

use Illuminate\Http\Request;
use App\Models\System\Project;

interface ProjectRepositoryInterface
{
    public function index(Request $request);

    public function store(Request $request);

    public function update(Request $request, Project $project);

    public function delete(Project $project);
}
