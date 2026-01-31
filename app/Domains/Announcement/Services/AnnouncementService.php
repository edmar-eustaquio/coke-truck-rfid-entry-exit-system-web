<?php

namespace App\Domains\Announcement\Services;

use App\Domains\Announcement\RepositoriesImpl\EloquentAnnouncementRepository;

class AnnouncementService
{
    public function __construct(private EloquentAnnouncementRepository $repo) {}

    public function get($req)
    {
        return $this->repo->get($req);
    }
    public function create($data)
    {
        $last = $this->repo->findByLocationCode($data['location_code']);
        if ($last)
            $this->repo->update($last->id, $data);
        else
            $this->repo->create($data);
    }
    public function update($id, $data)
    {
        $this->repo->update($id, $data);
    }
    public function delete($id)
    {
        $this->repo->delete($id);
    }
}
