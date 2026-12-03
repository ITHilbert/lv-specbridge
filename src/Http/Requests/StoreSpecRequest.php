<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

use ITHilbert\SpecBridge\Domain\TemplateAction;

final class StoreSpecRequest extends SpecBridgeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'path' => ['required', 'string', 'max:255'],
            'content' => ['sometimes', 'nullable', 'string'],
            'title' => ['sometimes', 'nullable', 'string', 'max:200'],
            'route' => ['sometimes', 'nullable', 'string', 'max:255'],
            'actions' => ['sometimes', 'array', 'max:200'],
            'actions.*.id' => ['required', 'string', 'max:128'],
            'actions.*.label' => ['sometimes', 'nullable', 'string', 'max:200'],
            'map_route' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Inhalt, falls mitgeschickt; null = Vorlage verwenden.
     */
    public function optionalContent(): ?string
    {
        $content = $this->input('content');

        return is_string($content) ? $content : null;
    }

    public function optionalString(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<TemplateAction>
     */
    public function templateActions(): array
    {
        return TemplateAction::listFrom($this->input('actions', []));
    }
}
