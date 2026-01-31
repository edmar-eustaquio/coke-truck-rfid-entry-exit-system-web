<?php

namespace App\Domains\DashboardV2\Services;

use App\Domains\ScanHistoryV2\Repositories\ScanHistoryRepository;
use Carbon\Carbon;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardV2Service
{
    private function getDuration($inDate, $inTime, $outDate, $outTime)
    {
        if (!$inDate || !$inTime || !$outDate || !$outTime) return '-';

        $start = Carbon::parse("$inDate $inTime");
        $end   = Carbon::parse("$outDate $outTime");

        $diffInMinutes = $start->diffInMinutes($end);

        $hours = floor($diffInMinutes / 60);
        $minutes = $diffInMinutes % 60;

        $duration = sprintf('%d:%02d', $hours, $minutes);

        return $duration;
    }

    function get($req, ScanHistoryRepository $repo)
    {
        // if (!$req['location_codes']) return [0, []];

        $histories = $repo->getForDashboard($req);

        $date = date('Y-m-d');
        $time = date('H:i:s');
        $dateToFind = $req['date'];
        return [
            $repo->getForDashboardTotal($req),
            $histories->map(function ($history) use ($date, $time, $dateToFind) {
                $duration = null;
                $details = $dateToFind
                    ? array_values(array_filter($history->details, fn($dt) => $dt['date'] == $dateToFind))
                    : $history->details;
                $detail = $details[0];
                $last_detail = $details[count($details) - 1];

                if ($dateToFind && $dateToFind != $history->date_scan) {
                    $history->date_scan = $dateToFind;
                }

                $out_time = null;
                $in_time = $last_detail['time'];
                if ($detail['station'] != 'Exit') {
                    $duration = $this->getDuration(
                        $history->date_scan,
                        $history->time_scan,
                        $date,
                        $time
                    );
                } else {
                    $out_time = $detail['time'];
                    $duration = $this->getDuration(
                        $history->date_scan,
                        $history->time_scan,
                        $detail['date'],
                        $detail['time']
                    );
                }

                return [
                    "in"              => Carbon::parse($in_time)->format('g:i A'),
                    "out"             => $out_time ? Carbon::parse($out_time)->format('g:i A') : null,
                    "date"            => Carbon::parse($history->date_scan)->format('m/j/y'),
                    'duration'        => $duration,
                    "station"         =>  $detail['station'],
                    "plate_no"        => $history->truck->plate_no,
                    "ownership"       => $history->truck->provider,
                    "location"        => $history->location,
                    "capacity"        => $history->truck->capacity,
                    "location_source" => $history->truck->location,
                    "entry_error" => $history->entry_error,
                    "exit_error" => $history->exit_error,
                    'last_has_exit_error' => $history->last_has_exit_error,
                ];
            })
        ];
    }

    private function setRow(&$row, &$sheet, $station, $date, $in, $out, $duration, $error)
    {
        $sheet->setCellValue("G$row", $station);
        $sheet->setCellValue("H$row", $date);
        $sheet->setCellValue("I$row", $error == 'No entry record found' ? '-' : $in);
        $sheet->setCellValue("J$row", $error == 'No exit record found' ? '-' : $out);
        $sheet->setCellValue("K$row", $duration);
        $sheet->setCellValue("L$row", $error);
        // $sheet->setCellValue("L$row", $item->entry_or_exit_site ?? '');
        $row++;
    }

    function export($req, ScanHistoryRepository $repo)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Date');
        $sheet->setCellValue('B1', 'Plate No');
        $sheet->setCellValue('C1', 'Ownership');
        $sheet->setCellValue('D1', 'Location');
        $sheet->setCellValue('E1', 'Pallet Capacity');
        $sheet->setCellValue('F1', 'Truck Source');
        $sheet->setCellValue('G1', 'Station');
        $sheet->setCellValue('H1', 'Date');
        $sheet->setCellValue('I1', 'In');
        $sheet->setCellValue('J1', 'Out');
        $sheet->setCellValue('K1', 'Duration');
        $sheet->setCellValue('L1', 'Error');
        // $sheet->setCellValue('M1', 'Id');

        $data = $repo->getForDashboardExport($req);

        $dateToFind = $req['date'];
        $row = 2;
        foreach ($data as $item) {
            // $duration = $item->out_time_scan ? $this->getDuration(
            //     $item->date_scan,
            //     $item->time_scan,
            //     $item->out_date_scan,
            //     $item->out_time_scan
            // ) : '-';

            $details =  !$dateToFind
                ? $item->details
                : array_filter($item->details, fn($detail) => $detail['date'] == $dateToFind);
            // $details =  $item->details;
            $rowCount = count($details);
            if ($dateToFind && $item->date_scan != $dateToFind)
                $rowCount--;

            $dateForExport = !$dateToFind && $item->date_scan != $details[0]['date']
                ? (Carbon::parse($item->date_scan)->format('m/j/y') . " - " . Carbon::parse($details[0]['date'])->format('m/j/y'))
                : Carbon::parse($dateToFind  ?? $item->date_scan)->format('m/j/y');

            $sheet->setCellValue("A$row", $dateForExport);
            $sheet->setCellValue("B$row", $item->truck->plate_no);
            $sheet->setCellValue("C$row", $item->truck->provider);
            $sheet->setCellValue("D$row", $item->location);
            $sheet->setCellValue("E$row", $item->truck->capacity);
            $sheet->setCellValue("F$row", $item->truck->location);

            $rowToMerge = $row + $rowCount;
            $columns = ['A', 'B', 'C', 'D', 'E', 'F'];
            foreach ($columns as $column) {
                $merged = "$column$row:$column$rowToMerge";
                $sheet->getStyle($merged)->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->mergeCells($merged);
            }

            $out_date = null;
            $out_time = null;
            foreach ($details as $detail) {
                // $sheet->setCellValue("M$row", array_key_exists('a', $detail) ? $detail['a'] : null);

                $duration = $out_time && $detail['station'] != 'Exit' ? $this->getDuration(
                    $detail['date'],
                    $detail['time'],
                    $out_date,
                    $out_time
                ) : '-';

                if ($detail['station'] == 'Exit')
                    $this->setRow(
                        $row,
                        $sheet,
                        $detail['station'],
                        $detail['date'],
                        '-',
                        Carbon::parse($detail['time'])->format('g:i A'),
                        $duration,
                        $item->exit_error ?? '-'
                    );
                else
                    $this->setRow(
                        $row,
                        $sheet,
                        $detail['station'] . (array_key_exists('no', $detail) ? ' ' . $detail['no'] : null),
                        $detail['date'],
                        Carbon::parse($detail['time'])->format('g:i A'),
                        $out_time ? Carbon::parse($out_time)->format('g:i A') : '-',
                        $duration,
                        '-'
                    );
                $out_date = $detail['date'];
                $out_time = $detail['time'];
            }
            if (!$dateToFind || ($dateToFind && $item->date_scan == $dateToFind))
                $this->setRow(
                    $row,
                    $sheet,
                    'Entry',
                    $item->date_scan,
                    Carbon::parse($item->time_scan)->format('g:i A'),
                    '-',
                    '-',
                    $item->entry_error ?? '-'
                );
        }

        $writer = new Xlsx($spreadsheet);

        // Stream response to download
        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $filename = "dashboard_report";

        if ($req['plate_no'])
            $filename .= "_" . $req['plate_no'];
        if ($req['date'])
            $filename .= "_" . $req['date'];
        if ($req['logistics_unit'])
            $filename .= "_" . $req['logistics_unit'];
        if ($req['cluster'])
            $filename .= "_" . $req['cluster'];
        if ($req['location_codes'] && count($req['location_codes']) == 1 && count($data) > 0)
            $filename .= "_" . $data[0]->location;
        if ($req['capacity'])
            $filename .= "_" . $req['capacity'];

        $filename .= " (" . date('mdYhis') . ")";

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', "attachment;filename=$filename.xlsx");
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }
}
