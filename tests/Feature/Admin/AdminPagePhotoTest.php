<?php

namespace Tests\Feature\Admin;

use App\Enums\PagePhotoCollection;
use App\Enums\Role;
use App\Models\PagePhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPagePhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        Storage::fake('public');

        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::Administrator->value);

        $this->customer = User::factory()->create();
        $this->customer->assignRole(Role::Customer->value);
    }

    public function test_customer_cannot_manage_page_photos(): void
    {
        $this->actingAs($this->customer)
            ->get(route('admin.photos.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_photo_manager(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.photos.index'))
            ->assertOk()
            ->assertSee('Gallery')
            ->assertDontSee('View public gallery')
            ->assertDontSee('Cafe & Restobar');
    }

    public function test_admin_can_upload_gallery_photos(): void
    {
        $previousCount = PagePhoto::count();
        $this->actingAs($this->admin)->post(route('admin.photos.store'), [
            'collection' => PagePhotoCollection::Gallery->value,
            'images' => [UploadedFile::fake()->image('pool.jpg', 800, 600)],
            'title' => 'Pool by day',
            'caption' => 'Nature-framed swimming for all ages.',
        ])->assertRedirect(route('admin.photos.index', ['collection' => 'gallery']));

        $this->assertDatabaseHas('page_photos', [
            'collection' => 'gallery',
            'title' => 'Pool by day',
            'caption' => 'Nature-framed swimming for all ages.',
        ]);

        $this->assertSame($previousCount + 1, PagePhoto::count());
        $photo = PagePhoto::query()->where('title', 'Pool by day')->latest('id')->first();
        $this->assertNotNull($photo);
        $this->assertStringEndsWith('.webp', $photo->image_path);
        $this->assertTrue(Storage::disk('public')->exists($photo->image_path));
        $this->assertStringStartsWith('/storage/', $photo->url());

        $this->get(route('gallery'))
            ->assertOk()
            ->assertSee('Pool by day')
            ->assertSee('Nature-framed swimming for all ages.')
            ->assertSee($photo->url(), false);
    }

    public function test_admin_cannot_upload_to_removed_dining_collection(): void
    {
        $this->actingAs($this->admin)->post(route('admin.photos.store'), [
            'collection' => 'dining',
            'images' => [UploadedFile::fake()->image('cafe.jpg', 800, 600)],
            'title' => 'Cafe interior',
        ])->assertSessionHasErrorsIn('photoUpload', 'collection');
    }

    public function test_admin_can_update_and_delete_a_photo(): void
    {
        $photo = PagePhoto::factory()->create([
            'collection' => PagePhotoCollection::Gallery,
            'image_path' => 'pages/gallery/keep.jpg',
            'title' => 'Old title',
        ]);

        Storage::disk('public')->put($photo->image_path, 'fake-image');

        $this->actingAs($this->admin)->patch(route('admin.photos.update', $photo), [
            'title' => 'Updated title',
            'caption' => 'Updated caption',
            'sort_order' => 3,
        ])->assertRedirect(route('admin.photos.index', ['collection' => 'gallery']).'#photo-'.$photo->id);

        $this->assertDatabaseHas('page_photos', [
            'id' => $photo->id,
            'title' => 'Updated title',
            'caption' => 'Updated caption',
            'sort_order' => 3,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('admin.photos.destroy', $photo))
            ->assertRedirect(route('admin.photos.index', ['collection' => 'gallery']));

        $this->assertDatabaseMissing('page_photos', ['id' => $photo->id]);
        $this->assertFalse(Storage::disk('public')->exists('pages/gallery/keep.jpg'));
    }

    public function test_gallery_page_falls_back_to_placeholders_without_uploads(): void
    {
        PagePhoto::query()->delete();

        $this->get(route('gallery'))
            ->assertOk()
            ->assertSee('Function hall')
            ->assertDontSee('Cafe & restobar');
    }

    public function test_hidden_gallery_photo_can_be_published_without_uploading_again(): void
    {
        $this->actingAs($this->admin)->post(route('admin.photos.store'), [
            'collection' => 'gallery',
            'images' => [UploadedFile::fake()->image('private.jpg')],
            'title' => 'Private resort photo',
            'is_active' => '0',
        ])->assertSessionHasNoErrors();
        $photo = PagePhoto::where('title', 'Private resort photo')->firstOrFail();
        $this->get(route('gallery'))->assertOk()->assertDontSee($photo->title);
        $this->get(route('admin.photos.index'))->assertOk()->assertSee($photo->title)->assertDontSee('name="sort_order"', false);

        $this->patch(route('admin.photos.update', $photo), ['is_active' => '1'])->assertSessionHasNoErrors();
        $this->get(route('gallery'))->assertOk()->assertSee($photo->title)->assertSee('gallery-preview-title');
        Storage::disk('public')->assertExists($photo->image_path);
    }

    public function test_validation_reopens_the_relevant_photo_editor(): void
    {
        $photo = PagePhoto::factory()->create();
        $url = route('admin.photos.index', ['collection' => 'gallery', 'photo' => $photo->id]);
        $this->actingAs($this->admin)->patch(route('admin.photos.update', $photo), [
            'title' => 'Title to keep',
            'sort_order' => 1000,
        ])->assertRedirect($url.'#photo-'.$photo->id)->assertSessionHasErrorsIn('photoEdit', 'sort_order');
        $this->get($url)->assertOk()->assertSee('Title to keep')->assertSee('photo-position-error');

        $url = route('admin.photos.index', ['collection' => 'gallery', 'upload' => 1]);
        $this->post(route('admin.photos.store'), [
            'collection' => 'gallery',
            'images' => [UploadedFile::fake()->create('not-a-photo.txt')],
        ])->assertRedirect($url.'#upload')->assertSessionHasErrorsIn('photoUpload', 'images.0');
        $this->get($url)->assertOk()->assertSee('upload-errors');
    }

    public function test_changing_position_swaps_the_two_photos_and_keeps_the_other_positions(): void
    {
        PagePhoto::query()->delete();
        $first = PagePhoto::factory()->create(['title' => 'First photo', 'sort_order' => 4]);
        $second = PagePhoto::factory()->create(['title' => 'Second photo', 'sort_order' => 4]);
        $third = PagePhoto::factory()->create(['title' => 'Third photo', 'sort_order' => 9]);
        $fourth = PagePhoto::factory()->create(['title' => 'Fourth photo', 'sort_order' => 12]);

        $this->actingAs($this->admin)
            ->get(route('admin.photos.index', ['photo' => $first->id]))
            ->assertOk()->assertSee('3 — Third photo');
        $this->patch(route('admin.photos.update', $first), ['sort_order' => '3'])
            ->assertSessionHasNoErrors();

        $this->assertSame([$third->id, $second->id, $first->id, $fourth->id], PagePhoto::ordered()->pluck('id')->all());
        $this->assertSame([1, 2, 3, 4], PagePhoto::ordered()->pluck('sort_order')->all());
        $this->get(route('gallery'))->assertOk()->assertSeeInOrder([$third->title, $second->title, $first->title, $fourth->title]);
    }
}
