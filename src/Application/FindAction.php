<?php

declare(strict_types=1);

namespace ITHilbert\SpecBridge\Application;

use ITHilbert\SpecBridge\Domain\ActionId;
use ITHilbert\SpecBridge\Domain\ActionLookup;
use ITHilbert\SpecBridge\Domain\Exceptions\ActionNotFoundException;
use ITHilbert\SpecBridge\Domain\SpecAction;
use ITHilbert\SpecBridge\Domain\SpecPath;

/**
 * Sucht eine Aktion projektweit. Bei mehreren Fundstellen gewinnt die Spec
 * der aktuellen Seite ($preferred), sonst die alphabetisch erste.
 */
final class FindAction
{
    public function __construct(private readonly ListSpecs $listSpecs) {}

    public function __invoke(ActionId $id, ?SpecPath $preferred = null): ActionLookup
    {
        $candidates = [];
        foreach (($this->listSpecs)() as $entry) {
            foreach ($entry['actions'] as $action) {
                if ($action->id === $id->value) {
                    $candidates[] = $action;
                }
            }
        }

        if ($candidates === []) {
            throw new ActionNotFoundException($id->value);
        }

        $chosen = $candidates[0];
        if ($preferred !== null) {
            foreach ($candidates as $candidate) {
                if ($candidate->path !== null && $candidate->path->equals($preferred)) {
                    $chosen = $candidate;
                    break;
                }
            }
        }

        return new ActionLookup($chosen, $candidates);
    }

    /**
     * @return array<string, list<SpecAction>> Aktions-ID => Fundstellen
     */
    public function index(): array
    {
        $index = [];
        foreach (($this->listSpecs)() as $entry) {
            foreach ($entry['actions'] as $action) {
                $index[$action->id][] = $action;
            }
        }
        ksort($index);

        return $index;
    }
}
