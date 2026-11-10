<?php

declare(strict_types=1);

namespace Gira\Core;

/**
 * Compact rule-based validation.
 *
 * Validator::check($data, ['email' => 'required|email|max:255', ...])
 * returns a map of field => message. Rules: required, email, url, min:n,
 * max:n, int, numeric, in:a,b,c, date, bool, array, confirmed:field, regex.
 */
final class Validator
{
    /** @param array<string,mixed> $data @param array<string,string> $rules */
    public static function check(array $data, array $rules): array
    {
        $errors = [];
        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $label = self::label($field);
            $isEmpty = $value === null || (is_string($value) && trim($value) === '') || (is_array($value) && $value === []);

            foreach (explode('|', $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);

                if ($name === 'required') {
                    if ($isEmpty) {
                        $errors[$field] = "$label is required.";
                    }
                    if ($errors[$field] ?? false) {
                        break;
                    }
                    continue;
                }
                if ($isEmpty) {
                    continue;
                }

                switch ($name) {
                    case 'email':
                        if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "$label must be a valid email address.";
                        }
                        break;
                    case 'url':
                        if (!filter_var((string) $value, FILTER_VALIDATE_URL)) {
                            $errors[$field] = "$label must be a valid URL.";
                        }
                        break;
                    case 'min':
                        if (mb_strlen(is_array($value) ? (string) count($value) : (string) $value) < (int) $arg) {
                            $errors[$field] = "$label must be at least $arg characters.";
                        }
                        break;
                    case 'max':
                        if (mb_strlen(is_array($value) ? (string) count($value) : (string) $value) > (int) $arg) {
                            $errors[$field] = "$label must not exceed $arg characters.";
                        }
                        break;
                    case 'int':
                        if (!is_numeric($value) || (string) (int) $value !== trim((string) $value)) {
                            $errors[$field] = "$label must be a whole number.";
                        }
                        break;
                    case 'numeric':
                        if (!is_numeric($value)) {
                            $errors[$field] = "$label must be a number.";
                        }
                        break;
                    case 'in':
                        $allowed = explode(',', (string) $arg);
                        if (!in_array((string) $value, $allowed, true)) {
                            $errors[$field] = "$label has an unsupported value.";
                        }
                        break;
                    case 'date':
                        if (strtotime((string) $value) === false) {
                            $errors[$field] = "$label must be a valid date.";
                        }
                        break;
                    case 'bool':
                        if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                            $errors[$field] = "$label must be true or false.";
                        }
                        break;
                    case 'array':
                        if (!is_array($value)) {
                            $errors[$field] = "$label must be a list.";
                        }
                        break;
                    case 'confirmed':
                        if (($data[$arg ?? $field . '_confirmation'] ?? null) !== $value) {
                            $errors[$field] = "$label confirmation does not match.";
                        }
                        break;
                }
            }
        }
        return $errors;
    }

    /** @param array<string,string> $errors */
    public static function abortIfInvalid(array $errors): void
    {
        if ($errors !== []) {
            Response::error('Please correct the highlighted fields.', 422, $errors);
        }
    }

    private static function label(string $field): string
    {
        return ucfirst(str_replace(['_', '-'], ' ', $field));
    }
}
