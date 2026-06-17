<?php
namespace MosesConnector;

abstract class Type
{
    abstract public function __invoke(): array;
}
