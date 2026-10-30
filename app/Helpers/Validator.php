<?php
/**
 * StudioHub Form Validator Helper
 */

namespace App\Helpers;

class Validator {
    private array $errors = [];

    public function required(string $field, mixed $value, string $label = ''): self {
        $name = $label ?: ucfirst($field);
        if (empty(trim((string)$value))) {
            $this->errors[$field] = "{$name} is required.";
        }
        return $this;
    }

    public function email(string $field, mixed $value): self {
        $email = trim((string)$value);
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "Please enter a valid email address.";
        }
        return $this;
    }

    public function minLen(string $field, mixed $value, int $min): self {
        if (!empty($value) && strlen((string)$value) < $min) {
            $this->errors[$field] = "Must be at least {$min} characters.";
        }
        return $this;
    }

    public function match(string $field, mixed $value, mixed $targetValue, string $targetLabel = 'Password'): self {
        if ($value !== $targetValue) {
            $this->errors[$field] = "Field does not match {$targetLabel}.";
        }
        return $this;
    }

    public function numeric(string $field, mixed $value): self {
        if (!empty($value) && !is_numeric($value)) {
            $this->errors[$field] = "Must be a valid number.";
        }
        return $this;
    }

    public function passes(): bool {
        return empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }

    public function getFirstError(): ?string {
        return reset($this->errors) ?: null;
    }
}
