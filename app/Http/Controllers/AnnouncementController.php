<?php

namespace App\Http\Controllers;

use App\Domains\Announcement\Services\AnnouncementService;
use App\Http\Requests\AnnouncementRequest;
use Illuminate\Http\Request;

class AnnouncementController
{

    function __construct(private AnnouncementService $service)
    {
        abort_if(auth()->user()->role !== 'Admin', 404);
    }

    function index()
    {
        return inertia("Announcement/Index", [
            'LOCATIONS' => config('locations')
        ]);
    }

    function all(Request $req)
    {
        return response($this->service->get($req));
    }

    function create(AnnouncementRequest $req)
    {
        $this->service->create($req->validated());
        return response(null, 201);
    }

    function update($id, AnnouncementRequest $req)
    {
        $this->service->update($id, $req->validated());
        return response()->noContent();
    }

    function delete($id)
    {
        $this->service->delete($id);
        return response()->noContent();
    }
}
