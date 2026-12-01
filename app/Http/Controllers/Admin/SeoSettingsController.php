<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSetting;
use App\Rules\ValidSeoTemplate;
use App\Services\SeoTemplateRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SeoSettingsController extends Controller
{
    public function __construct(private SeoTemplateRenderer $seoTemplateRenderer) {}

    public function index(): View
    {
        return view('admin.seo-settings.index', [
            'templates' => StoreSetting::current()->seoTemplates(),
            'placeholderDescriptions' => $this->seoTemplateRenderer->placeholderDescriptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'seo_templates' => ['required', 'array:product_title,product_description'],
            'seo_templates.product_title' => ['required', 'string', 'max:255', new ValidSeoTemplate],
            'seo_templates.product_description' => ['required', 'string', 'max:320', new ValidSeoTemplate],
        ]);

        $settings = StoreSetting::current();
        $settings->update([
            'seo_templates' => array_replace($settings->seoTemplates(), $validated['seo_templates']),
        ]);

        return redirect()
            ->route('admin.seo-settings.index')
            ->with('success', 'Product SEO templates updated.');
    }
}
