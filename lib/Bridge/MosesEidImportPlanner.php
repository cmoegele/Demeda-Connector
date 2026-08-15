<?php
namespace MosesConnector\Bridge;

/**
 * Vergleicht CSV-Zuordnung mit Moses mplmodul/mplsubmodul und plant EID-Updates.
 */
final class MosesEidImportPlanner
{
    /**
     * @param list<array<string, mixed>> $modules
     * @param list<array<string, mixed>> $submodules
     * @param list<array<string, string|null>> $csv_rows
     * @return array{
     *   updates: list<array<string, mixed>>,
     *   skipped: list<array<string, mixed>>,
     *   unmatched: list<array<string, mixed>>
     * }
     */
    public function plan(array $modules, array $submodules, array $csv_rows, bool $trust_csv_ids = false): array
    {
        $module_by_id = [];
        foreach ($modules as $module) {
            $module_by_id[(int) $module['id']] = $module;
        }

        $submodule_by_id = [];
        foreach ($submodules as $submodule) {
            $submodule_by_id[(int) $submodule['id']] = $submodule;
        }

        $updates = [];
        $skipped = [];
        $unmatched = [];

        foreach ($csv_rows as $row) {
            $target_eid = $row['eid'] ?? null;
            if ($target_eid === null) {
                continue;
            }

            $type = $row['Type'] ?? '';
            if ($type === 'Module') {
                $this->planModule(
                    $row,
                    $modules,
                    $module_by_id,
                    $trust_csv_ids,
                    $target_eid,
                    $updates,
                    $skipped,
                    $unmatched
                );
                continue;
            }

            if ($type === 'Submodule') {
                $this->planSubmodule(
                    $row,
                    $submodules,
                    $submodule_by_id,
                    $module_by_id,
                    $trust_csv_ids,
                    $target_eid,
                    $updates,
                    $skipped,
                    $unmatched
                );
            }
        }

        return [
            'updates'   => $this->dedupeUpdates($updates),
            'skipped'   => $skipped,
            'unmatched' => $unmatched,
        ];
    }

    /**
     * @param list<array<string, mixed>> $updates
     * @return list<array<string, mixed>>
     */
    private function dedupeUpdates(array $updates): array
    {
        $by_key = [];
        foreach ($updates as $update) {
            $key = $update['entity'] . ':' . $update['id'];
            $by_key[$key] = $update;
        }

        return array_values($by_key);
    }

    /**
     * @param list<array<string, mixed>> $modules
     * @param array<int, array<string, mixed>> $module_by_id
     * @param list<array<string, mixed>> $updates
     * @param list<array<string, mixed>> $skipped
     * @param list<array<string, mixed>> $unmatched
     */
    private function planModule(
        array $row,
        array $modules,
        array $module_by_id,
        bool $trust_csv_ids,
        string $target_eid,
        array &$updates,
        array &$skipped,
        array &$unmatched
    ): void {
        $entity = null;

        if ($trust_csv_ids && isset($row['moduleid'])) {
            $entity = $module_by_id[(int) $row['moduleid']] ?? null;
        }

        if ($entity === null) {
            $entity = $this->matchNamed($modules, $row['kurzname'] ?? '', $row['name'] ?? '');
        }

        if ($entity === null) {
            $unmatched[] = [
                'type'       => 'module',
                'kurzname'   => $row['kurzname'] ?? '',
                'name'       => $row['name'] ?? '',
                'target_eid' => $target_eid,
            ];
            return;
        }

        $current = trim((string) ($entity['eidFromImport'] ?? ''));
        if ($this->eidsEqual($current, $target_eid)) {
            $skipped[] = [
                'type' => 'module',
                'id'   => (int) $entity['id'],
                'kurzname' => $entity['kurzname'] ?? '',
                'eid'  => $current,
            ];
            return;
        }

        $updates[] = [
            'entity'       => 'mpl_modul',
            'id'           => (int) $entity['id'],
            'name'         => (string) ($entity['name'] ?? $row['name'] ?? ''),
            'kurzname'     => (string) ($entity['kurzname'] ?? $row['kurzname'] ?? ''),
            'current_eid'  => $current,
            'target_eid'   => $target_eid,
        ];
    }

