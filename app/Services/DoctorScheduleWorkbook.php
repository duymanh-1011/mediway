<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use ZipArchive;

class DoctorScheduleWorkbook
{
    private const HEADERS = ['Ngày', 'Ca sáng', 'Phòng khám ca sáng', 'Ca chiều', 'Phòng khám ca chiều'];

    private const LEGACY_HEADERS = ['Ngày', 'Ca sáng', 'Ca chiều'];

    private const MAX_BATCH_ROWS = 31000;

    private const MAX_BATCH_SHEETS = 1000;

    public function read(string $path, string $month): array
    {
        return $this->readRows($path, $month, false)[''];
    }

    public function readBatch(string $path, string $month): array
    {
        return $this->readRows($path, $month, true);
    }

    private function readRows(string $path, string $month, bool $batch): array
    {
        $this->checkArchive($path, $batch);
        $reader = new XlsxReader;
        try {
            $info = $reader->listWorksheetInfo($path);
            $flatBatch = $batch && count($info) === 1 && $info[0]['totalColumns'] === 6;
            $maxSheets = $batch ? self::MAX_BATCH_SHEETS : 1;
            if ($info === [] || count($info) > $maxSheets) {
                $this->invalid('Số trang tính không hợp lệ. Hãy tải mẫu Excel từ trang lịch làm việc bác sĩ.');
            }
            foreach ($info as $sheetInfo) {
                $maxRows = $flatBatch ? self::MAX_BATCH_ROWS : 31;
                $allowedColumns = $flatBatch ? [6] : ($batch ? [5] : [3, 5]);
                if ($sheetInfo['totalRows'] > $maxRows + 1 || ! in_array($sheetInfo['totalColumns'], $allowedColumns, true)) {
                    $this->invalid("Trang tính {$sheetInfo['worksheetName']} không đúng cấu trúc mẫu hoặc có quá nhiều dòng.");
                }
            }
            $book = $reader->load($path);
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception | \PhpOffice\PhpSpreadsheet\Exception $error) {
            $this->invalid('Không đọc được file Excel .xlsx.');
        }

        try {
            $doctors = [];
            $sheetCodes = [];
            foreach ($book->getAllSheets() as $index => $sheet) {
                $sheetDoctor = $batch && ! $flatBatch ? mb_strtoupper(trim($sheet->getTitle())) : '';
                $location = $sheetDoctor !== '' ? "Sheet $sheetDoctor · " : '';
                if ($batch && ! $flatBatch) {
                    if ($sheetDoctor === '' || isset($sheetCodes[$sheetDoctor])) {
                        $this->invalid('Mỗi sheet cần có tên là một mã bác sĩ riêng.');
                    }
                    $sheetCodes[$sheetDoctor] = true;
                }
                $columns = array_slice(['A', 'B', 'C', 'D', 'E', 'F'], 0, $info[$index]['totalColumns']);
                $legacy = count($columns) === 3;
                $headers = array_map(fn ($column) => trim((string) $sheet->getCell($column.'1')->getValue()), $columns);
                if ($headers !== ($flatBatch ? ['Mã bác sĩ', ...self::HEADERS] : ($legacy ? self::LEGACY_HEADERS : self::HEADERS))) {
                    $this->invalid($location.'Tiêu đề cột không khớp. Hãy tải mẫu Excel tương ứng từ trang lịch làm việc bác sĩ.');
                }
                $shiftColumns = $legacy ? ['MORNING' => [1, null], 'AFTERNOON' => [2, null]]
                    : ['MORNING' => [1, 2], 'AFTERNOON' => [3, 4]];
                for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
                    $values = [];
                    foreach ($columns as $column) {
                        $cell = $sheet->getCell($column.$row);
                        if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                            $this->invalid("{$location}Dòng $row chứa công thức. Hãy nhập giá trị trực tiếp.");
                        }
                        $values[] = $cell->getValue();
                    }
                    if (array_reduce($values, fn (bool $empty, $value) => $empty && blank($value), true)) {
                        continue;
                    }
                    $doctorCode = $flatBatch ? mb_strtoupper(trim((string) array_shift($values))) : $sheetDoctor;
                    if ($batch && $doctorCode === '') {
                        $this->invalid("{$location}Dòng $row: nhập mã bác sĩ.");
                    }
                    $date = $this->date($values[0], $book->getExcelCalendar());
                    if ($date === null || substr($date, 0, 7) !== $month) {
                        $this->invalid("{$location}Ngày ở dòng $row không hợp lệ hoặc nằm ngoài tháng đã chọn.");
                    }
                    if (isset($doctors[$doctorCode][$date])) {
                        $this->invalid("{$location}Ngày ở dòng $row bị trùng".($batch ? " cho bác sĩ $doctorCode." : "."));
                    }
                    foreach ($shiftColumns as $code => [$statusColumn, $roomColumn]) {
                        $shift = $code === 'MORNING' ? 'ca sáng' : 'ca chiều';
                        $state = match (mb_strtoupper(trim((string) $values[$statusColumn]))) {
                            'LÀM' => 'WORKING',
                            'NGHỈ' => 'OFF',
                            'GIỮ NGUYÊN' => 'KEEP',
                            default => $this->invalid("{$location}Dòng $row ($shift): chọn LÀM, NGHỈ hoặc GIỮ NGUYÊN."),
                        };
                        $roomCode = $roomColumn === null ? '' : trim(explode(' | ', trim((string) $values[$roomColumn]), 2)[0]);
                        if (! $legacy && $state === 'WORKING' && $roomCode === '') {
                            $this->invalid("{$location}Dòng $row ($shift): nhập mã phòng khám cho ca LÀM.");
                        }
                        if ($state === 'OFF' && $roomCode !== '') {
                            $this->invalid("{$location}Dòng $row ($shift): để trống phòng khám cho ca NGHỈ.");
                        }
                        $doctors[$doctorCode][$date][$code] = ['state' => $state, 'room_code' => $roomCode !== '' ? $roomCode : null];
                    }
                }
                if ($sheetDoctor !== '' && ! isset($doctors[$sheetDoctor])) {
                    $this->invalid("Sheet $sheetDoctor chưa có ngày để nhập.");
                }
            }
            if ($doctors === []) {
                $this->invalid('File chưa có ngày làm việc hoặc ngày nghỉ để nhập.');
            }
            foreach ($doctors as &$days) {
                ksort($days);
            }
            unset($days);

