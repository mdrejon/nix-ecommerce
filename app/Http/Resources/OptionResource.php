<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OptionResource extends JsonResource
{
    /**
     * @return array{value: mixed, label: mixed}
     */
    public function toArray(Request $request): array
    {
        return [
            'value' => data_get($this->resource, 'value', data_get($this->resource, 'id')),
            'label' => data_get($this->resource, 'label', data_get($this->resource, 'name')),
        ];
    }
}
