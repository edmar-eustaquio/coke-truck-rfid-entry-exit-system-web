<?php

namespace App\Domains\ScanHistoryV2\Services;

use App\Domains\Antenna\Repositories\AntennaRepository;
use App\Domains\Reader\Repositories\ReaderRepository;
use App\Domains\ScanHistoryV2\Repositories\ScanHistoryRepository;
use App\Domains\Truck\Repositories\TruckRepository;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScanHistoryService
{
    function __construct(private ScanHistoryRepository $repo) {}

    function getOnsitePerProviderAndPerStationTotal($req)
    {
        // if (!$req['location_codes']) return [0, [], []];

        $onsite_total = 0;
        $per_provider = [];
        $per_station = [];
        $histories = $this->repo->getOnsiteTrucks($req);

        $dateToFind = $req['date'];
        foreach ($histories as $history) {
            $station = null;
            if ($dateToFind) {
                foreach ($history->details as $details) {
                    if ($details['date'] == $dateToFind) {
                        $station = $details['station'];
                        break;
                    }
                }
            } else if ($history->station == 'Exit') {
                continue;
            } else {
                $station = $history->station;
            }
            if (!$station || $station == 'Exit') continue;

            $onsite_total++;
            if (array_key_exists($history->truck->provider, $per_provider))
                $per_provider[$history->truck->provider]++;
            else
                $per_provider[$history->truck->provider] = 1;

            if (array_key_exists($station, $per_station))
                $per_station[$station]++;
            else
                $per_station[$station] = 1;
        }
        return [$onsite_total, $per_provider, $per_station];
    }

    function storeFromAndroidReader(
        $req,
        TruckRepository $truckRepo
    ): array {
        // Cache::put("read:$location-$code-$station", true, now()->addSeconds(10));

        // info($req->all()); return;

        $rfids  = [];

        $RFID_START_VALUE = strtolower(env("RFID_START_VALUE", "c0ca"));
        $READER_SAVE_INTERVAL = (int) env("READER_SAVE_INTERVAL");

        foreach ($req['rfids'] as $c) {
            $rfid = strtolower(trim($c));

            if (in_array($rfid, $rfids)) continue;
            if (!str_starts_with($rfid, $RFID_START_VALUE)) continue;

            $rfids[] = $rfid;
        }
        if (empty($rfids)) return [];

        $trucks = $truckRepo->getWhereInRfidWithLatestScanHistoryAndroid($rfids);

        if ($trucks->isEmpty()) return [];

        $date = date('Y-m-d');
        $time = date('h:i:s A');
        $now  = now();

        $insertData = [];
        $responseData = [];

        foreach ($trucks as $truck) {
            /***   Skip if no latest record and save new history  **/
            if (!$truck->latestScanHistory) {
                if ($req['station'] != 'Exit')
                    $this->addAndroidNewRow($responseData, $insertData, $req, $truck);
                continue;
            }

            if ($truck->latestScanHistory->location_code != $req['location_code']) {
                $this->addAndroidNewRow($responseData, $insertData, $req, $truck);

                if ($truck->latestScanHistory->station != 'Exit') {
                    $details = $truck->latestScanHistory->details;

                    array_unshift($details, [
                        'date' => $date,
                        'time' => $time,
                        'station' => 'Exit',
                        'no' => null,
                    ]);

                    $this->repo->updateById(
                        $truck->latestScanHistory->id,
                        'Exit',
                        $now,
                        $details,
                        true,
                        true
                    );
                }
                continue;
            }

            $last_data = $truck->latestScanHistory->details[0];

            $last_no = array_key_exists('no', $last_data) ? $last_data['no'] : null;
            $_no = array_key_exists('station_no', $req) ? $req['station_no'] : null;

            /**   Skip if the scan is same from last history ***/
            if (
                $truck->latestScanHistory->station == $req["station"]
                && $last_no === $_no
                && (
                    ($truck->latestScanHistory->in_main_gate != 1 && $req['entry_or_exit_site'] != 'Entry' && $req['entry_or_exit_site'] != 'Exit')
                    || ($truck->latestScanHistory->in_main_gate == 1 && ($req['entry_or_exit_site'] == 'Entry' || $req['entry_or_exit_site'] == 'Exit'))
                )
            ) continue;

            /***  Skip and add new data if the latest record station was exit  **/
            if ($truck->latestScanHistory->station == 'Exit') {
                $this->addAndroidNewRow($responseData, $insertData, $req, $truck);
                continue;
            }

            $hasExitError = false;
            $details = null;

            if ($req['entry_or_exit_site'] == 'Entry') {
                $hasExitError = true;
                $this->addAndroidNewRow($responseData, $insertData, $req, $truck, true);
            }

            if ($hasExitError || $req['entry_or_exit_site'] != 'Entry') {
                $details = $truck->latestScanHistory->details;

                array_unshift($details, [
                    'date' => $date,
                    'time' => $time,
                    'station' => $hasExitError ? 'Exit' : $req['station'],
                    'no' => $req['station_no'],
                ]);
            }

            $responseData[] = [
                'rfid' => $truck->rfid,
                'plate_no' => $truck->plate_no,
                'vehicle_id' => $truck->vehicle_id,
            ];
            $this->repo->updateById(
                $truck->latestScanHistory->id,
                $hasExitError ? 'Exit' : $req["station"],
                $hasExitError || $req['entry_or_exit_site'] == 'Exit' ? $now : null,
                $details,
                $req['entry_or_exit_site'] == 'Exit' || $req['entry_or_exit_site'] == 'Entry',
                $hasExitError
            );
        }

        if (empty($insertData)) return [];

        $this->repo->insert($insertData);

        return $responseData;
    }

    private function addAndroidNewRow(
        &$responseData,
        &$insertData,
        $data,
        $truck,
        $hasExitError = false
    ) {
        $now = now();
        $date = $now->format('Y-m-d');
        $time = $now->format('h:i:s A');
        $responseData[] = [
            'rfid' => $truck->rfid,
            'plate_no' => $truck->plate_no,
            'vehicle_id' => $truck->vehicle_id,
        ];
        $insertData[] = [
            'location'       => $data['location'],
            'location_code'  => $data['location_code'],
            'station'        => $data['station'],
            'truck_id'       => $truck->id,
            'date_scan'      => $now,
            'time_scan'      => $now,
            'in_main_gate' => $data['entry_or_exit_site'] == 'Entry',
            'last_has_exit_error' => $hasExitError,
            'details' => json_encode([
                [
                    'date' => $date,
                    'time' => $time,
                    'station' => $data['station'],
                    'no' => $data['station_no'],
                    // 'a' => $antenna['id']
                ]
            ]),
            'entry_error' => $data['entry_or_exit_site'] != 'Entry'
                ? 'No entry record found'
                : null,
        ];
    }

    private function addNewRow(&$insertData, $reader, $antenna, $truck, $hasExitError = false)
    {
        $now = now();
        $date = $now->format('Y-m-d');
        $time = $now->format('h:i:s A');
        $insertData[] = [
            'location'       => $reader->location,
            'location_code'  => $reader->location_code,
            'station'        => $antenna["station"],
            'truck_id'       => $truck->id,
            'date_scan'      => $now,
            'time_scan'      => $now,
            'in_main_gate' => $antenna['entry_or_exit_site'] == 'Entry',
            'last_has_exit_error' => $hasExitError,
            'details' => json_encode([
                [
                    'date' => $date,
                    'time' => $time,
                    'station' => $antenna['station'],
                    'no' => $antenna['station_no'],
                    'a' => $antenna['id']
                ]
            ]),
            'entry_error' => $antenna['entry_or_exit_site'] != 'Entry'
                ? 'No entry record found'
                : null,
            // 'exit_error' => $hasExitError ? 'No exit record found' : null
        ];
    }

    function storeFromReaderBySerial(
        $serial,
        $req,
        TruckRepository $truckRepo,
        ReaderRepository $readerRepo,
        AntennaRepository $antennaRepo
    ) {
        $reader = $readerRepo->findBySerialNo($serial);
        if (!$reader) return;

        Cache::put("read:" . $reader->arduino_id, true, now()->addSeconds(10));

        $antennas = $antennaRepo->getByReader($reader->id);
        if (!$antennas || $antennas->isEmpty()) return;

        $antennaIndex = [];
        $readedAntennas = [];
        $antennaIds = [];
        $entryAntenna = null;
        $exitAntenna = null;
        foreach ($antennas->toArray() as $a) {
            if ($a['entry_or_exit_site'] == 'Entry')
                $entryAntenna = $a;
            else if ($a['entry_or_exit_site'] == 'Exit')
                $exitAntenna = $a;
            $antennaIndex[$a["port"]] = $a;
            $readedAntennas[$a["port"]] = [
                'readed' => false,
                'id' => $a['id']
            ];
            if (!$a['required_last_antennas']) continue;

            foreach ($a['required_last_antennas'] as $h)
                $antennaIds[$h] = $a['port'];
        }
        $RFID_START_VALUE = strtolower(env('RFID_START_VALUE', 'c0ca'));
        $READER_SAVE_INTERVAL = (int) env('READER_SAVE_INTERVAL', '3');

        $rfidsByPort = [];
        $rfids = [];

        foreach ($req as $c) {
            $rfid = strtolower(trim($c['data']['idHex'] ?? ''));
            if ($rfid === '' || !str_starts_with($rfid, $RFID_START_VALUE)) continue;

            $port = $c['data']['antenna'] ?? null;
            if ($port === null || !array_key_exists($port, $antennaIndex)) continue;

            $readedAntennas[$port]['readed'] = true;

            if (in_array($rfid, $rfids)) continue;
            $rfids[] = $rfid;

            if ($reader->group) {
                $exists = false;
                foreach ($reader->group as $_serial) {
                    $cacheKey = "$_serial:$rfid";
                    if (Cache::has($cacheKey))
                        $exists = true;
                    Cache::put($cacheKey, true, now()->addMinutes($READER_SAVE_INTERVAL));
                }
                if ($exists) continue;
            } else {
                $cacheKey = "$serial:$rfid";
                if (Cache::has($cacheKey)) {
                    Cache::put($cacheKey, true, now()->addMinutes($READER_SAVE_INTERVAL));
                    continue;
                }
                Cache::put($cacheKey, true, now()->addMinutes($READER_SAVE_INTERVAL));
            }

            $rfidsByPort[$port][] = $rfid;
        }
        $ids = [];
        foreach ($readedAntennas as $port => $v) {
            if ($v['readed'])
                $ids[] = $v['id'];
        }
        if (!empty($ids))
            $antennaRepo->updateLastScans($ids);

        if (!$rfidsByPort) return;

        $now = now();
        $date = $now->format('Y-m-d');
        $time = $now->format('h:i:s A');

        $insertData = [];

        foreach ($rfidsByPort as $port => $rfidValues) {
            if (!isset($antennaIndex[$port])) continue;

            $antenna = $antennaIndex[$port];
            $trucks = $truckRepo->getWhereInRfidWithLatestScanHistory(
                $rfidValues
            );
            if ($trucks->isEmpty()) continue;

            foreach ($trucks as $truck) {
                /***   Skip if no latest record and save new history  **/
                if (!$truck->latestScanHistory) {
                    if ($antenna['station'] != 'Exit')
                        $this->addNewRow($insertData, $reader, $antenna, $truck);
                    continue;
                }

                if ($truck->latestScanHistory->location_code != $reader->location_code) {
                    $this->addNewRow($insertData, $reader, $entryAntenna ?? $antenna, $truck);

                    if ($truck->latestScanHistory->station != 'Exit') {
                        $details = $truck->latestScanHistory->details;

                        array_unshift($details, [
                            'date' => $date,
                            'time' => $time,
                            'station' => 'Exit',
                            'no' => null,
                            'a' => $antenna['id']
                        ]);

                        $this->repo->updateById(
                            $truck->latestScanHistory->id,
                            'Exit',
                            $now,
                            $details,
                            true,
                            true
                        );
                    }
                    continue;
                }

                $last_data = $truck->latestScanHistory->details[0];

                $activeAntenna = $antenna;
                if (
                    $activeAntenna['entry_or_exit_site'] == 'Entry'
                    && $truck->latestScanHistory->in_main_gate != 1
                    && $truck->latestScanHistory->station != 'Exit'
                    && $exitAntenna
                    && Carbon::parse($last_data['date'] . ' ' . $last_data['time'])->between(now()->subMinutes(10), now())
                ) {
                    $activeAntenna = $exitAntenna;
                }
                // $last_antenna_id = array_key_exists('a', $last_data) ? $last_data['a'] : null;
                // if ($last_antenna_id && array_key_exists($last_antenna_id, $antennaIds)) {
                //     $activeAntenna = $antennaIndex[$antennaIds[$last_antenna_id]];
                // }

                $last_no = array_key_exists('no', $last_data) ? $last_data['no'] : null;
                $_no = array_key_exists('station_no', $activeAntenna) ? $activeAntenna['station_no'] : null;

                /**   Skip if the scan is same from last history ***/
                if (
                    $truck->latestScanHistory->station == $activeAntenna["station"]
                    && $last_no === $_no
                    && (
                        ($truck->latestScanHistory->in_main_gate != 1 && $activeAntenna['entry_or_exit_site'] != 'Entry' && $activeAntenna['entry_or_exit_site'] != 'Exit')
                        || ($truck->latestScanHistory->in_main_gate == 1 && ($activeAntenna['entry_or_exit_site'] == 'Entry' || $activeAntenna['entry_or_exit_site'] == 'Exit'))
                    )
                ) continue;

                /***  Skip and add new data if the latest record station was exit  **/
                if ($truck->latestScanHistory->station == 'Exit') {
                    $this->addNewRow($insertData, $reader, $activeAntenna, $truck);
                    continue;
                }

                $hasExitError = false;
                $details = null;

                if ($activeAntenna['entry_or_exit_site'] == 'Entry') {
                    $hasExitError = true;
                    $this->addNewRow($insertData, $reader, $activeAntenna, $truck, true);
                }

                if ($hasExitError || $activeAntenna['entry_or_exit_site'] != 'Entry') {
                    $details = $truck->latestScanHistory->details;

                    array_unshift($details, [
                        'date' => $date,
                        'time' => $time,
                        'station' => $hasExitError ? 'Exit' : $activeAntenna['station'],
                        'no' => $activeAntenna['station_no'],
                        'a' => $activeAntenna['id']
                    ]);
                }

                $this->repo->updateById(
                    $truck->latestScanHistory->id,
                    $hasExitError ? 'Exit' : $activeAntenna["station"],
                    $hasExitError || $activeAntenna['entry_or_exit_site'] == 'Exit' ? $now : null,
                    $details,
                    $activeAntenna['entry_or_exit_site'] == 'Exit' || $activeAntenna['entry_or_exit_site'] == 'Entry',
                    $hasExitError
                );
            }
        }

        if (empty($insertData)) return;

        Cache::put("saved:" . $reader->arduino_id, true, now()->addSeconds(10));

        $this->repo->insert($insertData);
    }

    function all($req)
    {
        return $this->repo->all($req);
    }

    private function setRow(&$row, &$sheet, $station, $date, $time)
    {
        $sheet->setCellValue("J$row", $station);
        $sheet->setCellValue("K$row", $date);
        $sheet->setCellValue("L$row", $time);
        $row++;
    }

    function export($req)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Vehicle ID');
        $sheet->setCellValue('B1', 'Plate No');
        $sheet->setCellValue('C1', 'Var Capacity');
        $sheet->setCellValue('D1', 'ServcAgent');
        $sheet->setCellValue('E1', 'Tppt');
        $sheet->setCellValue('F1', 'Truck Source');
        $sheet->setCellValue('G1', 'SvcPrvdr');
        $sheet->setCellValue('H1', 'Location');
        $sheet->setCellValue('I1', 'Location Name');
        $sheet->setCellValue('J1', 'Station');
        $sheet->setCellValue('K1', 'Date');
        $sheet->setCellValue('L1', 'Time');

        $data = $this->repo->allWithTruck($req);

        $row = 2;
        $station = $req['station'];
        foreach ($data as $item) {
            $details =  !$station
                ? $item->details
                : array_filter($item->details, fn($detail) => $detail['station'] == $station);
            $rowCount = count($details);
            if ($station)
                $rowCount--;

            $sheet->setCellValue("A$row", $item->truck->vehicle_id);
            $sheet->setCellValue("B$row", $item->truck->plate_no);
            $sheet->setCellValue("C$row", $item->truck->capacity);
            $sheet->setCellValue("D$row", $item->truck->agent);
            $sheet->setCellValue("E$row", $item->truck->location_code);
            $sheet->setCellValue("F$row", $item->truck->location);
            $sheet->setCellValue("G$row", $item->truck->provider);
            $sheet->setCellValue("H$row", $item->location_code);
            $sheet->setCellValue("I$row", $item->location);

            $rowToMerge = $row + $rowCount;
            $columns = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
            foreach ($columns as $column) {
                $merged = "$column$row:$column$rowToMerge";
                $sheet->getStyle($merged)->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->mergeCells($merged);
            }

            foreach ($details as $detail) {
                $this->setRow(
                    $row,
                    $sheet,
                    $detail['station'] . ' ' .  (array_key_exists('no', $detail) ? $detail['no'] : null),
                    $detail['date'],
                    Carbon::parse($detail['time'])->format('g:i A')
                );
            }
            if (!$station)
                $this->setRow(
                    $row,
                    $sheet,
                    'Entry',
                    $item->date_scan,
                    Carbon::parse($item->time_scan)->format('g:i A'),
                );
        }

        $writer = new Xlsx($spreadsheet);

        // Stream response to download
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="report.xlsx"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
