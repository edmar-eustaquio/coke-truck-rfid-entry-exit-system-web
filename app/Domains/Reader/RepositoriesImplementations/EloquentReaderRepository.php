<?php

namespace App\Domains\Reader\RepositoriesImplementations;

use App\Domains\Reader\Models\Reader;
use App\Domains\Reader\Repositories\ReaderRepository;

class EloquentReaderRepository implements ReaderRepository
{

    public function __construct(private Reader $model) {}

    private function allQuery($q, $req)
    {
        if (!$req['search']) return;

        $search = '%' . $req['search'] . '%';
        $q->where('serial_no', "LIKE", $search)
            ->orWhere('arduino_id', "LIKE", $search)
            ->orWhere('location', "LIKE", $search)
            ->orWhere('location_code', "LIKE", $search);
    }

    public function all($req)
    {
        return $this->model
            ->select('*')
            ->selectSub(function ($q) {
                $q->from('antennas as a')
                    ->selectRaw('GROUP_CONCAT(DISTINCT a.station ORDER BY a.station SEPARATOR ", ")')
                    ->whereColumn('a.reader_id', 'readers.id');
            }, 'stations')
            ->selectSub(function ($q) {
                $q->from('antennas as a')
                    ->select('a.last_scan_at')
                    ->whereColumn('a.reader_id', 'readers.id')
                    ->orderByDesc('a.last_scan_at')
                    ->limit(1);
            }, 'last_scan_at')
            ->where(function ($q) use ($req) {
                $this->allQuery($q, $req);
            })
            ->paginate($req['page_size'] ?? 10);
    }

    function getPerLocation($locationCode)
    {
        return $this->model
            ->where('location_code', $locationCode)
            ->get();
    }

    public function find($id)
    {
        return $this->model->findOrFail($id);
    }

    public function findBySerialNo($serialNo)
    {
        return $this->model
            ->select(
                'id',
                'arduino_id',
                'location',
                'location_code',
                'group'
            )
            ->where('serial_no', $serialNo)
            ->first();
    }

    public function insert(array $data)
    {
        $this->model->insert($data);
    }

    public function update($id, array $data)
    {
        $reader = $this->find($id);
        $reader->update($data);
        return $reader;
    }

    function updateGroup(array $ids, array $group)
    {
        $this->model
            ->whereIn('id', $ids)
            ->update([
                'group' => $group
            ]);
    }

    public function delete($id)
    {
        $reader = $this->find($id);
        return $reader->delete();
    }
}
