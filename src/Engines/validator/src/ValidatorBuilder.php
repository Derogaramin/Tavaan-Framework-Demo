<?php

declare(strict_types=1);

namespace Tavaan\Engines\Validator;

use Tavaan\Engines\ErrorBag\ErrorBagEngine;

/**
 * مولد روان اعتبارسنجی — ValidatorBuilder (موتور ۱۱۷).
 *
 * Validator::make($data) → ValidatorBuilder با زنجیرهٔ
 *   ->rules([...])->messages([...])->validate(): ErrorBagEngine
 * ارزیابی تنبل در validate().
 */
final class ValidatorBuilder
{
    /** @var array<string, mixed> */
    private array $data;
    /** @var array<string, list<string>> */
    private array $rules = [];
    /** @var array<string, string> */
    private array $messages = [];

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private readonly ValidatorEngine $validator,
        array $data,
    ) {
        $this->data = $data;
    }

    /**
     * @param array<string, list<string>> $rules
     */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /**
     * @param array<string, string> $messages
     */
    public function messages(array $messages): self
    {
        $this->messages = $messages;

        return $this;
    }

    public function validate(): ErrorBagEngine
    {
        return $this->validator->validate($this->data, $this->rules);
    }
}
