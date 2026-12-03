<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use ITHilbert\SpecBridge\Domain\Exceptions\ValidationFailedException;
use ITHilbert\SpecBridge\Domain\SpecPath;
use ITHilbert\SpecBridge\SpecBridgeConfig;

/**
 * Basis der API-Requests: Zugriffsschutz übernimmt die Middleware,
 * Validierungsfehler kommen im einheitlichen SpecBridge-Fehlerformat.
 */
abstract class SpecBridgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        /** @var array<string, list<string>> $errors */
        $errors = $validator->errors()->toArray();

        throw new ValidationFailedException($errors);
    }

    public function specPath(string $key = 'path'): SpecPath
    {
        return $this->container->make(SpecBridgeConfig::class)->specPath((string) $this->input($key));
    }

    public function specContent(): string
    {
        $content = $this->input('content', '');

        return is_string($content) ? $content : '';
    }
}