    /**
     * @param list<array<string, mixed>> $submodules
     * @param array<int, array<string, mixed>> $submodule_by_id
     * @param array<int, array<string, mixed>> $module_by_id
     * @param list<array<string, mixed>> $updates
     * @param list<array<string, mixed>> $skipped
     * @param list<array<string, mixed>> $unmatched
     */
    private function planSubmodule(
        array $row,
        array $submodules,
        array $submodule_by_id,
        array $module_by_id,
        bool $trust_csv_ids,
        string $target_eid,
        array &$updates,
        array &$skipped,
        array &$unmatched
    ): void {
        $entity = null;

        if ($trust_csv_ids && isset($row['submoduleid'])) {
            $entity = $submodule_by_id[(int) $row['submoduleid']] ?? null;
        }

        if ($entity === null) {
            $entity = $this->matchSubmodule($submodules, $module_by_id, $row, $target_eid);
        }

        if ($entity === null) {
            $unmatched[] = [
                'type'       => 'submodule',
                'kurzname'   => $row['kurzname'] ?? '',
                'name'       => $row['name'] ?? '',
                'target_eid' => $target_eid,
            ];
            return;
        }

        $current = trim((string) ($entity['eidFromImport'] ?? ''));
        if ($this->eidsEqual($current, $target_eid)) {
            $skipped[] = [
                'type' => 'submodule',
                'id'   => (int) $entity['id'],
                'kurzname' => $entity['kurzname'] ?? '',
                'eid'  => $current,
            ];
            return;
        }

        $parent_id = (int) ($entity['mplModul']['id'] ?? 0);
        if ($parent_id <= 0) {
            $unmatched[] = [
                'type'       => 'submodule',
                'kurzname'   => $row['kurzname'] ?? '',
                'name'       => $row['name'] ?? '',
                'target_eid' => $target_eid,
                'reason'     => 'Parent-Modul fehlt',
            ];
            return;
        }

        $updates[] = [
            'entity'       => 'mpl_submodul',
            'id'           => (int) $entity['id'],
            'mplModulId'   => $parent_id,
            'name'         => (string) ($entity['name'] ?? $row['name'] ?? ''),
            'kurzname'     => (string) ($entity['kurzname'] ?? $row['kurzname'] ?? ''),
            'current_eid'  => $current,
            'target_eid'   => $target_eid,
        ];
    }

    /**
     * @param list<array<string, mixed>> $entities
     * @return array<string, mixed>|null
     */
    private function matchNamed(array $entities, ?string $kurzname, ?string $name): ?array
    {
        $kurz_key = $this->normalizeKey($kurzname);
        $name_key = $this->normalizeKey($name);

        $by_kurz = [];
        $by_name = [];
        foreach ($entities as $entity) {
            $by_kurz[$this->normalizeKey($entity['kurzname'] ?? '')][] = $entity;
            $by_name[$this->normalizeKey($entity['name'] ?? '')][] = $entity;
        }

        if ($kurz_key !== '' && $name_key !== '') {
            foreach ($by_kurz[$kurz_key] ?? [] as $candidate) {
                if ($this->normalizeKey($candidate['name'] ?? '') === $name_key) {
                    return $candidate;
                }
            }
        }

        if ($kurz_key !== '') {
            $matches = $by_kurz[$kurz_key] ?? [];
            if (count($matches) === 1) {
                return $matches[0];
            }
        }

        if ($name_key !== '') {
            $matches = $by_name[$name_key] ?? [];
            if (count($matches) === 1) {
                return $matches[0];
            }
        }

        return null;
    }

    /**
     * Submodul-Zuordnung über Parent-Modul (EID-Präfix) + Kurzname/Name.
     *
     * @param list<array<string, mixed>> $submodules
     * @param array<int, array<string, mixed>> $module_by_id
     * @param array<string, string|null> $row
     * @return array<string, mixed>|null
     */
    private function matchSubmodule(
        array $submodules,
        array $module_by_id,
        array $row,
        string $target_eid
    ): ?array {
        $parent = $this->findParentModuleForEid($module_by_id, $target_eid);
        $kurz_key = $this->normalizeKey($row['kurzname'] ?? '');
        $name_key = $this->normalizeKey($row['name'] ?? '');

        $candidates = [];
        foreach ($submodules as $submodule) {
            $parent_id = (int) ($submodule['mplModul']['id'] ?? 0);
            if ($parent !== null && $parent_id !== (int) $parent['id']) {
                continue;
            }

            $sub_kurz = $this->normalizeKey($submodule['kurzname'] ?? '');
            $sub_name = $this->normalizeKey($submodule['name'] ?? '');

            if ($kurz_key !== '' && ($sub_kurz === $kurz_key || str_ends_with($sub_kurz, $kurz_key))) {
                $candidates[] = $submodule;
                continue;
            }

            if ($name_key !== '' && ($sub_name === $name_key || str_contains($sub_name, $name_key))) {
                $candidates[] = $submodule;
            }
        }

        if (count($candidates) === 1) {
            return $candidates[0];
        }

        if (count($candidates) > 1 && $name_key !== '') {
            foreach ($candidates as $candidate) {
                if ($this->normalizeKey($candidate['name'] ?? '') === $name_key) {
                    return $candidate;
                }
            }
        }

        return count($candidates) === 1 ? $candidates[0] : null;
    }

    /**
     * @param array<int, array<string, mixed>> $module_by_id
     * @return array<string, mixed>|null
     */
    private function findParentModuleForEid(array $module_by_id, string $target_eid): ?array
    {
        if (!str_contains($target_eid, '_')) {
            return null;
        }

        $parts = explode('_', $target_eid);
        while (count($parts) > 1) {
            array_pop($parts);
            $parent_eid = implode('_', $parts);
            foreach ($module_by_id as $module) {
                $current = trim((string) ($module['eidFromImport'] ?? ''));
                if ($current === $parent_eid) {
                    return $module;
                }
                foreach (ModuleNumber::lookupKeys($current) as $key) {
                    if ($key === $parent_eid) {
                        return $module;
                    }
                }
            }
        }

        return null;
    }

    private function normalizeKey(?string $value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower($value, 'UTF-8');
    }

    private function eidsEqual(string $current, string $target): bool
    {
        if ($current === $target) {
            return true;
        }

        $current_keys = ModuleNumber::lookupKeys($current);
        $target_keys = ModuleNumber::lookupKeys($target);

        return $current_keys === $target_keys;
    }
}
