<?php

namespace App\Support;

class ServiceResultFormFields
{
    public static function inputHint(string $key): ?array
    {
        return match ($key) {
            'specimen' => ['Ví dụ: Máu toàn phần EDTA', 'Đối chiếu loại mẫu trên nhãn hoặc phiếu lấy mẫu.'],
            'specimen_code' => ['Ví dụ: BP-00125', 'Nhập mã trên nhãn mẫu hoặc phiếu bàn giao mẫu.'],
            'specimen_collected_at' => ['', 'Chọn ngày giờ thực tế được ghi trên phiếu lấy mẫu.'],
            'specimen_received_at' => ['', 'Chọn ngày giờ phòng xét nghiệm tiếp nhận mẫu.'],
            'specimen_condition' => ['Ví dụ: Đủ thể tích, ống còn nguyên', 'Ghi tình trạng thực tế lúc nhận mẫu.'],
            'technique', 'method' => ['', 'Ghi phương pháp hoặc kỹ thuật theo phiếu thực hiện hay thông tin thiết bị.'],
            default => null,
        };
    }

    private const LAB = [
        'specimen_code' => ['Mã bệnh phẩm', 'text'],
        'specimen_collected_at' => ['Ngày giờ lấy mẫu', 'datetime-local'],
        'specimen_received_at' => ['Ngày giờ nhận mẫu', 'datetime-local'],
        'specimen_condition' => ['Tình trạng mẫu khi tiếp nhận', 'text'],
        'technique' => ['Phương pháp xét nghiệm', 'text'],
    ];

    private const IMAGING = [
        'body_region' => ['Vùng khảo sát / bên khảo sát', 'text'],
        'comparison' => ['Đối chiếu kết quả trước đó', 'textarea'],
        'limitations' => ['Chất lượng hình ảnh / giới hạn khảo sát', 'textarea'],
        'recommendation' => ['Đề nghị (nếu có)', 'textarea'],
    ];

    private const ENDOSCOPY = [
        'scope' => ['Vị trí và phạm vi quan sát', 'text'],
        'preparation' => ['Chuẩn bị / chất lượng chuẩn bị', 'text'],
        'sedation' => ['Vô cảm / tiền mê (nếu có)', 'text'],
        'biopsy' => ['Vị trí lấy mẫu / sinh thiết (nếu có)', 'textarea'],
        'interventions' => ['Can thiệp trong nội soi (nếu có)', 'textarea'],
        'complications' => ['Tai biến, biến chứng (nếu có)', 'textarea'],
        'recommendation' => ['Hướng xử trí / dặn dò', 'textarea'],
    ];

    private const FUNCTIONAL = [
        'technique' => ['Phương pháp và quy trình đo', 'text'],
        'conditions' => ['Điều kiện thực hiện phép đo', 'text'],
        'limitations' => ['Chất lượng phép đo / giới hạn đánh giá', 'textarea'],
        'recommendation' => ['Đề nghị (nếu có)', 'textarea'],
    ];

    private const INTERVENTION = [
        'body_region' => ['Vị trí thực hiện', 'text'],
        'duration' => ['Thời lượng thực hiện', 'text'],
        'before_care' => ['Tình trạng trước thực hiện', 'textarea'],
        'complications' => ['Diễn biến bất thường / biến chứng (nếu có)', 'textarea'],
        'instructions' => ['Hướng dẫn theo dõi sau thực hiện', 'textarea'],
    ];

