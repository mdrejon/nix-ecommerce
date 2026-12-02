<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\AttributeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\AttributeRequest;
use App\Http\Resources\Catalog\AttributeResource;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Services\Catalog\CategoryTreeCache;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AttributeController extends Controller
{
    public function __construct(protected CategoryTreeCache $categoryTree) {}

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('products.view'), 403);

        $attributes = TableQuery::for(Attribute::query()->withCount('values'), $request)
            ->search(['name', 'slug'])
            ->filters(['type', 'is_active'])
            ->sortable(['id', 'name', 'sort_order', 'created_at'], 'sort_order', 'asc')
            ->paginate();

        return Inertia::render('Admin/Attributes/Index', [
            'items' => AttributeResource::collection($attributes),
            'filters' => $request->only(['search', 'filter']),
            'types' => AttributeType::options(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('products.create'), 403);

        return Inertia::render('Admin/Attributes/Form', [
            'item' => null,
            'options' => [
                'types' => AttributeType::options(),
                'categories' => $this->categoryTree->flatOptions(),
            ],
        ]);
    }

    public function store(AttributeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $attribute = Attribute::query()->create([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? null,
                'type' => $data['type'],
                'is_filterable' => (bool) ($data['is_filterable'] ?? true),
                'is_required' => (bool) ($data['is_required'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if (! empty($data['category_ids'])) {
                $attribute->categories()->sync($data['category_ids']);
            }

            $this->syncValues($attribute, $data['values'] ?? []);
        });

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute created.');
    }

    public function edit(Request $request, Attribute $attribute): Response
    {
        abort_unless($request->user()?->can('products.edit'), 403);

        $attribute->load(['values.image:id,disk,directory,filename,conversions', 'categories:id,name']);

        return Inertia::render('Admin/Attributes/Form', [
            'item' => new AttributeResource($attribute),
            'options' => [
                'types' => AttributeType::options(),
                'categories' => $this->categoryTree->flatOptions(),
            ],
        ]);
    }

    public function update(AttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($attribute, $data): void {
            $attribute->update([
                'name' => $data['name'],
                'slug' => $data['slug'] ?? $attribute->slug,
                'type' => $data['type'],
                'is_filterable' => (bool) ($data['is_filterable'] ?? $attribute->is_filterable),
                'is_required' => (bool) ($data['is_required'] ?? $attribute->is_required),
                'is_active' => (bool) ($data['is_active'] ?? $attribute->is_active),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);

            if (array_key_exists('category_ids', $data)) {
                $attribute->categories()->sync($data['category_ids'] ?? []);
            }

            if (array_key_exists('values', $data)) {
                $this->syncValues($attribute, $data['values'] ?? []);
            }
        });

        return back()->with('success', 'Attribute updated.');
    }

    public function destroy(Request $request, Attribute $attribute): RedirectResponse
    {
        abort_unless($request->user()?->can('products.delete'), 403);

        $valueIds = $attribute->values()->pluck('id')->all();
        $usedByVariation = $valueIds !== [] && DB::table('product_variation_values')
            ->whereIn('attribute_value_id', $valueIds)
            ->exists();
        $usedByProduct = DB::table('product_attributes')
            ->where('attribute_id', $attribute->id)
            ->exists();

        if ($usedByVariation || $usedByProduct) {
            return back()->withErrors([
                'attribute' => 'Cannot delete an attribute that is used by products or variations.',
            ]);
        }

        $attribute->delete();

        return redirect()->route('admin.attributes.index')->with('success', 'Attribute deleted.');
    }

    /**
     * @param  list<array<string, mixed>>  $submittedValues
     */
    protected function syncValues(Attribute $attribute, array $submittedValues): void
    {
        $existingIds = $attribute->values()->pluck('id')->all();
        $keptIds = array_values(array_filter(array_map(
            fn (array $row): ?int => isset($row['id']) ? (int) $row['id'] : null,
            $submittedValues,
        )));

        $toDeleteIds = array_values(array_diff($existingIds, $keptIds));

        if ($toDeleteIds !== []) {
            $usedByVariation = DB::table('product_variation_values')
                ->whereIn('attribute_value_id', $toDeleteIds)
                ->exists();

            if ($usedByVariation) {
                throw ValidationException::withMessages([
                    'values' => 'One or more removed attribute values are currently used by product variations.',
                ]);
            }

            AttributeValue::query()
                ->where('attribute_id', $attribute->id)
                ->whereIn('id', $toDeleteIds)
                ->delete();
        }

        foreach ($submittedValues as $index => $row) {
            $valueId = isset($row['id']) ? (int) $row['id'] : null;

            if ($valueId !== null && in_array($valueId, $existingIds, true)) {
                /** @var AttributeValue $model */
                $model = AttributeValue::query()
                    ->where('attribute_id', $attribute->id)
                    ->findOrFail($valueId);

                $model->fill([
                    'value' => $row['value'],
                    'color_code' => $row['color_code'] ?? null,
                    'image_id' => $row['image_id'] ?? null,
                    'sort_order' => (int) ($row['sort_order'] ?? $index),
                ]);

                if (! empty($row['slug'])) {
                    $model->slug = (string) $row['slug'];
                }

                $model->save();
            } else {
                $newModel = new AttributeValue([
                    'attribute_id' => $attribute->id,
                    'value' => $row['value'],
                    'slug' => $row['slug'] ?? null,
                    'color_code' => $row['color_code'] ?? null,
                    'image_id' => $row['image_id'] ?? null,
                    'sort_order' => (int) ($row['sort_order'] ?? $index),
                ]);

                if (empty($newModel->slug)) {
                    $newModel->slug = $newModel->generateScopedSlug((string) $row['value']);
                }

                $newModel->save();
            }
        }
    }
}
