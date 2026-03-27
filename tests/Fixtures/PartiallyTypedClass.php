<?php

namespace App\Controllers;

class PartiallyTypedClass
{
    public function index()
    {
        return 'hello';
    }

    public function store($request): array
    {
        return [];
    }

    public function update(int $id, $data)
    {
        return true;
    }

    public function destroy(int $id): bool
    {
        return true;
    }
}
