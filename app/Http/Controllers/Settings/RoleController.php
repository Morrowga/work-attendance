<?php

namespace App\Http\Controllers\Settings;

use Inertia\Inertia;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Permission;
use App\Interfaces\RoleRepositoryInterface;
use App\Http\Requests\Settings\RoleActionRequest;

class RoleController extends Controller
{
    private RoleRepositoryInterface $roleRepository;

    public function __construct(RoleRepositoryInterface $roleRepository)
    {
        $this->roleRepository = $roleRepository;
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         $roles = $this->roleRepository->index();

        return Inertia::render('settings/roles/Index', [
            "roles" => $roles,
            "permissions" => Permission::all()
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('settings/roles/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(RoleActionRequest $request)
    {
        $this->roleRepository->store($request);

        return redirect()->route('roles.index');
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
    public function edit(Role $role)
    {
        return Inertia::render('settings/roles/Edit', [
            "role" => $role,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Role $role)
    {
        $updateRoles = $this->roleRepository->update($request, $role);

        return redirect()->route('roles.index')->with('success', 'Form submitted successfully');

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Role $role)
    {
        $deleteRole = $this->roleRepository->delete($role);

        return redirect()->back();
    }
}
