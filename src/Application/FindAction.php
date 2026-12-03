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
     * Mehrere IDs auf einmal (alle Aktionen einer Seite): je ID die Fundstelle
     * nach denselben Regeln wie __invoke, oder null.
     *
     * @param  list<string>  $ids
     * @return array<string, ?SpecAction>
     */
    public function many(array $ids, ?SpecPath $preferred = null): array
    {
        $index = $this->index();
        $result = [];
        foreach ($ids as $id) {
            $candidates = $index[$id] ?? [];
            $chosen = $candidates[0] ?? null;
            foreach ($candidates as $candidate) {
                if ($preferred !== null && $candidate->path !== null && $candidate->path->equals($preferred)) {
                    $chosen = $candidate;
                    break;
                }
            }
            $result[$id] = $chosen;
        }

        return $result;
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
