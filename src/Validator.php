<?php

declare(strict_types=1);

namespace Micro;

/**
 * Rule strings such as 'required|min:3|max:120|email'.
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data, private array $rules)
    {
    }

    public static function make(array $data, array $rules): self
    {
        $v = new self($data, $rules);
        $v->run();
        return $v;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $value = $this->data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = $this->check($field, $name, $value, $arg);
                if ($error !== null) {
                    $this->errors[$field][] = $error;
                    break;
                }
            }
        }
    }

    private function check(string $field, string $rule, mixed $value, ?string $arg): ?string
    {
        $label = ucfirst(str_replace('_', ' ', $field));
        $empty = $value === null || $value === '';
        if ($rule !== 'required' && $empty) {
            return null;
        }
        return match ($rule) {
            'required' => $empty ? "$label is required." : null,
            'min' => mb_strlen((string) $value) < (int) $arg ? "$label must be at least $arg characters." : null,
            'max' => mb_strlen((string) $value) > (int) $arg ? "$label must not exceed $arg characters." : null,
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid email address.",
            'numeric' => is_numeric($value) ? null : "$label must be a number.",
            'in' => in_array((string) $value, explode(',', (string) $arg), true) ? null : "$label is not a valid option.",
            'phone_ng' => preg_match('/^(\+?234|0)[789][01]\d{8}$/', preg_replace('/[\s-]/', '', (string) $value))
                ? null : "$label must be a valid Nigerian phone number.",
            default => throw new \InvalidArgumentException("Unknown rule: $rule"),
        };
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validated(): array
    {
        $out = [];
        foreach (array_keys($this->rules) as $field) {
            if (array_key_exists($field, $this->data)) {
                $out[$field] = is_string($this->data[$field]) ? trim($this->data[$field]) : $this->data[$field];
            }
        }
        return $out;
    }
}
