<?php

namespace App\Domains\Reader\Repositories;

interface ReaderRepository
{
    function all($req);
    function getPerLocation($locationCode);
    function find($id);
    function findBySerialNo($serialNo);
    function insert(array $data);
    function update($id, array $data);
    function updateGroup(array $ids, array $group);
    function delete($id);
}
