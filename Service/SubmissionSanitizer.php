<?php

declare(strict_types=1);

namespace CustomContact\Service;

/**
 * The pure rules applied to what a visitor posts on a custom contact form: no database, no request.
 */
final readonly class SubmissionSanitizer
{
    /** A bot fills every input it finds: a real visitor never sees this one, so a value in it means a bot. */
    public const HONEYPOT_FIELD = '_customer_email';

    /**
     * @param array<string, mixed> $postedFields
     */
    public function isBot(array $postedFields): bool
    {
        return !empty($postedFields[self::HONEYPOT_FIELD]);
    }

    /**
     * The fields as the mail lists them, under the labels of the form and on one line each. What the form does not
     * declare is kept, with the underscores of its name shown as spaces. The honeypot is not a field of the form.
     *
     * @param array<array-key, mixed>    $postedFields
     * @param list<array<string, mixed>> $fields       the configuration of the form
     *
     * @return array<string, string>
     */
    public function serialise(array $postedFields, array $fields = []): array
    {
        unset($postedFields[self::HONEYPOT_FIELD]);
        $serialised = [];

        foreach ($fields as $field) {
            $key = $this->key($field);
            $name = $this->postedName($key, $postedFields);

            if (null !== $name) {
                $serialised[$key] = $this->line($postedFields[$name]);
                unset($postedFields[$name]);
            }
        }

        foreach ($postedFields as $name => $value) {
            $serialised[str_replace('_', ' ', (string) $name)] = $this->line($value);
        }

        return $serialised;
    }

    /**
     * @param array<string, mixed>    $field
     * @param array<array-key, mixed> $postedFields
     *
     * @return list<string> what the visitor typed or picked in this field
     */
    public function values(array $field, array $postedFields): array
    {
        $name = $this->postedName($this->key($field), $postedFields);

        return null === $name ? [] : $this->leaves($postedFields[$name]);
    }

    /**
     * @param list<array<string, mixed>> $fields
     * @param array<array-key, mixed>    $postedFields
     * @param array<array-key, mixed>    $files
     *
     * @return list<string> the labels of the required fields left empty
     */
    public function missing(array $fields, array $postedFields, array $files): array
    {
        $missing = [];

        foreach ($fields as $field) {
            if (!($field['required'] ?? false) || !$this->canBeFilled($field)) {
                continue;
            }

            $key = $this->key($field);
            $bag = 'file' === ($field['type'] ?? null) ? $files : $postedFields;
            $name = $this->postedName($key, $bag);
            $values = null === $name ? [] : [$bag[$name]];
            $filled = false;

            array_walk_recursive($values, static function (mixed $value) use (&$filled): void {
                $filled = $filled || \is_object($value) || '' !== trim((string) $value);
            });

            if (!$filled) {
                $missing[] = (string) ($field['label'] ?? $key);
            }
        }

        return $missing;
    }

    /**
     * Without a name, or without a choice to pick, the page offers nothing to fill in.
     *
     * @param array<string, mixed> $field
     */
    private function canBeFilled(array $field): bool
    {
        $choices = match ($field['type'] ?? null) {
            'checkbox' => 'Labels cases a cocher',
            'radio' => 'Labels boutons radio',
            'select' => 'Options select',
            'select-contact' => 'Liste email contact',
            default => null,
        };

        return '' !== $this->key($field) && (null === $choices || [] !== ($field[$choices] ?? []));
    }

    /** @param array<string, mixed> $field */
    private function key(array $field): string
    {
        return trim((string) ($field['name'] ?? $field['label'] ?? ''));
    }

    /**
     * PHP turns the spaces and dots of a posted name into underscores, the browser encodes its quotes and line
     * breaks, and the template swaps the brackets, which would make an array of it.
     *
     * @param array<array-key, mixed> $posted
     */
    private function postedName(string $key, array $posted): ?string
    {
        foreach ([strtr($key, ['[' => '(', ']' => ')', ' ' => '_', '.' => '_', '"' => '%22', "\r" => '%0D', "\n" => '%0A']), $key] as $name) {
            if (\array_key_exists($name, $posted)) {
                return $name;
            }
        }

        return null;
    }

    private function line(mixed $value): string
    {
        return implode(', ', $this->leaves($value));
    }

    /** @return list<string> */
    private function leaves(mixed $value): array
    {
        $values = [$value];
        $leaves = [];

        array_walk_recursive($values, static function (mixed $leaf) use (&$leaves): void {
            $leaves[] = (string) $leaf;
        });

        return $leaves;
    }
}
