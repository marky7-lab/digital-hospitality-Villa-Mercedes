<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PagePhotoCollection;
use App\Exceptions\Admin\PhotoLimitExceededException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePagePhotoRequest;
use App\Http\Requests\Admin\UpdatePagePhotoRequest;
use App\Models\PagePhoto;
use App\Services\Admin\PagePhotoService;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminPagePhotoController extends Controller
{
    public function __construct(
        private readonly PagePhotoService $service
    ) {}

    public function index(Request $request): View
    {
        $collection = PagePhotoCollection::tryFrom((string) $request->query('collection', PagePhotoCollection::Gallery->value))
            ?? PagePhotoCollection::Gallery;

        $photos = PagePhoto::query()
            ->where('collection', $collection)
            ->ordered()
            ->get();

        $showUpload = $request->boolean('upload');
        $selectedPhoto = $showUpload ? null : $photos->find($request->integer('photo'));

        return view('admin.photos.index', compact('collection', 'photos', 'showUpload', 'selectedPhoto'));
    }

    public function store(StorePagePhotoRequest $request): RedirectResponse
    {
        $collection = PagePhotoCollection::from($request->validated('collection'));

        try {
            $this->service->upload(
                $request->user(),
                $collection,
                $request->file('images', []),
                $request->validated('title'),
                $request->validated('caption'),
                $request->boolean('is_active', true),
            );
        } catch (PhotoLimitExceededException|LockTimeoutException $e) {
            return redirect()
                ->to(route('admin.photos.index', ['collection' => $collection->value, 'upload' => 1]).'#upload')
                ->withInput()
                ->with('error', $e instanceof PhotoLimitExceededException ? $e->getMessage() : 'Another upload is in progress. Select your photos and try again.');
        }

        return redirect()
            ->route('admin.photos.index', ['collection' => $collection->value])
            ->with('success', 'Photos uploaded.');
    }

    public function update(UpdatePagePhotoRequest $request, PagePhoto $page_photo): RedirectResponse
    {
        $editor = route('admin.photos.index', ['collection' => $page_photo->collection->value, 'photo' => $page_photo->id]).'#photo-'.$page_photo->id;
        try {
            $this->service->update($request->user(), $page_photo, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->errorBag('photoEdit')->redirectTo($editor);
        } catch (LockTimeoutException) {
            return redirect()->to($editor)->withInput()->with('error', 'The gallery is being updated. Try saving again in a moment.');
        }

        return redirect()
            ->to(route('admin.photos.index', ['collection' => $page_photo->collection->value]).'#photo-'.$page_photo->id)
            ->with('success', 'Photo details saved.')
            ->with('saved_photo', $page_photo->id);
    }

    public function destroy(Request $request, PagePhoto $page_photo): RedirectResponse
    {
        $collection = $page_photo->collection;
        try {
            $this->service->delete($request->user(), $page_photo);
        } catch (LockTimeoutException) {
            return back()->with('error', 'The gallery is being updated. Try again in a moment.');
        }

        return redirect()
            ->route('admin.photos.index', ['collection' => $collection->value])
            ->with('success', 'Photo deleted.');
    }
}
