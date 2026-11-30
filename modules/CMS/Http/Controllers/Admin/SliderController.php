<?php

namespace Modules\CMS\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Resources\SliderResource;
use Modules\CMS\Models\Slider;

class SliderController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $sliders = Slider::query()->withCount('slides')->orderBy('name')->get();

        return Inertia::render('CMS::Admin/Sliders/Index', [
            'items' => SliderResource::collection($sliders),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:sliders,slug'],
            'is_active' => ['boolean'],
        ]);

        $slider = Slider::query()->create($validated);

        return redirect()->route('admin.cms.sliders.slides.index', $slider)->with('success', 'Slider created.');
    }

    public function update(Request $request, Slider $slider): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('sliders', 'slug')->ignore($slider)],
            'is_active' => ['boolean'],
        ]);

        $slider->update($validated);

        return back()->with('success', 'Slider updated.');
    }

    public function destroy(Request $request, Slider $slider): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.delete'), 403);

        $slider->delete();

        return back()->with('success', 'Slider deleted.');
    }
}
