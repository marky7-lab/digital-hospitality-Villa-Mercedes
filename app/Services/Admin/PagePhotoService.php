<?php

namespace App\Services\Admin;

use App\Enums\PagePhotoCollection;
use App\Enums\Role;
use App\Exceptions\Admin\PhotoLimitExceededException;
use App\Exceptions\Admin\UnauthorizedAdminActionException;
use App\Models\PagePhoto;
use App\Models\User;
use App\Services\PublicImageOptimizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class PagePhotoService
{
    public function __construct(
        private readonly PublicImageOptimizer $imageOptimizer
    ) {}

    private function authorizeAdmin(User $actor): void
    {
        if (! $actor->hasRole(Role::Administrator->value)) {
            throw new UnauthorizedAdminActionException('Only administrators can manage page photos.');
        }
    }

    private function collectionLock(PagePhotoCollection $collection): Lock
    {
        return Cache::lock('page-photos:'.$collection->value, 120);
    }

    /**
     * @param  list<UploadedFile>  $images
     * @return list<PagePhoto>
     */
    public function upload(User $actor, PagePhotoCollection $collection, array $images, ?string $title = null, ?string $caption = null, bool $isActive = true): array
    {
        $this->authorizeAdmin($actor);

        return $this->collectionLock($collection)->block(5, function () use ($actor, $collection, $images, $title, $caption, $isActive) {
            $remaining = $collection->maxCount() - PagePhoto::query()->where('collection', $collection)->count();
            if (count($images) > $remaining) {
                throw new PhotoLimitExceededException($remaining > 0
                    ? "There are {$remaining} photo slots left. Select fewer photos and try again."
                    : 'The gallery is full. Remove a photo before uploading another.');
            }

            $paths = [];
            try {
                return DB::transaction(function () use ($actor, $collection, $images, $title, $caption, $isActive, &$paths) {
                    $sortOrder = (int) (PagePhoto::query()->where('collection', $collection)->max('sort_order') ?? 0);
                    $created = [];
                    $single = count($images) === 1;

                    foreach ($images as $image) {
                        $path = $this->imageOptimizer->store($image, 'pages/'.$collection->value);
                        $paths[] = $path;

                        $created[] = PagePhoto::query()->create([
                            'collection' => $collection,
                            'image_path' => $path,
                            'title' => $single ? $title : null,
                            'caption' => $single ? $caption : null,
                            'sort_order' => ++$sortOrder,
                            'is_active' => $isActive,
                        ]);
                    }

                    activity()
                        ->causedBy($actor)
                        ->event('page_photos_uploaded')
                        ->log(count($created)." photo(s) uploaded to the {$collection->label()} page.");

                    return $created;
                });
            } catch (Throwable $error) {
                Storage::disk('public')->delete($paths);
                throw $error;
            }
        });
    }

    /**
     * @param  array{title?: string|null, caption?: string|null, sort_order?: int|null, is_active?: bool}  $data
     */
    public function update(User $actor, PagePhoto $photo, array $data): PagePhoto
    {
        $this->authorizeAdmin($actor);

        return $this->collectionLock($photo->collection)->block(5, fn () => DB::transaction(function () use ($actor, $photo, $data) {
            $photo->refresh();
            $position = $data['sort_order'] ?? null;

            if ($position !== null) {
                $photos = PagePhoto::query()->where('collection', $photo->collection)->ordered()->get();
                $current = $photos->search(fn (PagePhoto $candidate) => $candidate->is($photo));
                $target = $position - 1;
                if (! $photos->has($target)) {
                    throw ValidationException::withMessages(['sort_order' => 'Choose one of the available photo positions.']);
                }

                if ($target !== $current) {
                    $photos[$current] = $photos[$target];
                    $photos[$target] = $photo;
                    foreach ($photos as $index => $item) {
                        $item->sort_order = $index + 1;
                        if (! $item->is($photo) && $item->isDirty('sort_order')) {
                            $item->save();
                        }
                    }
                }
            }

            $photo->fill(Arr::only($data, ['title', 'caption', 'is_active']))->save();
            activity()
                ->causedBy($actor)
                ->performedOn($photo)
                ->event('page_photo_updated')
                ->log("A {$photo->collection->label()} photo was updated.");

            return $photo;
        }));
    }

    public function delete(User $actor, PagePhoto $photo): void
    {
        $this->authorizeAdmin($actor);

        $this->collectionLock($photo->collection)->block(5, function () use ($actor, $photo) {
            $photo->refresh();
            if (Storage::disk('public')->exists($photo->image_path)) {
                Storage::disk('public')->delete($photo->image_path);
            }

            $collection = $photo->collection;
            $photo->delete();

            activity()
                ->causedBy($actor)
                ->event('page_photo_deleted')
                ->log("A photo was removed from the {$collection->label()} page.");
        });
    }
}
