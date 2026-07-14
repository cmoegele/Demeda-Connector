<?php
namespace MosesConnector\Bridge;

use RuntimeException;

/**
 * Modulnummer (MED-0014, MED-0072_WLK1.4) → Digicampus course_id.
 */
final class ModuleCourseMap
{
    /**
     * @param array<string, string> $map normalized module number => course_id
     */
    public static function fromArray(array $map): self
    {
        $normalized = [];
        foreach ($map as $module => $course_id) {
            if (str_starts_with((string) $module, '_')) {
                continue;
            }
            foreach (ModuleNumber::lookupKeys((string) $module) as $key) {
                $normalized[$key] = (string) $course_id;
            }
        }

        return new self($normalized);
    }

    public static function fromJsonFile(string $path): self
    {
        if (!is_readable($path)) {
            throw new RuntimeException("Module-Map nicht lesbar: {$path}");
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Module-Map muss ein JSON-Objekt sein.');
        }

        return self::fromArray($decoded);
    }

    /** @var array<string, string> */
    private array $map;

    /** @param array<string, string> $map */
    private function __construct(array $map)
    {
        $this->map = $map;
    }

    public function resolve(string $module_reference): ?string
    {
        foreach (ModuleNumber::lookupKeys($module_reference) as $key) {
            if (isset($this->map[$key])) {
                return $this->map[$key];
            }
        }

        return null;
    }

    public function has(string $module_number): bool
    {
        return $this->resolve($module_number) !== null;
    }

    public function get(string $module_number): ?string
    {
        return $this->resolve($module_number);
    }

    /**
     * @return string[]
     */
    public function keys(): array
    {
        return array_keys($this->map);
    }
}
