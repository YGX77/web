<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Base class for admin CRUD screens. A resource describes the model, its form
 * fields, its list columns, filters and permission; ResourceController does the rest.
 * Adding a new manageable entity = adding a Resource class and registering it in
 * config/admin.php.
 */
abstract class Resource
{
    /** @var class-string<Model> */
    public static string $model;

    public static string $label;

    public static string $singular;

    public static string $permission = 'settings.manage';

    public static array $with = [];

    public static array $searchable = [];

    public static string $sort = 'id';

    public static string $direction = 'desc';

    public static bool $canCreate = true;

    public static bool $canEdit = true;

    public static bool $canDelete = true;

    /** @return Field[] */
    abstract public static function fields(?Model $record): array;

    /** @return array<string, string> column key (dot notation allowed) => label */
    abstract public static function columns(): array;

    /** @return array<string, array{label: string, options: array}> */
    public static function filters(): array
    {
        return [];
    }

    /** Extra scoping, e.g. only the instructor's own courses. */
    public static function scope(Builder $query, Request $request): Builder
    {
        return $query;
    }

    /** Mutate validated data before it is written. */
    public static function saving(Model $record, array $data, Request $request): array
    {
        return $data;
    }

    public static function saved(Model $record, Request $request): void {}

    /** Extra links shown on each row: [label => url]. */
    public static function actions(Model $record): array
    {
        return [];
    }

    /** Extra buttons on the index page header: [label => url]. */
    public static function headerActions(): array
    {
        return [];
    }

    public static function canAccess(Request $request): bool
    {
        return $request->user()->can(static::$permission);
    }

    public static function display(Model $record, string $column): mixed
    {
        $value = data_get($record, $column);

        foreach (static::fields($record) as $field) {
            if ($field->name === $column && in_array($field->type, ['select'], true)) {
                return $field->resolvedOptions()[$value] ?? $value;
            }
        }

        return match (true) {
            is_bool($value) => $value ? '✔' : '—',
            $value instanceof Carbon => $value->format('Y-m-d H:i'),
            is_array($value) => implode('، ', $value),
            default => $value,
        };
    }
}
