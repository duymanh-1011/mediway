<?php

namespace App\Support;

/**
 * Default service routing for seeded catalogs. These mappings are operational
 * defaults; a facility's approved technical scope and each practitioner's
 * licence remain authoritative.
 */
final class MedicalServiceSpecialtyAssignments
{
    private const BASE_SERVICE_ASSIGNMENTS = [
        'DVXN001' => ['CKNOI', 'CKNHI', 'CKSPK', 'CKTM', 'CKTH', 'CKUB', 'CKTN', 'CKUT'],
        'DVXN002' => ['CKNOI', 'CKNHI', 'CKTH', 'CKUB', 'CKTN', 'CKHH'],
        'DVXN003' => ['CKNOI', 'CKNT', 'CKTH', 'CKUB'],
        'DVXN004' => ['CKNOI', 'CKNHI', 'CKSPK', 'CKUB'],
        'DVXN005' => ['CKNOI', 'CKNT'],
        'DVXN006' => ['CKNOI', 'CKTM', 'CKUB'],
        'DVXN007' => ['CKNOI', 'CKNT', 'CKTM'],

        'DVCD001' => ['CKHH', 'CKNHI', 'CKNOI', 'CKTM'],
        'DVCD002' => ['CKTMH'],
        'DVCD003' => ['CKNGT', 'CKNOI', 'CKTH', 'CKUB'],
        'DVCD004' => ['CKCXK', 'CKNGT', 'CKTK'],
        'DVCD005' => ['CKNGT', 'CKTK', 'CKUT'],
        'DVCD006' => ['CKCXK', 'CKNGT'],
        'DVSA001' => ['CKNOI', 'CKNT'],
        'DVSA002' => ['CKTM'],
        'DVSA003' => ['CKCXK', 'CKDL', 'CKNGT'],

        'DVTDCN001' => ['CKTM'],
        'DVTDCN002' => ['CKTMH'],
        'DVTDCN003' => ['CKHH'],
        'DVTDCN004' => ['CKTMH'],
        'DVTDCN005' => ['CKTM'],
        'DVNS001' => ['CKTH'],
        'DVNS002' => ['CKTH'],
        'DVNS003' => ['CKTMH'],

        'DVTT001' => ['CKTMH'],
        'DVTT002' => ['CKHH', 'CKTMH'],
        'DVTT003' => ['CKDL', 'CKNGT'],
        'DVTT004' => ['CKTMH'],
        'DVPHCN001' => ['CKCXK', 'CKTK'],
        'DVPHCN002' => ['CKCXK', 'CKTK'],
        'DVPHCN003' => ['CKCXK'],
        'DVCSSK001' => ['CKDL', 'CKNGT'],
        'DVCSSK002' => ['CKNHI', 'CKNOI', 'CKTM'],
        'DVCSSK003' => ['CKDL', 'CKNGT'],
    ];

