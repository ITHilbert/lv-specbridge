<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

final class ShowSpecRequest extends SpecBridgeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255'],
        ];
    }
}
