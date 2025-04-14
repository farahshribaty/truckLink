<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class FactoryFile extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'factory_files';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'factory_user_id',
        'file_type',
        'file_path',
        'uploaded_at',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'file_url',
        'file_size',
        'file_extension',
    ];

    /**
     * Get the factory user that owns the file.
     */
    public function factoryUser(): BelongsTo
    {
        return $this->belongsTo(FactoryUser::class, 'factory_user_id');
    }

    /**
     * Get the file URL attribute.
     */
    public function getFileUrlAttribute(): ?string
    {
        if ($this->file_path) {
            return Storage::url($this->file_path);
        }
        
        return null;
    }

    /**
     * Get the file size in a human-readable format.
     */
    public function getFileSizeAttribute(): ?string
    {
        if ($this->file_path && Storage::exists($this->file_path)) {
            $bytes = Storage::size($this->file_path);
            $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
            
            for ($i = 0; $bytes > 1024; $i++) {
                $bytes /= 1024;
            }
            
            return round($bytes, 2) . ' ' . $units[$i];
        }
        
        return null;
    }

    /**
     * Get file extension.
     */
    public function getFileExtensionAttribute(): ?string
    {
        if ($this->file_path) {
            return pathinfo($this->file_path, PATHINFO_EXTENSION);
        }
        
        return null;
    }

    /**
     * Scope a query to only include files of a specific type.
     */
    public function scopeOfType(Builder $query, string $fileType): Builder
    {
        return $query->where('file_type', $fileType);
    }

    /**
     * Scope a query to only include files for a specific user.
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('factory_user_id', $userId);
    }

    /**
     * Scope a query to only include recently uploaded files.
     */
    public function scopeRecentlyUploaded(Builder $query, int $days = 7): Builder
    {
        return $query->where('uploaded_at', '>=', now()->subDays($days));
    }

    /**
     * Delete the file from storage when the model is deleted.
     */
    protected static function booted(): void
    {
        static::deleting(function (self $factoryFile) {
            if (Storage::exists($factoryFile->file_path)) {
                Storage::delete($factoryFile->file_path);
            }
        });
    }

    /**
     * Store a new file.
     */
    public static function storeFile(int $factoryUserId, string $fileType, $file): self
    {
        $path = $file->store('factory_files/' . $factoryUserId);
        
        return static::create([
            'factory_user_id' => $factoryUserId,
            'file_type' => $fileType,
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);
    }
}