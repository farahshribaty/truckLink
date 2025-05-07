<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use App\Enums\FileType;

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
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'uploaded_at' => 'datetime',
        'file_type' => 'integer',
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
        'file_type_label',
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
     * Get file type label from enum.
     */
    public function getFileTypeLabelAttribute(): string
    {
        try {
            if (is_numeric($this->file_type)) {
                return FileType::from((int)$this->file_type)->label();
            }
            
            // Legacy string support (for backward compatibility)
            if ($this->file_type === 'commercial_record') {
                return FileType::Commercial_Register->label();
            }
            
            return ucwords(str_replace('_', ' ', $this->file_type));
        } catch (\ValueError $e) {
            return ucwords(str_replace('_', ' ', $this->file_type));
        }
    }

    /**
     * Scope a query to only include files of a specific type.
     */
    public function scopeOfType(Builder $query, $fileType): Builder
    {
        if ($fileType instanceof FileType) {
            return $query->where('file_type', $fileType->value);
        }
        
        return $query->where('file_type', $fileType);
    }

    /**
     * Scope a query to only include commercial register files.
     */
    public function scopeCommercialRegister(Builder $query): Builder
    {
        return $query->where(function($q) {
            $q->where('file_type', FileType::Commercial_Register->value)
              ->orWhere('file_type', 'commercial_record'); // For backward compatibility
        });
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
     * Check if this file is a commercial register.
     */
    public function isCommercialRegister(): bool
    {
        if (is_numeric($this->file_type)) {
            return (int)$this->file_type === FileType::Commercial_Register->value;
        }
        
        return $this->file_type === 'commercial_record';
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
    public static function storeFile(int $factoryUserId, $fileType, $file): self
    {
        // Convert string file type to enum value if needed
        if (!is_numeric($fileType) && $fileType === 'commercial_record') {
            $fileType = FileType::Commercial_Register->value;
        }
        
        // Generate folder path based on file type
        $folderType = is_numeric($fileType) ? 
            strtolower(FileType::from((int)$fileType)->name) : 
            $fileType;
            
        $path = $file->store('factory_files/' . $factoryUserId . '/' . $folderType);
        
        return static::create([
            'factory_user_id' => $factoryUserId,
            'file_type' => $fileType,
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);
    }
}