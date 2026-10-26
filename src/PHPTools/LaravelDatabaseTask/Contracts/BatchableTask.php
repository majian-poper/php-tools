<?php

namespace PHPTools\LaravelDatabaseTask\Contracts;

interface BatchableTask
{
    /**
     * @return iterable<InputInterface>
     */
    public function getBatchableInputs(InputInterface ...$inputs): iterable;

    public function mergeBatchableOutputs(OutputInterface ...$outputs): OutputInterface;
}
