<?php

namespace App\Domains\Announcement\Repositories;

interface AnnouncementRepository
{
    function get($req);
    function findByLocationCode($code);
    function create($data);
    function update($id, $data);
    function delete($id);
}