    public static function additions(string $name): array
    {
        return match ($name) {
            'Phiếu xét nghiệm' => self::LAB + ['conclusion' => ['Kết luận', 'textarea']],
            'Phiếu kết quả xét nghiệm sinh hóa', 'Phiếu kết quả xét nghiệm huyết học' => self::LAB,
            'Phiếu kết quả tổng phân tích nước tiểu' => self::LAB + [
                'collection_method' => ['Cách lấy mẫu', 'text'],
                'appearance' => ['Màu sắc / độ trong', 'text'],
                'sediment' => ['Kết quả soi cặn lắng (nếu chỉ định)', 'textarea'],
            ],
            'Phiếu kết quả vi sinh và miễn dịch' => self::LAB + [
                'sample_site' => ['Vị trí lấy bệnh phẩm', 'text'],
                'microbiology' => ['Kết quả nuôi cấy / vi sinh vật định danh (nếu chỉ định)', 'textarea'],
                'susceptibility' => ['Kháng sinh đồ / diễn giải độ nhạy (nếu chỉ định)', 'textarea'],
            ],
            'Phiếu chẩn đoán hình ảnh' => self::IMAGING,
            'Phiếu kết quả chẩn đoán hình ảnh X-quang' => self::IMAGING + [
                'projection' => ['Tư thế / hướng chiếu', 'text'],
            ],
            'Phiếu kết quả chẩn đoán hình ảnh CT và MRI' => self::IMAGING + [
                'acquisition_protocol' => ['Quy trình chụp / các chuỗi xung', 'text'],
                'contrast' => ['Thuốc cản quang / đối quang và các thì chụp (nếu có)', 'text'],
            ],
            'Phiếu kết quả siêu âm' => self::IMAGING + [
                'transducer' => ['Loại đầu dò / đường khảo sát', 'text'],
                'doppler' => ['Khảo sát Doppler (nếu chỉ định)', 'textarea'],
                'measurements' => ['Số đo siêu âm', 'measurements'],
            ],
            'Phiếu nội soi', 'Phiếu kết quả nội soi' => self::ENDOSCOPY,
            'Phiếu kết quả điện tâm đồ' => [
                'recording_mode' => ['Phương thức ghi / chuyển đạo', 'text'],
                'calibration' => ['Tốc độ giấy / độ nhạy', 'text'],
                'measurements' => ['Thông số điện tâm đồ', 'measurements'],
                'rhythm' => ['Nhịp và trục điện tim', 'text'],
                'limitations' => ['Chất lượng bản ghi / nhiễu', 'textarea'],
                'recommendation' => ['Đề nghị (nếu có)', 'textarea'],
            ],
            'Phiếu thăm dò chức năng', 'Phiếu kết quả thăm dò chức năng' => self::FUNCTIONAL,
            'Phiếu thực hiện dịch vụ', 'Phiếu kết quả thủ thuật' => self::INTERVENTION + [
                'anesthesia' => ['Vô cảm (nếu có)', 'text'],
                'materials' => ['Thuốc và vật tư đã sử dụng (nếu có)', 'textarea'],
            ],
            'Phiếu kết quả phục hồi chức năng' => self::INTERVENTION + [
                'session' => ['Buổi thực hiện / đợt điều trị', 'text'],
                'settings' => ['Thông số hoặc mức vận động thực tế', 'text'],
                'response' => ['Đáp ứng sau buổi tập / trị liệu', 'textarea'],
            ],
            'Phiếu kết quả chăm sóc ngoại trú' => self::INTERVENTION + [
                'materials' => ['Vật tư đã sử dụng (nếu có)', 'textarea'],
                'measurements' => ['Chỉ số theo dõi (nếu có)', 'measurements'],
                'response' => ['Tình trạng sau chăm sóc', 'textarea'],
            ],
            default => [],
        };
    }

    public static function expand(string $name, array $fields): array
    {
        $existingKeys = array_column($fields, 'key');
        $additional = array_diff_key(self::additions($name), array_flip($existingKeys));
        $shortFields = [];
        $detailFields = [];
        foreach ($additional as $key => [$label, $type]) {
            $definition = ['key' => $key, 'label' => $label, 'type' => $type, 'required' => false];
            if (in_array($type, ['text', 'datetime-local'], true)) {
                $shortFields[] = $definition;
            } else {
                $detailFields[] = $definition;
            }
        }

        if (! $additional) {
            return $fields;
        }

        $firstDetail = array_search(true, array_map(fn ($field) => ! in_array($field['type'], ['text', 'datetime-local'], true), $fields), true);
        array_splice($fields, $firstDetail === false ? count($fields) : $firstDetail, 0, $shortFields);
        $conclusion = array_search('conclusion', array_column($fields, 'key'), true);
        if ($conclusion === false) {
            $conclusion = array_search('interpretation', array_column($fields, 'key'), true);
        }
        array_splice($fields, $conclusion === false ? count($fields) : $conclusion, 0, $detailFields);

        return $fields;
    }
}