    private const DEFENSE_SERVICE_ASSIGNMENTS = [
        'Định lượng AST (GOT)' => ['CKNOI', 'CKTH', 'CKTN', 'CKUT'],
        'Định lượng ALT (GPT)' => ['CKNOI', 'CKTH', 'CKTN', 'CKUT'],
        'Định lượng ure máu' => ['CKNOI', 'CKUB'],
        'Định lượng acid uric máu' => ['CKCXK', 'CKNOI', 'CKUB'],
        'Định lượng natri máu' => ['CKNOI', 'CKTM', 'CKUB'],
        'Định lượng kali máu' => ['CKNOI', 'CKTM', 'CKUB'],
        'Định lượng calci toàn phần' => ['CKCXK', 'CKNOI', 'CKUB'],
        'Định lượng albumin máu' => ['CKNOI', 'CKTH', 'CKTN', 'CKUT'],
        'Định lượng protein toàn phần' => ['CKNOI', 'CKTH', 'CKTN', 'CKUT'],
        'Định lượng GGT' => ['CKNOI', 'CKTH', 'CKTN'],
        'Định lượng phosphatase kiềm (ALP)' => ['CKNOI', 'CKTH', 'CKUT'],
        'Định lượng bilirubin toàn phần' => ['CKNOI', 'CKTH', 'CKTN'],
        'Định lượng bilirubin trực tiếp' => ['CKNOI', 'CKTH', 'CKTN'],
        'Định lượng troponin I độ nhạy cao' => ['CKTM'],
        'Định lượng ferritin' => ['CKNHI', 'CKNOI', 'CKSPK', 'CKTN'],
        'Định lượng TSH' => ['CKNOI', 'CKNT'],
        'Định lượng FT4' => ['CKNOI', 'CKNT'],
        'Định lượng D-dimer' => ['CKHH', 'CKNGT', 'CKSPK', 'CKTM'],
        'Tổng phân tích nước tiểu 10 thông số' => ['CKNHI', 'CKNOI', 'CKSPK', 'CKUB'],
        'Cấy nước tiểu và kháng sinh đồ' => ['CKNHI', 'CKNOI', 'CKSPK', 'CKTN', 'CKUB'],

        'X-quang xương bàn tay thẳng - nghiêng' => ['CKCXK', 'CKNGT'],
        'X-quang khớp gối thẳng - nghiêng' => ['CKCXK', 'CKNGT'],
        'X-quang khung chậu thẳng' => ['CKNGT', 'CKSPK', 'CKUB'],
        'X-quang cột sống cổ thẳng - nghiêng' => ['CKCXK', 'CKNGT', 'CKTK'],
        'X-quang ngực nghiêng' => ['CKHH', 'CKNHI', 'CKNOI', 'CKTM'],
        'X-quang xương đùi thẳng - nghiêng' => ['CKCXK', 'CKNGT'],
        'X-quang cột sống thắt lưng thẳng - nghiêng' => ['CKCXK', 'CKNGT', 'CKTK'],
        'X-quang khớp vai thẳng' => ['CKCXK', 'CKNGT'],
        'CT lồng ngực không tiêm thuốc cản quang' => ['CKHH', 'CKTM', 'CKUT'],
        'CT ổ bụng - chậu' => ['CKNGT', 'CKSPK', 'CKTH', 'CKUB', 'CKUT'],
        'CT xoang cạnh mũi' => ['CKTMH'],
        'CT cột sống thắt lưng' => ['CKCXK', 'CKNGT', 'CKTK'],
        'MRI sọ não' => ['CKNGT', 'CKTK', 'CKUT'],
        'MRI cột sống thắt lưng' => ['CKCXK', 'CKNGT', 'CKTK'],
        'MRI khớp vai' => ['CKCXK', 'CKNGT'],
        'MRI khớp háng' => ['CKCXK', 'CKNGT'],

        'Siêu âm tuyến vú hai bên' => ['CKSPK', 'CKUT'],
        'Siêu âm tuyến tiền liệt qua thành bụng' => ['CKUB', 'CKUT'],
        'Siêu âm Doppler mạch cảnh' => ['CKTK', 'CKTM'],
        'Siêu âm Doppler tĩnh mạch chi dưới' => ['CKNGT', 'CKTM'],
        'Siêu âm khớp gối' => ['CKCXK', 'CKNGT'],
        'Siêu âm phần mềm thành bụng' => ['CKDL', 'CKNGT'],
        'Siêu âm phụ khoa qua đường bụng' => ['CKSPK'],
        'Siêu âm Doppler động mạch chi dưới' => ['CKNGT', 'CKTM'],

        'Nội soi thực quản - dạ dày - tá tràng' => ['CKTH'],
        'Nội soi đại tràng toàn bộ' => ['CKTH'],
        'Nội soi trực tràng' => ['CKTH'],
        'Nội soi thanh quản' => ['CKTMH'],
        'Nội soi tai' => ['CKTMH'],
        'Nội soi bàng quang chẩn đoán' => ['CKUB', 'CKUT'],

        'Siêu âm tim Doppler màu' => ['CKTM'],
        'Điện não đồ thường quy' => ['CKTK'],
        'Đo hô hấp ký' => ['CKHH'],
        'Đo loãng xương bằng phương pháp DEXA' => ['CKCXK', 'CKNT'],
        'Đo điện cơ và dẫn truyền thần kinh' => ['CKCXK', 'CKTK'],
        'Đo chỉ số ABI hai chi dưới' => ['CKNGT', 'CKTM'],

        'Thay băng vết thương sạch' => ['CKDL', 'CKNGT'],
        'Cắt chỉ vết thương nhỏ' => ['CKDL', 'CKNGT'],
        'Lấy dị vật nông ở da' => ['CKDL', 'CKNGT'],
        'Rửa vết thương ngoại trú' => ['CKDL', 'CKNGT'],
        'Khâu vết thương phần mềm nhỏ' => ['CKNGT'],
        'Chọc hút dịch khớp gối' => ['CKCXK', 'CKNGT'],

        'Tập phục hồi chức năng khớp vai' => ['CKCXK', 'CKTK'],
        'Tập phục hồi chức năng khớp gối' => ['CKCXK', 'CKTK'],
        'Tập phục hồi chức năng cột sống' => ['CKCXK', 'CKTK'],
        'Tập thăng bằng và dáng đi' => ['CKCXK', 'CKTK'],
        'Tập vận động sau bất động chi' => ['CKCXK', 'CKNGT'],

        'Đo huyết áp và ghi nhận chỉ số' => ['CKNOI', 'CKTM'],
        'Đo đường huyết mao mạch tại giường' => ['CKNOI', 'CKNT'],
        'Thay băng vết mổ ngoại trú' => ['CKDL', 'CKNGT'],
        'Tư vấn chăm sóc sức khỏe ban đầu' => ['CKNOI'],
        'Theo dõi dấu hiệu sinh tồn ngoại trú' => ['CKNHI', 'CKNOI', 'CKTM'],
        'Tư vấn theo dõi sức khỏe định kỳ' => ['CKNOI'],
        'Đánh giá tình trạng dinh dưỡng ngoại trú' => ['CKNHI', 'CKNOI', 'CKNT', 'CKSPK'],
    ];

    private const RENAL_ULTRASOUND_NAMES = [
        'Siêu âm thận- tiết niệu',
        'Siêu âm thận - tiết niệu',
        'Siêu âm thận – tiết niệu',
        'Siêu âm hệ tiết niệu (thận, tuyến thượng thận, bàng quang, tiền liệt tuyến)',
    ];

    public static function baseServiceAssignments(): array
    {
        return self::BASE_SERVICE_ASSIGNMENTS;
    }

    public static function forSeededService(string $serviceCode, string $serviceName): array
    {
        if (isset(self::BASE_SERVICE_ASSIGNMENTS[$serviceCode])) {
            return self::BASE_SERVICE_ASSIGNMENTS[$serviceCode];
        }

        if (isset(self::DEFENSE_SERVICE_ASSIGNMENTS[$serviceName])) {
            return self::DEFENSE_SERVICE_ASSIGNMENTS[$serviceName];
        }

        if (in_array($serviceName, self::RENAL_ULTRASOUND_NAMES, true)
            || (str_contains(mb_strtolower($serviceName), 'siêu âm')
                && (str_contains(mb_strtolower($serviceName), 'thận') || str_contains(mb_strtolower($serviceName), 'tiết niệu')))) {
            return ['CKUB'];
        }

        return [];
    }
}
