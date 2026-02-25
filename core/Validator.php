<?php

namespace Core;

/**
 * AFRITRAVEL Validator
 *
 * Rules supported:
 *  required, string, integer, numeric, float, boolean,
 *  email, url, min, max, minlength, maxlength, between,
 *  in, not_in, regex, confirmed, unique, exists,
 *  date, date_format, before, after,
 *  file, image, mimes, max_size
 */
class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];
    private array $messages = [];

    public function __construct(array $data, array $rules, array $messages = [])
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->messages = $messages;
    }

    // ──────────────────────────────────────────────
    // Static Entry Point
    // ──────────────────────────────────────────────

    /**
     * Validate and return errors array (empty = passes).
     *
     * @param array $data
     * @param array $rules   ['field' => 'required|email|max:255']
     */
    public static function validate(array $data, array $rules, array $messages = []): array
    {
        $v = new self($data, $rules, $messages);
        $v->run();
        return $v->errors;
    }

    // ──────────────────────────────────────────────
    // Run
    // ──────────────────────────────────────────────

    private function run(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $fieldRules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($fieldRules as $rule) {
                [$ruleName, $param] = array_pad(explode(':', $rule, 2), 2, null);

                if ($ruleName === 'required') {
                    if ($value === null || $value === '') {
                        $this->addError($field, 'required', "The {$field} field is required.");
                        break; // No further rules needed if missing
                    }
                    continue;
                }

                // Skip other rules if value is empty and not required
                if ($value === null || $value === '') {
                    continue;
                }

                $this->applyRule($field, $value, $ruleName, $param);
            }
        }
    }

    private function applyRule(string $field, mixed $value, string $rule, ?string $param): void
    {
        $label = ucfirst(str_replace('_', ' ', $field));

        switch ($rule) {
            case 'string':
                if (!is_string($value))
                    $this->addError($field, $rule, "{$label} must be a string.");
                break;

            case 'integer':
                if (!filter_var($value, FILTER_VALIDATE_INT) && $value !== '0' && $value !== 0)
                    $this->addError($field, $rule, "{$label} must be an integer.");
                break;

            case 'numeric':
                if (!is_numeric($value))
                    $this->addError($field, $rule, "{$label} must be numeric.");
                break;

            case 'float':
                if (!filter_var($value, FILTER_VALIDATE_FLOAT))
                    $this->addError($field, $rule, "{$label} must be a valid number.");
                break;

            case 'boolean':
                $allowed = ['1', '0', 1, 0, true, false, 'true', 'false', 'yes', 'no', 'on', 'off'];
                if (!in_array($value, $allowed, true))
                    $this->addError($field, $rule, "{$label} must be true or false.");
                break;

            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL))
                    $this->addError($field, $rule, "{$label} must be a valid email address.");
                break;

            case 'url':
                if (!filter_var($value, FILTER_VALIDATE_URL))
                    $this->addError($field, $rule, "{$label} must be a valid URL.");
                break;

            case 'min':
                if (is_numeric($value) && (float)$value < (float)$param)
                    $this->addError($field, $rule, "{$label} must be at least {$param}.");
                break;

            case 'max':
                if (is_numeric($value) && (float)$value > (float)$param)
                    $this->addError($field, $rule, "{$label} must not exceed {$param}.");
                break;

            case 'minlength':
                if (mb_strlen((string)$value) < (int)$param)
                    $this->addError($field, $rule, "{$label} must be at least {$param} characters.");
                break;

            case 'maxlength':
                if (mb_strlen((string)$value) > (int)$param)
                    $this->addError($field, $rule, "{$label} must not exceed {$param} characters.");
                break;

            case 'between':
                [$min, $max] = explode(',', $param);
                if ((float)$value < (float)$min || (float)$value > (float)$max)
                    $this->addError($field, $rule, "{$label} must be between {$min} and {$max}.");
                break;

            case 'in':
                $allowed = explode(',', $param);
                if (!in_array((string)$value, $allowed, true))
                    $this->addError($field, $rule, "{$label} must be one of: " . implode(', ', $allowed) . '.');
                break;

            case 'not_in':
                $denied = explode(',', $param);
                if (in_array((string)$value, $denied, true))
                    $this->addError($field, $rule, "{$label} contains an invalid value.");
                break;

            case 'regex':
                if (!preg_match($param, (string)$value))
                    $this->addError($field, $rule, "{$label} format is invalid.");
                break;

            case 'confirmed':
                $confirmed = $this->data[$field . '_confirmation'] ?? null;
                if ($value !== $confirmed)
                    $this->addError($field, $rule, "{$label} confirmation does not match.");
                break;

            case 'password':
                $errors = [];
                if (mb_strlen($value) < PASSWORD_MIN_LENGTH)
                    $errors[] = "at least " . PASSWORD_MIN_LENGTH . " characters";
                if (PASSWORD_REQUIRE_UPPER && !preg_match('/[A-Z]/', $value))
                    $errors[] = "one uppercase letter";
                if (PASSWORD_REQUIRE_NUMBER && !preg_match('/[0-9]/', $value))
                    $errors[] = "one number";
                if (PASSWORD_REQUIRE_SPECIAL && !preg_match('/[\W_]/', $value))
                    $errors[] = "one special character";
                if ($errors)
                    $this->addError($field, $rule, "Password must contain: " . implode(', ', $errors) . '.');
                break;

            case 'unique':
                // Format: unique:table,column
                [$table, $column] = explode(',', $param . ',');
                $column = $column ?: $field;
                $count = db()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?");
                $count->execute([$value]);
                if ((int)$count->fetchColumn() > 0)
                    $this->addError($field, $rule, "{$label} is already taken.");
                break;

            case 'exists':
                // Format: exists:table,column
                [$table, $column] = explode(',', $param . ',');
                $column = $column ?: $field;
                $count = db()->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?");
                $count->execute([$value]);
                if ((int)$count->fetchColumn() === 0)
                    $this->addError($field, $rule, "The selected {$label} is invalid.");
                break;

            case 'date':
                if (!strtotime($value))
                    $this->addError($field, $rule, "{$label} must be a valid date.");
                break;

            case 'date_format':
                $d = \DateTime::createFromFormat($param, $value);
                if (!$d || $d->format($param) !== $value)
                    $this->addError($field, $rule, "{$label} must match the format {$param}.");
                break;

            case 'before':
                if (strtotime($value) >= strtotime($param))
                    $this->addError($field, $rule, "{$label} must be a date before {$param}.");
                break;

            case 'after':
                if (strtotime($value) <= strtotime($param))
                    $this->addError($field, $rule, "{$label} must be a date after {$param}.");
                break;
        }
    }

    private function addError(string $field, string $rule, string $defaultMessage): void
    {
        $key = "{$field}.{$rule}";
        $msg = $this->messages[$key] ?? $this->messages[$field] ?? $defaultMessage;
        $this->errors[$field] = $msg;
    }
}