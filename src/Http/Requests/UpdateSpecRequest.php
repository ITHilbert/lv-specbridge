<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

final class UpdateSpecRequest extends SpecBridgeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255'],
            'content' => ['present', 'string'],
            'base_etag' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
        ];
    }

    public function baseEtag(): string
    {
        return (string) $this->input('base_etag');
    }
}