            return $doctors;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    public function template(string $month, ?array $doctorCodes = null): Spreadsheet
    {
        $book = new Spreadsheet;
        $first = \DateTimeImmutable::createFromFormat('!Y-m', $month);
        foreach ($doctorCodes ?? ['Lịch bác sĩ'] as $index => $title) {
            $sheet = $index === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheet->setTitle($title);
            $this->fillTemplateSheet($sheet, $first);
        }

        return $book;
    }

    private function fillTemplateSheet(Worksheet $sheet, \DateTimeImmutable $first): void
    {
        $sheet->fromArray(self::HEADERS, null, 'A1');
        $numberOfDays = (int) $first->format('t');
        for ($day = 0; $day < $numberOfDays; $day++) {
            $sheet->fromArray(
                [Date::PHPToExcel($first->modify("+$day days")), 'GIỮ NGUYÊN', null, 'GIỮ NGUYÊN'],
                null,
                'A'.($day + 2),
            );
        }
        $lastRow = $numberOfDays + 1;
        $sheet->getStyle('A1:E1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (['A' => 16, 'B' => 18, 'C' => 32, 'D' => 18, 'E' => 32] as $column => $width) {
            $sheet->getColumnDimension($column)->setWidth($width);
        }
        $sheet->getStyle('A2:A'.$lastRow)->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $statusValidation = (new DataValidation)
            ->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Trạng thái không hợp lệ')
            ->setError('Chọn LÀM, NGHỈ hoặc GIỮ NGUYÊN.')
            ->setFormula1('"LÀM,NGHỈ,GIỮ NGUYÊN"');
        foreach (['B', 'D'] as $column) {
            $sheet->setDataValidation($column.'2:'.$column.$lastRow, clone $statusValidation);
        }
    }

    private function date(mixed $value, int $calendar): ?string
    {
        if ((is_int($value) || is_float($value)) && $value >= 1 && $value < 2957000 && floor($value) == $value) {
            $previous = Date::getExcelCalendar();
            Date::setExcelCalendar($calendar);
            try {
                return Date::excelToDateTimeObject($value)->format('Y-m-d');
            } finally {
                Date::setExcelCalendar($previous);
            }
        }
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);
        foreach (['Y-m-d', 'd/m/Y'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function checkArchive(string $path, bool $batch): void
    {
        if (! class_exists(ZipArchive::class)) {
            $this->invalid('PHP chưa bật extension ZIP để đọc tệp Excel. Hãy bật extension=zip trong php.ini và khởi động lại máy chủ PHP.');
        }
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            $this->invalid('File không phải là bảng tính .xlsx hợp lệ.');
        }
        try {
            $size = 0;
            if ($archive->numFiles > ($batch ? 3 * self::MAX_BATCH_SHEETS + 128 : 128) || $archive->locateName('[Content_Types].xml') === false) {
                $this->invalid('Cấu trúc file Excel không hợp lệ.');
            }
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $entry = $archive->statIndex($index);
                if (! $entry || ($size += $entry['size']) > 16 * 1024 * 1024) {
                    $this->invalid('Nội dung giải nén của file Excel quá lớn.');
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['workbook' => $message]);
    }
}
