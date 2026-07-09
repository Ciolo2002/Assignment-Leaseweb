<?php

namespace App\Import;

interface ServerImporterInterface
{
    public function import(string $path): ImportResult;
}
