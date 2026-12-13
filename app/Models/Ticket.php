<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Ticket extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_VALID = 'valid';
    public const STATUS_USED = 'used';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'participation_id',
        'ticket_number',
        'reference',
        'qr_token_hash',
        'status',
        'issued_at',
    ];

    protected $casts = [
        'ticket_number' => 'integer',
        'issued_at' => 'datetime',
        'access_token' => 'encrypted',
        'qr_token' => 'encrypted',
    ];

    // Ne jamais exposer qr_token_hash dans une réponse publique.
    protected $hidden = [
        'qr_token_hash',
        'qr_token',
        'access_token',
        'access_token_hash',
    ];

    public function participation(): BelongsTo
    {
        return $this->belongsTo(Participation::class);
    }

    public function whatsappDelivery(): HasOne
    {
        return $this->hasOne(WhatsappDelivery::class);
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }

    // Le visiteur peut voir et enregistrer son billet dès l'inscription (QR et PDF), même en attente.
    public function isPresentable(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_VALID], true)
            && in_array($this->participation->status, [Participation::STATUS_PENDING, Participation::STATUS_CONFIRMED], true);
    }

    // Seul un billet validé par l'équipe permet l'entrée.
    public function isActive(): bool
    {
        return $this->status === self::STATUS_VALID
            && $this->participation->status === Participation::STATUS_CONFIRMED;
    }
}