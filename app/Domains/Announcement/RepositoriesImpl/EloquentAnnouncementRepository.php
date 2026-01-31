<?php

namespace App\Domains\Announcement\RepositoriesImpl;

use App\Domains\Announcement\Models\Announcement;
use App\Domains\Announcement\Repositories\AnnouncementRepository;

class EloquentAnnouncementRepository implements AnnouncementRepository
{

    public function __construct(private Announcement $model) {}

    function get($req)
    {
        return $this->model->where(function ($q) use ($req) {
            if ($req['search']) {
                $q->where('location_name', 'LIKE', '%' . $req['search'] . '%')
                    ->orWhere('location_code', $req['search']);
            }
        })->paginate($req['page_size'] ?? 10);
    }

    function findByLocationCode($code)
    {
        return $this->model->where('location_code', $code)->first();
    }

    function create($data)
    {
        $this->model->create($data);
    }
    function update($id, $data)
    {
        $this->model->where('id', $id)->update($data);
    }
    function delete($id)
    {
        $this->model->where('id', $id)->delete();
    }
}
