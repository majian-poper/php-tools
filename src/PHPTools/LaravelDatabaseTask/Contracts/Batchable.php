<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

interface Batchable
{
    public function getBatchOrder(): int;

    public function batchOrder(int $order): static;
}
