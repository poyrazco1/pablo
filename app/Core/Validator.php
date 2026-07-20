<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Validator — Basit form doğrulama.
 * Kurallar: required, email, min:n, max:n, numeric, int, in:a,b,c, url, confirmed, same:field
 */
final class Validator
{
    private array $data;
    private array $errors = [];
    private array $labels;

    public function __construct(array $data, array $labels = [])
    {
        $this->data = $data;
        $this->labels = $labels;
    }

    public function validate(array $rules): bool
    {
        foreach ($rules as $field => $ruleset) {
            $rulesArr = is_array($ruleset) ? $ruleset : explode('|', $ruleset);
            $value = $this->data[$field] ?? null;

            foreach ($rulesArr as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
                $label = $this->labels[$field] ?? $field;

                switch ($name) {
                    case 'required':
                        if ($value === null || $value === '' || (is_array($value) && count($value) === 0)) {
                            $this->addError($field, "$label alanı zorunludur.");
                        }
                        break;
                    case 'email':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $this->addError($field, "$label geçerli bir e-posta adresi olmalıdır.");
                        }
                        break;
                    case 'min':
                        if ($value !== null && $value !== '' && mb_strlen((string)$value) < (int)$param) {
                            $this->addError($field, "$label en az $param karakter olmalıdır.");
                        }
                        break;
                    case 'max':
                        if ($value !== null && mb_strlen((string)$value) > (int)$param) {
                            $this->addError($field, "$label en fazla $param karakter olabilir.");
                        }
                        break;
                    case 'numeric':
                        if ($value !== null && $value !== '' && !is_numeric($value)) {
                            $this->addError($field, "$label sayısal olmalıdır.");
                        }
                        break;
                    case 'int':
                        if ($value !== null && $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false) {
                            $this->addError($field, "$label tam sayı olmalıdır.");
                        }
                        break;
                    case 'url':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
                            $this->addError($field, "$label geçerli bir URL olmalıdır.");
                        }
                        break;
                    case 'in':
                        $allowed = explode(',', (string)$param);
                        if ($value !== null && $value !== '' && !in_array((string)$value, $allowed, true)) {
                            $this->addError($field, "$label geçersiz bir değer içeriyor.");
                        }
                        break;
                    case 'confirmed':
                        if (($this->data[$field . '_confirmation'] ?? null) !== $value) {
                            $this->addError($field, "$label doğrulaması eşleşmiyor.");
                        }
                        break;
                    case 'same':
                        if (($this->data[$param] ?? null) !== $value) {
                            $this->addError($field, "$label alanı eşleşmiyor.");
                        }
                        break;
                }
            }
        }
        return empty($this->errors);
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field][] = $message;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstErrors(): array
    {
        $out = [];
        foreach ($this->errors as $field => $msgs) {
            $out[$field] = $msgs[0];
        }
        return $out;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }
}
