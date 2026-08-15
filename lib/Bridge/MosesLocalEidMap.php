<?php
namespace MosesConnector\Bridge;

/**
 * Lokale EID-Zuordnung aus UNIA-CSV — Umgehung bis MathPlan EIDs in Moses importiert hat.
 *
 * Mappt Moses-Modul-IDs (Test-DB) über Kurzname/Name auf kanonische EIDs aus der CSV.
 */
final class MosesLocalEidMap
{
    /** @var array<int, string> moses module id => canonical eid */
    private array $by_moses_id = [];

    /** @var array<int, string> moses submodule id => canonical eid */
    private array $by_submodule_id = [];

    public static function fromCsvFile(string $path, MosesHttpClient $moses): self
    {
        $csv_rows = MosesEidCsv::read($path);
        $modules = $moses->fetchAllModules();
        $submodules = $moses->fetchAllSubmodules();

        return new self($csv_rows, $modules, $submodules);
    }

    /**
     * @param list<array<string, string|null>> $csv_rows
     * @param list<array<string, mixed>> $modules
     * @param list<array<string, mixed>> $submodules
     */
    private function __construct(array $csv_rows, array $modules, array $submodules)
    {
        $planner = new MosesEidImportPlanner();
        $module_plan = $planner->plan($modules, $submodules, $csv_rows, false);

        foreach ($module_plan['skipped'] as $row) {
            if (($row['type'] ?? '') !== 'module' || empty($row['eid'])) {
                continue;
            }
            $this->by_moses_id[(int) $row['id']] = (string) $row['eid'];
        }

        foreach ($module_plan['updates'] as $update) {
            if (($update['entity'] ?? '') !== 'mpl_modul') {
                continue;
            }
            $this->by_moses_id[(int) $update['id']] = (string) $update['target_eid'];
        }

        foreach ($module_plan['skipped'] as $row) {
            if (($row['type'] ?? '') !== 'submodule' || empty($row['eid'])) {
                continue;
            }
            $this->by_submodule_id[(int) $row['id']] = (string) $row['eid'];
        }

        foreach ($module_plan['updates'] as $update) {
            if (($update['entity'] ?? '') !== 'mpl_submodul') {
                continue;
            }
            $this->by_submodule_id[(int) $update['id']] = (string) $update['target_eid'];
        }
    }

    /**
     * @param array<string, mixed> $modul_row mplPoModulList-Eintrag oder mplmodul
     * @return string[]
     */
    public function lookupKeysForModul(array $modul_row): array
    {
        $id = (int) ($modul_row['id'] ?? 0);
        $eid = $id > 0 ? ($this->by_moses_id[$id] ?? null) : null;
        if ($eid === null) {
            $eid = trim((string) ($modul_row['eidFromImport'] ?? ''));
        }

        if ($eid === '') {
            return [];
        }

        return ModuleNumber::lookupKeys($eid);
    }

    public function moduleCount(): int
    {
        return count($this->by_moses_id);
    }

    public function submoduleCount(): int
    {
        return count($this->by_submodule_id);
    }
}
