<?php

namespace App\Actions\Comments;

use App\Models\Book;
use App\Models\BookComment;
use App\Models\CommentPhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Saves a comment with its photos. Every photo is drawn again, which removes the location and camera data
 * that phones put into the file.
 */
class StoreCommentAction
{
    private const int MAX_EDGE = 1600;

    private const int QUALITY = 82;

    /**
     * @param  list<UploadedFile>  $photos
     */
    public function handle(User $user, Book $book, string $body, array $photos): BookComment
    {
        $stored = [];

        try {
            foreach ($photos as $index => $photo) {
                $stored[] = $this->store($photo, $index);
            }

            return DB::transaction(function () use ($user, $book, $body, $stored): BookComment {
                $comment = BookComment::query()->create(['user_id' => $user->id, 'book_id' => $book->id, 'body' => $body]);

                foreach ($stored as $photo) {
                    $comment->photos()->create([...$photo, 'approved_at' => $user->photos_trusted_at === null ? null : now()]);
                }

                if ($stored !== [] && $user->community_rules_accepted_at === null) {
                    $user->forceFill(['community_rules_accepted_at' => now()])->save();
                }

                return $comment->setRelation('user', $user);
            });
        } catch (Throwable $exception) {
            Storage::disk(CommentPhoto::DISK)->delete(array_column($stored, 'path'));

            throw $exception;
        }
    }

    /**
     * @return array{path: string, width: int, height: int}
     */
    private function store(UploadedFile $photo, int $index): array
    {
        $image = @imagecreatefromstring((string) $photo->get());

        if ($image === false) {
            throw ValidationException::withMessages(["photos.{$index}" => __('Foto ini tidak bisa dibaca.')]);
        }

        $image = $this->upright($image, $photo);
        $scale = min(1, self::MAX_EDGE / max(imagesx($image), imagesy($image)));
        $width = max(1, (int) round(imagesx($image) * $scale));
        $height = max(1, (int) round(imagesy($image) * $scale));
        $canvas = imagecreatetruecolor($width, $height);

        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        ob_start();
        imagewebp($canvas, null, self::QUALITY);
        $path = 'comment-photos/'.Str::uuid().'.webp';

        if (! Storage::disk(CommentPhoto::DISK)->put($path, (string) ob_get_clean())) {
            throw ValidationException::withMessages(["photos.{$index}" => __('Foto ini tidak bisa disimpan.')]);
        }

        return ['path' => $path, 'width' => $width, 'height' => $height];
    }

    /**
     * Phones save photos as the sensor sees them and only note which way is up.
     */
    private function upright(\GdImage $image, UploadedFile $photo): \GdImage
    {
        if ($photo->getMimeType() !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($photo->getPathname());
        $degrees = match (is_array($exif) ? ($exif['Orientation'] ?? 1) : 1) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };

        return $degrees === 0 ? $image : (imagerotate($image, $degrees, 0) ?: $image);
    }
}
