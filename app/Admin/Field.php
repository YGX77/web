<?php

namespace App\Admin;

use Closure;

/**
 * Declarative form field used by admin resources.
 *
 * Types: text, email, password, url, textarea, editor, number, select, checkbox,
 * date, datetime, image (public upload), file (private upload), many (belongsToMany
 * checkbox list), checklist (JSON array of keys), heading (visual separator).
 */
class Field
{
    public string $type = 'text';

    public array|string $rules = [];

    public array|Closure $options = [];

    public ?string $help = null;

    public mixed $default = null;

    public ?string $relation = null;

    public ?string $directory = null;

    public bool $onlyOnCreate = false;

    public bool $fullWidth = false;

    public ?string $placeholder = null;

    public function __construct(public string $name, public string $label) {}

    public static function make(string $type, string $name, string $label): static
    {
        $field = new static($name, $label);
        $field->type = $type;
        if (in_array($type, ['textarea', 'editor', 'many', 'checklist', 'heading'], true)) {
            $field->fullWidth = true;
        }

        return $field;
    }

    public static function __callStatic(string $type, array $args): static
    {
        return static::make($type, ...$args);
    }

    public function rules(array|string $rules): static
    {
        $this->rules = $rules;

        return $this;
    }

    public function options(array|Closure $options): static
    {
        $this->options = $options;

        return $this;
    }

    public function help(string $help): static
    {
        $this->help = $help;

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    public function relation(string $relation): static
    {
        $this->relation = $relation;

        return $this;
    }

    public function directory(string $directory): static
    {
        $this->directory = $directory;

        return $this;
    }

    public function onlyOnCreate(): static
    {
        $this->onlyOnCreate = true;

        return $this;
    }

    public function wide(): static
    {
        $this->fullWidth = true;

        return $this;
    }

    public function placeholder(string $text): static
    {
        $this->placeholder = $text;

        return $this;
    }

    public function resolvedOptions(): array
    {
        return $this->options instanceof Closure ? ($this->options)() : $this->options;
    }

    public function isUpload(): bool
    {
        return in_array($this->type, ['image', 'file'], true);
    }
}
