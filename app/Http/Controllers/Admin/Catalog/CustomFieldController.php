<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\CustomFieldEntity;
use App\Enums\CustomFieldType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\CustomFieldRequest;
use App\Http\Resources\Catalog\CustomFieldResource;
use App\Models\CustomField;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomFieldController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.view'), 403);

        $fields = TableQuery::for(CustomField::query(), $request)
            ->search(['name', 'key'])
            ->filters(['entity', 'type', 'is_active'])
            ->sortable(['id', 'name', 'entity', 'sort_order', 'created_at'], 'sort_order', 'asc')
            ->paginate();

        return Inertia::render('Admin/CustomFields/Index', [
            'items' => CustomFieldResource::collection($fields),
            'filters' => $request->only(['search', 'filter']),
            'entities' => CustomFieldEntity::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('Admin/CustomFields/Form', [
            'item' => null,
            'options' => [
                'entities' => CustomFieldEntity::options(),
                'types' => CustomFieldType::options(),
            ],
        ]);
    }

    public function store(CustomFieldRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        CustomField::query()->create($data);

        return redirect()->route('admin.custom-fields.index')->with('success', 'Custom field created.');
    }

    public function edit(Request $request, CustomField $customField): Response
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        return Inertia::render('Admin/CustomFields/Form', [
            'item' => new CustomFieldResource($customField),
            'options' => [
                'entities' => CustomFieldEntity::options(),
                'types' => CustomFieldType::options(),
            ],
        ]);
    }

    public function update(CustomFieldRequest $request, CustomField $customField): RedirectResponse
    {
        $customField->update($request->validated());

        return back()->with('success', 'Custom field updated.');
    }

    public function destroy(Request $request, CustomField $customField): RedirectResponse
    {
        abort_unless($request->user()?->can('settings.edit'), 403);

        $customField->delete();

        return redirect()->route('admin.custom-fields.index')->with('success', 'Custom field deleted.');
    }
}
