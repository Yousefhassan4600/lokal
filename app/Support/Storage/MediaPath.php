<?php
namespace App\Support\Storage;
use Illuminate\Database\Eloquent\Model;
class MediaPath {
 public static function forRecord(string $directory, ?Model $record = null): string { return trim($directory, '/'); }
 public static function forStore(mixed $unused, string $directory): string { return trim($directory, '/'); }
}
