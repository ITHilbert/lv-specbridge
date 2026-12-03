<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

final class ResolveRequest extends SpecBridgeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2048', 'regex:/^https?:\/\/[^\s\/]+/i'],
            'method' => ['sometimes', 'string', 'in:GET,POST,PUT,PATCH,DELETE,get,post,put,patch,delete'],
        ];
    }

    public function pageUrl(): string
    {
        return (string) $this->input('url');
    }

    public function httpMethod(): string
    {
        return strtoupper((string) $this->input('method', 'GET'));
    }
}
