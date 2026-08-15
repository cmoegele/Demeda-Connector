<?php
namespace MosesConnector\Bridge;

/**
 * Ermittelt Modulnummern aus Moses-Stundenplan-Einträgen.
 */
final class MosesModuleResolver
{
    private MosesHttpClient $moses;

    private ?MosesLocalEidMap $local_eid_map;

    /** @var array<int, array<string, mixed>> */
    private array $vorlage_cache = [];

    public function __construct(MosesHttpClient $moses, ?MosesLocalEidMap $local_eid_map = null)
    {
        $this->moses = $moses;
        $this->local_eid_map = $local_eid_map;
    }

    /**
     * @param array<string, mixed> $item
     * @return string[]
     */
    public function resolveModuleNumbers(array $item): array
    {
        $numbers = [];

        foreach (['modulnummer', 'externalId', 'externalEid', 'lvNummer', 'lvnummer', 'eidFromImport'] as $field) {
            if (!isset($item[$field]) || !is_string($item[$field])) {
                continue;
            }

            $value = trim($item[$field]);
            if ($value === '') {
                continue;
            }

            foreach (ModuleNumber::lookupKeys($value) as $key) {
                if (ModuleNumber::isModuleNumber($key)) {
                    $numbers[] = $key;
                }
            }
        }

        $vorlage_id = (int) ($item['mplLvVorlageId'] ?? 0);
        if ($vorlage_id > 0) {
            $vorlage = $this->getLvVorlage($vorlage_id);
            foreach ($vorlage['mplPoModulList'] ?? [] as $modul) {
                if (!is_array($modul)) {
                    continue;
                }

                $keys = $this->local_eid_map
                    ? $this->local_eid_map->lookupKeysForModul($modul)
                    : [];

                if ($keys === []) {
                    $eid = trim((string) ($modul['eidFromImport'] ?? ''));
                    if ($eid === '') {
                        continue;
                    }
                    $keys = ModuleNumber::lookupKeys($eid);
                }

                foreach ($keys as $key) {
                    if (ModuleNumber::isModuleNumber($key)) {
                        $numbers[] = $key;
                    }
                }
            }
        }

        return array_values(array_unique($numbers));
    }

    /**
     * @return array<string, mixed>
     */
    private function getLvVorlage(int $vorlage_id): array
    {
        if (isset($this->vorlage_cache[$vorlage_id])) {
            return $this->vorlage_cache[$vorlage_id];
        }

        $payload = $this->moses->fetchLvVorlage($vorlage_id);
        $row = $payload['data'][0] ?? $payload;
        if (!is_array($row)) {
            $row = [];
        }

        $this->vorlage_cache[$vorlage_id] = $row;

        return $row;
    }
}
