<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\SpecBridgeConfig;

final class FindActionRequest extends SpecBridgeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'spec' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Spec der aktuellen Seite; ungültige Angaben werden ignoriert (nur Präferenz).
     */
    public function preferredSpec(): ?SpecPath
    {
        $spec = $this->input('spec');
        if (! is_string($spec) || $spec === '') {
            return null;
        }

        return SpecPath::isValid($spec, $this->container->make(SpecBridgeConfig::class)->extensions())
            ? $this->specPath('spec')
            : null;
    }
}
