<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFaqRequest;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Services\Admin\FaqManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminFaqController extends Controller
{
    public function __construct(
        private readonly FaqManagementService $service
    ) {}

    public function index(): View
    {
        $faqs = Faq::orderBy('faq_category_id')->orderBy('sort_order')->orderBy('id')->get();
        $categories = FaqCategory::orderBy('sort_order')->orderBy('id')->get();

        return view('admin.faqs.index', compact('faqs', 'categories'));
    }

    public function store(StoreFaqRequest $request): RedirectResponse
    {
        $faq = $this->service->createFaq($request->user(), $request->validated());

        return redirect()->route('admin.faqs.index')->withFragment('faq-'.$faq->id)
            ->with('success', $faq->is_active ? 'FAQ added.' : 'FAQ saved as a draft.');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validateWithBag('faq'.$faq->id, [
            'faq_category_id' => 'required|integer|exists:faq_categories,id',
            'question' => 'required|string|max:1000',
            'answer' => 'required|string|max:5000',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $this->service->updateFaq($request->user(), $faq, $validated);

        return redirect()->route('admin.faqs.index')->withFragment('faq-'.$faq->id)->with('success', 'FAQ updated.');
    }

    public function toggleStatus(Request $request, Faq $faq): RedirectResponse
    {
        $this->service->toggleFaqStatus($request->user(), $faq, !$faq->is_active);

        return redirect()->route('admin.faqs.index')->withFragment('faq-'.$faq->id)->with('success', 'FAQ visibility updated.');
    }
}
