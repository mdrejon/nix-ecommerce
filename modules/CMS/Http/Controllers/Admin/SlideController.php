<?php

namespace Modules\CMS\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\CMS\Http\Resources\SliderResource;
use Modules\CMS\Models\Slide;
use Modules\CMS\Models\Slider;

class SlideController extends Controller
{
    public function index(Request $request, Slider $slider): Response
    {
        abort_unless($request->user()?->can('cms.view'), 403);

        $slider->load(['slides.image', 'slides.mobileImage']);

        return Inertia::render('CMS::Admin/Sliders/Slides', [
            'slider' => new SliderResource($slider),
            'slides' => $slider->slides,
            'options' => [
                'animations' => ['fadeIn', 'fadeInUp', 'fadeInDown', 'slideInLeft', 'slideInRight', 'zoomIn'],
            ],
        ]);
    }

    public function store(Request $request, Slider $slider): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.create'), 403);

        $validated = $this->validateSlide($request);
        $slider->slides()->create($validated);

        return back()->with('success', 'Slide added.');
    }

    public function update(Request $request, Slider $slider, Slide $slide): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);
        abort_unless((int) $slide->slider_id === (int) $slider->id, 404);

        $slide->update($this->validateSlide($request));

        return back()->with('success', 'Slide updated.');
    }

    public function destroy(Request $request, Slider $slider, Slide $slide): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.delete'), 403);
        abort_unless((int) $slide->slider_id === (int) $slider->id, 404);

        $slide->delete();

        return back()->with('success', 'Slide deleted.');
    }

    public function reorder(Request $request, Slider $slider): RedirectResponse
    {
        abort_unless($request->user()?->can('cms.edit'), 403);

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'exists:slides,id'],
        ]);

        foreach (array_values($validated['order']) as $index => $slideId) {
            Slide::query()
                ->where('slider_id', $slider->id)
                ->where('id', (int) $slideId)
                ->update(['sort_order' => $index]);
        }

        return back()->with('success', 'Slides reordered.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateSlide(Request $request): array
    {
        return $request->validate([
            'title' => ['nullable', 'string', 'max:191'],
            'sub_title' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:500'],
            'button_title' => ['nullable', 'string', 'max:100'],
            'button_link' => ['nullable', 'string', 'max:500'],
            'open_in_new_window' => ['boolean'],
            'image_id' => ['required', 'integer', 'exists:media,id'],
            'mobile_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'design' => ['nullable', 'array'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);
    }
}
