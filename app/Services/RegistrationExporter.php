<?php

namespace App\Services;

use App\Models\InterestRegistration;
use App\Support\SecurityLog;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Builds the downloadable Excel (.xlsx) or CSV list of interest registrations.
 * Synchronous (no queue needed) and protected against spreadsheet formula injection.
 */
class RegistrationExporter
{
    /** @param Builder<InterestRegistration> $query */
    public function download(Builder $query, string $format = 'xlsx', bool $includeStatus = false): BinaryFileResponse
    {
        $format = $format === 'csv' ? 'csv' : 'xlsx';
        $path = tempnam(sys_get_temp_dir(), 'kdsu-export-');
        $writer = $format === 'csv' ? new CsvWriter : new XlsxWriter;
        $writer->openToFile($path);

        $headers = ['Email', 'Country', 'Registered on'];
        if ($includeStatus) {
            $headers = [...$headers, 'Status', 'Flag reason'];
        }
        $writer->addRow(Row::fromValues($headers, (new Style)->setFontBold()));

        $count = 0;
        foreach ($query->clone()->reorder()->orderBy('created_at')->lazy(500) as $registration) {
            $row = [
                static::cell($registration->email),
                static::cell($registration->country),
                $registration->created_at->format('Y-m-d H:i'),
            ];
            if ($includeStatus) {
                $row[] = static::cell(InterestRegistration::STATUSES[$registration->status] ?? $registration->status);
                $row[] = static::cell($registration->flag_reason);
            }
            $writer->addRow(Row::fromValues($row));
            $count++;
        }

        $writer->close();

        SecurityLog::record('registrations.exported', ['format' => $format, 'rows' => $count]);

        $filename = 'kdsu-interest-registrations-'.now()->format('Y-m-d').'.'.$format;

        return response()->download($path, $filename, [
            'Content-Type' => $format === 'csv'
                ? 'text/csv; charset=UTF-8'
                : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Neutralise spreadsheet formulas (CSV/Excel injection): values starting with
     * = + - @ or control characters are prefixed with an apostrophe so Excel shows
     * them as text instead of executing them.
     */
    public static function cell(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
