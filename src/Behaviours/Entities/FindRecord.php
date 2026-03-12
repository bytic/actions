<?php

declare(strict_types=1);

namespace Bytic\Actions\Behaviours\Entities;

use Bytic\Actions\Behaviours\HasReturn\HasDefaultReturn;
use Nip\Records\AbstractModels\Record;

trait FindRecord
{
    use HasRepository;
    use HasSelectQuery;
    use HasDefaultReturn;
    use HasResultRecordTrait;

    public function fetch(): Record|null
    {
        $found = $this->findOne();
        return $found ?: $this->getDefaultReturn();
    }

    public function fetchAndUpdate($data = [])
    {
        $found = $this->findOne();
        if ($found) {
            $found->fill($this->orCreateData($data));
            return $found;
        }
        return $this->getDefaultReturn();
    }

    protected function findOne(): Record|false|null
    {
        $params = $this->findParams();
        return $this->getRepository()->findOneByParams($params);
    }

    /**
     * @param mixed $condition Boolean value or zero-argument callable that returns a truthy value.
     * @param array $data
     * @return $this
     */
    public function orCreateIf(mixed $condition, array $data = []): self
    {
        if (!$this->shouldOrCreate($condition)) {
            return $this;
        }

        return $this->orCreate($data);
    }

    protected function shouldOrCreate(mixed $condition): bool
    {
        if (is_callable($condition)) {
            $condition = $this->evaluateOrCreateCondition($condition);
        }

        return (bool) $condition;
    }

    protected function evaluateOrCreateCondition(callable $condition): mixed
    {
        $reflection = new \ReflectionFunction(\Closure::fromCallable($condition));
        if ($reflection->getNumberOfRequiredParameters() > 0) {
            throw new \InvalidArgumentException('orCreateIf callable condition must not require arguments.');
        }

        return $condition();
    }

    /**
     * @param array $data
     * @return $this
     */
    public function orCreate(array $data = []): self
    {
        $data = $this->orCreateData($data);
        $this->orReturn(function () use ($data) {
            return $this->createRecord($data);
        });

        return $this;
    }

    protected function orCreateData($data)
    {
        return $data;
    }


    protected function createRecord($data): Record
    {
        $contact = $this->generateNewRecord($data);
        $contact->saveRecord();
        return $contact;
    }
}