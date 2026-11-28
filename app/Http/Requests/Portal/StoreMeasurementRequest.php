<?php

namespace App\Http\Requests\Portal;

use App\Http\Requests\Admin\StorePersonalHealthRecordRequest;

class StoreMeasurementRequest extends StorePersonalHealthRecordRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['patient_id']);

        return $rules;
    }
}
