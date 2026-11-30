<?php

namespace App\Http\Controllers\Admin\Marketing;

use App\Enums\PopupFrequency;
use App\Enums\PopupPosition;
use App\Enums\PopupType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Marketing\PopupRequest;
use App\Http\Resources\Marketing\PopupResource;
use App\Models\Popup;
use App\Services\Marketing\PopupResolver;
use App\Support\Tables\TableQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PopupController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('marketing.view'), 403);

        $query = Popup::query()->with(['image', 'logo']);

        $popups = TableQuery::for($query, $request)
            ->search(['name', 'title'])
            ->filters([
                'type' => 'type',
                'position' => 'position',
                'is_active' => fn ($q, $value) => $q->where('is_active', filter_var($value, FILTER_VALIDATE_BOOLEAN)),
            ])
            ->sortable(['id', 'name', 'type', 'is_active', 'starts_at', 'ends_at', 'created_at'], 'id', 'desc')
            ->paginate();

        return Inertia::render('Admin/Popups/Index', [
            'popups' => PopupResource::collection($popups),
            'filters' => $request->only(['search', 'type', 'position', 'is_active', 'sort', 'per_page']),
            'options' => $this->formOptions(),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()?->can('marketing.create'), 403);

        return Inertia::render('Admin/Popups/Form', [
            'popup' => null,
            'options' => $this->formOptions(),
        ]);
    }

    public function store(PopupRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.create'), 403);

        Popup::query()->create($request->validated());
        PopupResolver::clearCache();

        return redirect()->route('admin.popups.index')->with('success', __('Popup created successfully.'));
    }

    public function show(Request $request, Popup $popup): Response
    {
        abort_unless($request->user()?->can('marketing.view'), 403);

        $popup->load(['image', 'logo']);

        return Inertia::render('Admin/Popups/Show', [
            'popup' => (new PopupResource($popup))->resolve($request),
        ]);
    }

    public function edit(Request $request, Popup $popup): Response
    {
        abort_unless($request->user()?->can('marketing.edit'), 403);

        $popup->load(['image', 'logo']);

        return Inertia::render('Admin/Popups/Form', [
            'popup' => (new PopupResource($popup))->resolve($request),
            'options' => $this->formOptions(),
        ]);
    }

    public function update(PopupRequest $request, Popup $popup): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.edit'), 403);

        $popup->update($request->validated());
        PopupResolver::clearCache();

        return redirect()->route('admin.popups.index')->with('success', __('Popup updated successfully.'));
    }

    public function destroy(Request $request, Popup $popup): RedirectResponse
    {
        abort_unless($request->user()?->can('marketing.delete'), 403);

        $popup->delete();
        PopupResolver::clearCache();

        return back()->with('success', __('Popup deleted successfully.'));
    }

    /**
     * @return array<string, mixed>
     */
    protected function formOptions(): array
    {
        return [
            'types' => PopupType::options(),
            'positions' => PopupPosition::options(),
            'frequencies' => PopupFrequency::options(),
            'pages' => [
                ['value' => '*', 'label' => __('All Pages')],
                ['value' => 'home', 'label' => __('Home Page')],
                ['value' => 'product', 'label' => __('Product Pages')],
                ['value' => 'category', 'label' => __('Category Pages')],
                ['value' => 'shop', 'label' => __('Vendor Shop Pages')],
                ['value' => 'blog', 'label' => __('Blog Pages')],
                ['value' => 'page', 'label' => __('CMS Pages')],
                ['value' => 'cart', 'label' => __('Cart Page')],
                ['value' => 'checkout', 'label' => __('Checkout Page')],
            ],
        ];
    }
}
