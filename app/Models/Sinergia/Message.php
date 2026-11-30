<?php

namespace App\Models\Sinergia;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Message extends Model
{
    protected $table = 'sinergia_messages';

    protected $fillable = [
        'conversation_id',
        'user_id',
        'body',
        'attachment_path',
        'is_system',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isSystem(): bool
    {
        return (bool) $this->is_system;
    }

    public function hasAttachment(): bool
    {
        return filled($this->attachment_path);
    }

    public function attachmentUrl(): ?string
    {
        if (! $this->hasAttachment()) {
            return null;
        }

        return asset('storage/'.$this->attachment_path);
    }

    public function attachmentName(): string
    {
        return basename((string) $this->attachment_path);
    }

    public function isImageAttachment(): bool
    {
        if (! $this->hasAttachment()) {
            return false;
        }

        return in_array(
            strtolower(pathinfo($this->attachment_path, PATHINFO_EXTENSION)),
            ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'],
            true
        );
    }

    public function attachmentLabel(): string
    {
        $name = $this->attachmentName();
        $ext = strtoupper((string) pathinfo($name, PATHINFO_EXTENSION));

        return $ext !== '' ? Str::upper($ext).' · '.$name : $name;
    }
}
