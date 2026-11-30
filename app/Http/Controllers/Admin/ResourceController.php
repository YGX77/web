<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Field;
use App\Admin\Resource;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ResourceController extends Controller
{
    /** @return class-string<Resource> */
    private function resource(Request $request, string $slug): string
    {
        $class = config('admin.resources.'.$slug);
        abort_unless($class, 404);
        abort_unless($class::canAccess($request), 403);

        return $class;
    }

    private function query(string $resource, Request $request): Builder
    {
        /** @var Builder $query */
        $query = $resource::$model::query()->with($resource::$with);
        $query = $resource::scope($query, $request);

        if ($request->filled('q') && $resource::$searchable) {
            $term = '%'.$request->q.'%';
            $query->where(function ($q) use ($resource, $term) {
                foreach ($resource::$searchable as $column) {
                    $q->orWhere($column, 'like', $term);
                }
            });
        }
        foreach ($resource::filters() as $name => $filter) {
            if ($request->filled($name)) {
                $query->where($name, $request->input($name));
            }
        }

        return $query;
    }

    private function find(string $resource, Request $request, $id): Model
    {
        return $resource::scope($resource::$model::query(), $request)->findOrFail($id);
    }

    public function index(Request $request, string $slug)
    {
        $resource = $this->resource($request, $slug);
        $records = $this->query($resource, $request)
            ->orderBy($resource::$sort, $resource::$direction)
            ->paginate(25)->withQueryString();

        return view('admin.resources.index', compact('resource', 'slug', 'records'));
    }

    public function create(Request $request, string $slug)
    {
        $resource = $this->resource($request, $slug);
        abort_unless($resource::$canCreate, 404);
        $record = new $resource::$model;

        return view('admin.resources.form', compact('resource', 'slug', 'record'));
    }

    public function store(Request $request, string $slug)
    {
        $resource = $this->resource($request, $slug);
        abort_unless($resource::$canCreate, 404);
        $record = $this->save($resource, new $resource::$model, $request);
        ActivityLog::record("create:{$slug}", $record);

        return redirect()->route('admin.resources.edit', [$slug, $record->getKey()])->with('success', 'تم الحفظ بنجاح.');
    }

    public function edit(Request $request, string $slug, $id)
    {
        $resource = $this->resource($request, $slug);
        abort_unless($resource::$canEdit, 404);
        $record = $this->find($resource, $request, $id);

        return view('admin.resources.form', compact('resource', 'slug', 'record'));
    }

    public function update(Request $request, string $slug, $id)
    {
        $resource = $this->resource($request, $slug);
        abort_unless($resource::$canEdit, 404);
        $record = $this->save($resource, $this->find($resource, $request, $id), $request);
        ActivityLog::record("update:{$slug}", $record);

        return back()->with('success', 'تم حفظ التعديلات.');
    }

    public function destroy(Request $request, string $slug, $id)
    {
        $resource = $this->resource($request, $slug);
        abort_unless($resource::$canDelete, 404);
        $record = $this->find($resource, $request, $id);
        if ($record instanceof \App\Models\Role && $record->is_system) {
            return back()->with('error', 'لا يمكن حذف أدوار النظام الأساسية.');
        }
        if ($record instanceof \App\Models\User && $record->id === $request->user()->id) {
            return back()->with('error', 'لا يمكنك حذف حسابك.');
        }
        if ($record instanceof \App\Models\User && $record->isAdmin()) {
            if (! $request->user()->isAdmin()) {
                abort(403);
            }
            if (\App\Admin\Resources\UserResource::activeAdminsExcept($record->id) === 0) {
                return back()->with('error', 'لا يمكن حذف آخر مدير نشط.');
            }
        }
        $record->delete();
        ActivityLog::record("delete:{$slug}", $record);

        return redirect()->route('admin.resources.index', $slug)->with('success', 'تم الحذف.');
    }

    public function export(Request $request, string $slug)
    {
        $resource = $this->resource($request, $slug);
        $columns = $resource::columns();
        $query = $this->query($resource, $request)->orderBy($resource::$sort, $resource::$direction);

        return response()->streamDownload(function () use ($query, $columns, $resource) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Arabic correctly
            fputcsv($out, array_values($columns));
            $query->chunk(500, function ($records) use ($out, $columns, $resource) {
                foreach ($records as $record) {
                    fputcsv($out, array_map(fn ($col) => strip_tags((string) $resource::display($record, $col)), array_keys($columns)));
                }
            });
            fclose($out);
        }, $slug.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Validates and persists the record according to the resource's fields. */
    private function save(string $resource, Model $record, Request $request): Model
    {
        /** @var Field[] $fields */
        $fields = array_filter($resource::fields($record->exists ? $record : null), fn (Field $f) => $f->type !== 'heading');
        $rules = [];
        foreach ($fields as $field) {
            if ($field->type === 'many') {
                $rules[$field->name] = 'nullable|array';
                $rules[$field->name.'.*'] = 'integer';
            } elseif ($field->type === 'checklist') {
                $rules[$field->name] = $field->rules ?: 'nullable|array';
                $rules[$field->name.'.*'] = 'string';
            } elseif ($field->type === 'checkbox') {
                $rules[$field->name] = 'nullable';
            } else {
                $rules[$field->name] = $field->rules ?: 'nullable';
            }
        }
        $validated = $request->validate($rules);

        $data = [];
        $relations = [];
        foreach ($fields as $field) {
            $name = $field->name;
            switch ($field->type) {
                case 'checkbox':
                    $data[$name] = $request->boolean($name);
                    break;
                case 'many':
                    $relations[$field->relation ?? $name] = $validated[$name] ?? [];
                    break;
                case 'checklist':
                    $data[$name] = array_values($validated[$name] ?? []);
                    break;
                case 'image':
                case 'file':
                    if ($request->hasFile($name)) {
                        $disk = $field->type === 'image' ? 'public' : 'local';
                        if ($record->{$name}) {
                            Storage::disk($disk)->delete($record->{$name});
                        }
                        $data[$name] = $request->file($name)->store($field->directory ?? 'uploads', $disk);
                    } elseif ($request->boolean($name.'_remove')) {
                        $data[$name] = null;
                    }
                    break;
                default:
                    $value = $validated[$name] ?? null;
                    $data[$name] = $value === '' ? null : $value;
            }
        }

        return DB::transaction(function () use ($resource, $record, $request, $data, $relations) {
            $data = $resource::saving($record, $data, $request);
            $record->fill($data)->save();
            foreach ($relations as $relation => $ids) {
                $record->{$relation}()->sync($ids);
            }
            $resource::saved($record, $request);

            return $record;
        });
    }
}
