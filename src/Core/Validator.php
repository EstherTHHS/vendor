<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Small rule-based validator.
 * Rules: required, string, numeric, integer, positive, min:N, max:N, maxlen:N
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed> $data
     * @param array<string, string|list<string>> $rules
     * @param array<string, string> $labels
     */
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
        private readonly array $labels = [],
    ) {
    }

    /** @return array<string, string> field => first error message */
    public static function make(array $data, array $rules, array $labels = []): array
    {
        $v = new self($data, $rules, $labels);
        $v->run();
        return $v->errors;
    }

    private function run(): void
    {
        foreach ($this->rules as $field => $rules) {
            $rules = is_string($rules) ? explode('|', $rules) : $rules;
            $value = $this->data[$field] ?? null;
            if (is_string($value)) {
                $value = trim($value);
            }
            $label = $this->labels[$field] ?? ucfirst(str_replace('_', ' ', $field));

            foreach ($rules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $message = $this->check($name, $param, $value, $label);
                if ($message !== null) {
                    $this->errors[$field] = $message;
                    break; // first error per field
                }
            }
        }
    }

    private function check(string $rule, ?string $param, mixed $value, string $label): ?string
    {
        $empty = $value === null || $value === '' || (is_array($value) && $value === []);
        if ($rule === 'required') {
            return $empty ? "$label is required." : null;
        }
        if ($empty) {
            return null; // other rules only apply to present values
        }

        return match ($rule) {
            'string'   => is_string($value) ? null : "$label must be text.",
            'numeric'  => is_numeric($value) ? null : "$label must be a number.",
            'integer'  => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
            'positive' => is_numeric($value) && (float) $value > 0 ? null : "$label must be greater than 0.",
            'min'      => is_numeric($value) && (float) $value >= (float) $param ? null : "$label must be at least $param.",
            'max'      => is_numeric($value) && (float) $value <= (float) $param ? null : "$label must not exceed $param.",
            'maxlen'   => mb_strlen((string) $value) <= (int) $param ? null : "$label must be at most $param characters.",
            'decimals' => preg_match('/^-?\d+(\.\d{1,' . (int) $param . '})?$/', (string) $value)
                ? null : "$label may have at most $param decimal places.",
            default    => null,
        };
    }
}
