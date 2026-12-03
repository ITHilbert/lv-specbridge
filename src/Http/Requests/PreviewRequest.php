<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

final class PreviewRequest extends SpecBridgeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'content' => ['present', 'string'],
        ];
    }
}
