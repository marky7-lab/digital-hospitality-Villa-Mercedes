<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\ResortFee;
use App\Models\ResortPool;
use App\Models\ResortRule;
use App\Models\ResortSetting;
use App\Models\SwimmingSession;
use App\Services\PublicImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminResortServiceController extends Controller
{
    private const SECTIONS = [
        'cafe' => ['settings'],
        'pools' => ['pools', 'pool_images', 'new_pool'],
        'sessions' => ['sessions', 'new_session'],
        'rules' => ['rules', 'new_rule'],
        'fees' => ['fees', 'new_fee'],
        'menu' => ['categories', 'items', 'new_category', 'new_item'],
    ];

    public function __construct(private readonly PublicImageOptimizer $imageOptimizer) {}

    public function edit(Request $request): View
    {
        $requested = $request->input('section', $request->old('section'));
        $section = is_string($requested) && isset(self::SECTIONS[$requested]) ? $requested : 'sessions';

        $records = match ($section) {
            'pools' => ['pools' => ResortPool::query()->orderBy('sort_order')->orderBy('id')->get()],
            'rules' => ['rules' => ResortRule::query()->orderBy('sort_order')->orderBy('id')->get()],
            'fees' => ['fees' => ResortFee::query()->orderBy('sort_order')->orderBy('id')->get()],
            'cafe' => ['settings' => ResortSetting::query()->pluck('value', 'key')],
            'menu' => [
                'categories' => MenuCategory::query()->orderBy('sort_order')->orderBy('id')->get(),
                'items' => MenuItem::query()->orderBy('sort_order')->orderBy('id')->get(),
            ],
            default => ['sessions' => SwimmingSession::query()->orderBy('sort_order')->orderBy('id')->get()],
        };

        return view('admin.resort-services.edit', $records + [
            'section' => $section,
            'editor' => $request->input('editor', $request->old('editor')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $context = $request->validate([
            'section' => ['sometimes', 'required', Rule::in(array_keys(self::SECTIONS))],
            'editor' => ['nullable', 'string', 'regex:/\A(?:cafe|(?:pool|session|rule|fee|category|item)-[1-9][0-9]*|new-(?:pool|session|rule|fee|category|item))\z/'],
        ]);
        $section = $context['section'] ?? null;
        $editor = $context['editor'] ?? null;

        $rules = [
            'settings.cafe_hours' => ['required', 'string', 'max:255'],
            'settings.cafe_viber' => ['required', 'string', 'max:32'],
            'settings.cafe_service_charge' => ['required', 'numeric', 'min:0', 'max:100'],
            'settings.cafe_outside_food_notice' => ['required', 'string', 'max:1000'],
            'pools' => ['array'], 'pools.*.name' => ['required', 'string', 'max:100'], 'pools.*.description' => ['nullable', 'string', 'max:1000'],
            'pools.*.audience_note' => ['nullable', 'string', 'max:500'], 'pools.*.sort_order' => ['integer', 'min:0'], 'pools.*.is_active' => ['boolean'], 'pools.*.is_package_only' => ['boolean'],
            'pool_images.*' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'sessions' => ['array'], 'sessions.*.name' => ['required', 'string', 'max:100'], 'sessions.*.starts_at' => ['required', 'date_format:H:i'], 'sessions.*.ends_at' => ['required', 'date_format:H:i', 'after:sessions.*.starts_at'],
            'sessions.*.adult_entrance_fee' => ['required', 'numeric', 'min:0'], 'sessions.*.child_entrance_fee' => ['nullable', 'numeric', 'min:0'], 'sessions.*.child_qualifier' => ['nullable', 'string', 'max:255'],
            'sessions.*.cottage_fee' => ['required', 'numeric', 'min:0'], 'sessions.*.children_allowed' => ['boolean'], 'sessions.*.is_active' => ['boolean'], 'sessions.*.sort_order' => ['integer', 'min:0'],
            'rules' => ['array'], 'rules.*.text' => ['required', 'string', 'max:1000'], 'rules.*.is_active' => ['boolean'], 'rules.*.is_public' => ['boolean'], 'rules.*.sort_order' => ['integer', 'min:0'],
            'fees' => ['array'], 'fees.*.name' => ['required', 'string', 'max:150'], 'fees.*.amount' => ['required', 'numeric', 'min:0'], 'fees.*.unit' => ['nullable', 'string', 'max:100'],
            'fees.*.description' => ['nullable', 'string', 'max:1000'], 'fees.*.is_active' => ['boolean'], 'fees.*.sort_order' => ['integer', 'min:0'],
            'categories' => ['array'], 'categories.*.name' => ['required', 'string', 'max:100'], 'categories.*.subtitle' => ['nullable', 'string', 'max:255'], 'categories.*.is_active' => ['boolean'], 'categories.*.sort_order' => ['integer', 'min:0'],
            'items' => ['array'], 'items.*.menu_category_id' => ['required', 'exists:menu_categories,id'], 'items.*.name' => ['required', 'string', 'max:150'], 'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.price' => ['required', 'numeric', 'min:0'], 'items.*.is_available' => ['boolean'], 'items.*.sort_order' => ['integer', 'min:0'],
            'new_pool.name' => ['nullable', 'required_with:new_pool.description', 'string', 'max:100'], 'new_pool.description' => ['nullable', 'string', 'max:1000'],
            'new_session.name' => ['nullable', 'required_with:new_session.starts_at,new_session.ends_at,new_session.adult_entrance_fee,new_session.child_entrance_fee,new_session.cottage_fee', 'string', 'max:100'],
            'new_session.starts_at' => ['nullable', 'required_with:new_session.name', 'date_format:H:i'],
            'new_session.ends_at' => ['nullable', 'required_with:new_session.name', 'date_format:H:i', 'after:new_session.starts_at'],
            'new_session.adult_entrance_fee' => ['nullable', 'numeric', 'min:0'], 'new_session.child_entrance_fee' => ['nullable', 'numeric', 'min:0'], 'new_session.cottage_fee' => ['nullable', 'numeric', 'min:0'],
            'new_rule.text' => ['nullable', 'string', 'max:1000'],
            'new_fee.name' => ['nullable', 'required_with:new_fee.amount', 'string', 'max:150'],
            'new_fee.amount' => ['nullable', 'required_with:new_fee.name', 'numeric', 'min:0'],
            'new_category.name' => ['nullable', 'string', 'max:100'],
            'new_item.name' => ['nullable', 'required_with:new_item.menu_category_id,new_item.price', 'string', 'max:150'],
            'new_item.menu_category_id' => ['nullable', 'required_with:new_item.name', 'exists:menu_categories,id'],
            'new_item.price' => ['nullable', 'required_with:new_item.name', 'numeric', 'min:0'],
        ];

        if ($section !== null) {
            $rules = array_filter($rules, fn (string $field) => in_array(Str::before($field, '.'), self::SECTIONS[$section], true), ARRAY_FILTER_USE_KEY);
        }

        $validator = Validator::make($request->all(), $rules, [
            'sessions.*.ends_at.after' => 'A swimming session must end after it starts on the same day.',
            'new_session.ends_at.after' => 'The new session must end after it starts on the same day.',
        ], [
            'new_session.name' => 'new session name',
            'new_session.starts_at' => 'new session start time',
            'new_session.ends_at' => 'new session end time',
            'new_item.name' => 'new item name',
            'new_item.menu_category_id' => 'new item category',
            'new_item.price' => 'new item price',
        ]);
        $validator->after(function ($validator) use ($request, $rules): void {
            foreach (['new_pool' => ResortPool::class, 'new_session' => SwimmingSession::class, 'new_category' => MenuCategory::class] as $key => $model) {
                $field = $key.'.name';
                if (! isset($rules[$field]) || $validator->errors()->has($field) || ! $request->filled($field)) {
                    continue;
                }
                $slug = Str::slug($request->input($field));
                if ($slug === '' || $model::query()->where('slug', $slug)->exists()) {
                    $validator->errors()->add($field, 'Enter a distinct name containing letters or numbers.');
                }
            }
        });
        if ($validator->fails()) {
            $exception = new ValidationException($validator);
            if ($section !== null && $editor !== null) {
                $exception->redirectTo(route('admin.resort-services.edit', compact('section', 'editor')).'#'.$editor);
            }
            throw $exception;
        }
        $data = $validator->validated();

        DB::transaction(function () use ($data, $request): void {
            foreach ($data['settings'] ?? [] as $key => $value) {
                ResortSetting::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
            }
            foreach ($data['pools'] ?? [] as $id => $row) {
                $pool = ResortPool::query()->findOrFail($id);
                $pool->update($row);
                if ($request->hasFile("pool_images.{$id}")) {
                    $pool->update(['image_path' => $this->imageOptimizer->store($request->file("pool_images.{$id}"), 'resort-pools')]);
                }
            }
            foreach ($data['sessions'] ?? [] as $id => $row) {
                SwimmingSession::query()->findOrFail($id)->update($row);
            }
            foreach ($data['rules'] ?? [] as $id => $row) {
                ResortRule::query()->findOrFail($id)->update($row);
            }
            foreach ($data['fees'] ?? [] as $id => $row) {
                ResortFee::query()->findOrFail($id)->update($row);
            }
            foreach ($data['categories'] ?? [] as $id => $row) {
                MenuCategory::query()->findOrFail($id)->update($row);
            }
            foreach ($data['items'] ?? [] as $id => $row) {
                MenuItem::query()->findOrFail($id)->update($row);
            }

            if (filled($data['new_pool']['name'] ?? null)) {
                ResortPool::query()->create(['name' => $data['new_pool']['name'], 'slug' => Str::slug($data['new_pool']['name']), 'description' => $data['new_pool']['description'] ?? null, 'is_active' => true]);
            }
            if (filled($data['new_session']['name'] ?? null) && filled($data['new_session']['starts_at'] ?? null) && filled($data['new_session']['ends_at'] ?? null)) {
                SwimmingSession::query()->create([
                    'name' => $data['new_session']['name'], 'slug' => Str::slug($data['new_session']['name']), 'starts_at' => $data['new_session']['starts_at'], 'ends_at' => $data['new_session']['ends_at'],
                    'adult_entrance_fee' => $data['new_session']['adult_entrance_fee'] ?? 0, 'child_entrance_fee' => $data['new_session']['child_entrance_fee'] ?? null,
                    'cottage_fee' => $data['new_session']['cottage_fee'] ?? 500, 'children_allowed' => true, 'is_active' => true, 'sort_order' => SwimmingSession::max('sort_order') + 1,
                ]);
            }
            if (filled($data['new_rule']['text'] ?? null)) {
                ResortRule::query()->create(['text' => $data['new_rule']['text'], 'is_active' => true, 'is_public' => true, 'sort_order' => ResortRule::max('sort_order') + 1]);
            }
            if (filled($data['new_fee']['name'] ?? null)) {
                ResortFee::query()->create(['name' => $data['new_fee']['name'], 'amount' => $data['new_fee']['amount'] ?? 0, 'is_active' => true, 'sort_order' => ResortFee::max('sort_order') + 1]);
            }
            if (filled($data['new_category']['name'] ?? null)) {
                MenuCategory::query()->create(['name' => $data['new_category']['name'], 'slug' => Str::slug($data['new_category']['name']), 'is_active' => true, 'sort_order' => MenuCategory::max('sort_order') + 1]);
            }
            if (filled($data['new_item']['name'] ?? null) && filled($data['new_item']['menu_category_id'] ?? null)) {
                MenuItem::query()->create(['menu_category_id' => $data['new_item']['menu_category_id'], 'name' => $data['new_item']['name'], 'price' => $data['new_item']['price'] ?? 0, 'is_available' => true]);
            }
        });

        $destination = match (true) {
            $editor !== null && $section !== null => route('admin.resort-services.edit', ['section' => $section]).'#'.$editor,
            $section !== null => route('admin.resort-services.edit', ['section' => $section]).'#'.$section,
            default => route('admin.resort-services.edit'),
        };

        return redirect()->to($destination)
            ->with('success', 'Resort services updated.')
            ->with('resort_service_saved', $editor);
    }
}
