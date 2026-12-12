<?php

declare(strict_types=1);

namespace App\Http\Requests\Provider;

class UpdateServiceRequest extends StoreServiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach ($rules as $key => $value) {
            if (is_array($value)) {
                array_unshift($value, 'sometimes');
                $rules[$key] = $value;
            }
        }

        return $rules;
    }
}
