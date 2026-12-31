<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * プロフィール画像（本物の保存先にはつながない）
 */
class ProfileImageTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->user = User::factory()->create();
    }

    private function upload(UploadedFile $file)
    {
        return $this->actingAs($this->user)->patchJson('/profile', [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'profile_image' => $file,
        ]);
    }

    private function png(int $kilobytes = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('image.png', base64_decode(self::PNG).str_repeat("\0", $kilobytes * 1024));
    }

    public function test_image_can_be_registered_and_replaced(): void
    {
        $this->upload($this->png())->assertOk();
        $first = $this->user->fresh()->profile_image;
        Storage::disk('s3')->assertExists($first);

        $this->upload($this->png())->assertOk();
        $second = $this->user->fresh()->profile_image;

        $this->assertNotSame($first, $second);
        $this->assertSame([$second], Storage::disk('s3')->allFiles()); // 古い画像は残らない
    }

    public function test_image_is_kept_when_only_name_is_changed(): void
    {
        $this->upload($this->png())->assertOk();
        $image = $this->user->fresh()->profile_image;

        $this->patchJson('/profile', ['name' => '新しい名前', 'email' => $this->user->email])->assertOk();

        $this->assertSame($image, $this->user->fresh()->profile_image);
        Storage::disk('s3')->assertExists($image);
    }

    public function test_image_can_be_removed(): void
    {
        $this->upload($this->png())->assertOk();

        $this->patchJson('/profile', ['name' => $this->user->name, 'email' => $this->user->email, 'delete_profile_image' => '1'])
            ->assertOk()->assertJsonPath('profileImageUrl', null);

        $this->assertNull($this->user->fresh()->profile_image);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_non_image_and_too_large_file_are_rejected(): void
    {
        // 名前は画像でも、中身が画像ではないファイル
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, '<?php echo 1;');
        $this->upload(new UploadedFile($path, 'image.png', 'image/png', null, true))->assertJsonValidationErrors('profile_image');
        $this->upload($this->png(2049))->assertJsonValidationErrors('profile_image');

        $this->assertNull($this->user->fresh()->profile_image);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }

    public function test_old_image_is_kept_when_new_image_cannot_be_saved(): void
    {
        $this->user->update(['profile_image' => 'profile_images/old.png']);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->expects('putFileAs')->andReturn(false); // 保存先につながらない
        $disk->allows('url')->andReturn('');
        $disk->expects('delete')->never();
        Storage::set('s3', $disk);

        $this->upload($this->png())->assertServiceUnavailable()->assertJsonPath('success', false);

        $this->assertSame('profile_images/old.png', $this->user->fresh()->profile_image);
    }

    public function test_new_image_is_removed_when_profile_cannot_be_updated(): void
    {
        $this->upload($this->png())->assertOk();
        $image = $this->user->fresh()->profile_image;
        User::updating(fn () => throw new \RuntimeException('更新できない'));

        $this->upload($this->png())->assertServerError();

        $this->assertSame($image, $this->user->fresh()->profile_image);
        $this->assertSame([$image], Storage::disk('s3')->allFiles());
    }

    public function test_image_is_deleted_with_account(): void
    {
        $this->upload($this->png())->assertOk();

        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertDatabaseCount('users', 0);
        $this->assertSame([], Storage::disk('s3')->allFiles());
    }
}
