<?php
namespace MosesConnector;

abstract class MosesType
{
    abstract protected static function getDefinition(): array;

    public static function createFromArray(array $array): MosesType
    {
        $definition = static::getDefinition();

        $object = new static();
        $object->setRawValue($array);
        foreach ($array as $key => $value) {
            if (!array_key_exists($key, $definition)) {
                continue;
            }

            if (is_array($definition[$key])) {
                if (!in_array($value, $definition[$key])) {
                    continue;
                }
            } elseif (class_exists($definition[$key])) {
                $value = call_user_func([$definition[$key], 'createFromArray'], $value);
            }

            $object->{$key} = $value;
        }
        return $object;
    }

    protected array $raw_value = [];

    public function setRawValue(array $value): void
    {
        $this->raw_value = $value;
    }

    public function getRawValue(): array
    {
        return $this->raw_value;
    }
}
