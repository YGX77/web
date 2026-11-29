<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\Features;
use Illuminate\Http\Request;

class FeatureController extends Controller
{
    public function edit(Features $features)
    {
        $groups = collect($features->definitions())
            ->map(fn ($definition, $key) => $definition + [
                'key' => $key,
                'on' => $features->isSwitchedOn($key),
                'effective' => $features->enabled($key),
                'requires_label' => isset($definition['requires']) ? ($features->definitions()[$definition['requires']]['label'] ?? $definition['requires']) : null,
            ])
            ->groupBy('group');

        return view('admin.features', [
            'groups' => $groups,
            'groupLabels' => config('features.groups'),
            'offCount' => collect($features->definitions())->keys()->reject(fn ($k) => $features->isSwitchedOn($k))->count(),
        ]);
    }

    public function update(Request $request, Features $features)
    {
        $on = (array) $request->input('features', []);
        $states = [];
        foreach (array_keys($features->definitions()) as $key) {
            $states[$key] = in_array($key, $on, true);
        }
        $features->save($states);
        ActivityLog::record('features:update', null, ['off' => array_keys(array_filter($states, fn ($v) => ! $v))]);

        return back()->with('success', 'تم حفظ إعدادات الميزات.');
    }
}
