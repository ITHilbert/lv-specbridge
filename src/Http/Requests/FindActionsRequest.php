<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Http\Requests;

use Illuminate\Validation\Validator;
use ITHilbert\SpecBridge\Domain\ActionId;

/**
 * GET /actions?ids=a,b,… – alle Aktions-IDs einer Seite auf einmal.
 */
final class FindActionsRequest extends SpecBridgeRequest
{
    public const MAX_IDS = 200;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'string', 'max:'.(self::MAX_IDS * 130)],
            'spec' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Bitte mindestens eine Aktions-ID angeben (ids=a,b).',
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $ids = $this->idList();
                if (count($ids) > self::MAX_IDS) {
                    $validator->errors()->add('ids', 'Höchstens '.self::MAX_IDS.' Aktions-IDs je Anfrage.');
                }
                foreach ($ids as $id) {
                    if (! ActionId::isValid($id)) {
                        $validator->errors()->add('ids', "Ungültige Aktions-ID „{$id}“.");
                        break;
                    }
                }
            },
        ];
    }

    /**
     * @return list<string>
     */
    public function idList(): array
    {
        $raw = $this->input('ids');
        if (! is_string($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map('trim', explode(',', $raw)),
            static fn (string $id): bool => $id !== '',
        )));
    }
}
