<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class RecruitmentLead extends Model
{
    public const SOURCE = 'recruitment_landing';

    public const REGISTRATION_ID_PATTERN = 'LGA-(?:[A-Z0-9]+(?:-[A-Z0-9]+)*-)?[1-9][0-9]{0,19}';

    protected $fillable = [
        'registration_code',
        'source',
        'source_slug',
        'source_url',
        'full_name',
        'phone_number',
        'domicile',
        'activity',
        'interest',
        'consented_at',
        'whatsapp_consent',
        'whatsapp_consented_at',
        'whatsapp_consent_version',
        'whatsapp_consent_revoked_at',
        'seminar_id',
        'seminar_name',
        'batch_id',
        'batch_starts_at',
        'grow_ad_placement_id',
        'event_payment_status',
        'event_paid_at',
        'event_checkout_id',
    ];

    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime', 'event_paid_at' => 'datetime',
            'whatsapp_consent' => 'boolean', 'whatsapp_consented_at' => 'datetime',
            'whatsapp_consent_revoked_at' => 'datetime', 'batch_starts_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function eventPayments(): HasMany
    {
        return $this->hasMany(RecruitmentEventPayment::class);
    }

    public function latestEventPayment(): HasOne
    {
        return $this->hasOne(RecruitmentEventPayment::class)->latestOfMany();
    }

    public function crmWebhookDeliveries(): HasMany
    {
        return $this->hasMany(CrmWebhookDelivery::class);
    }

    public function growAdPlacement(): BelongsTo
    {
        return $this->belongsTo(GrowAdPlacement::class);
    }

    public function scopeRegisteredForEvent(Builder $query): Builder
    {
        return $query->where(fn (Builder $query) => $query->whereNull('event_checkout_id')->orWhere('event_payment_status', 'paid'));
    }

    public function scopeWithRegistrationId(Builder $query, string $registration): Builder
    {
        if (preg_match('/\ALGA-([1-9][0-9]{0,19})\z/', $registration, $matches)) {
            return $query->whereNull('registration_code')->whereKey($matches[1]);
        }

        return $query->where('registration_code', $registration);
    }

    public function scopeVisibleInGrowAdCampaign(Builder $query, GrowAdCampaign $campaign): Builder
    {
        return $query->where('owner_user_id', $campaign->user_id)->where('source', self::SOURCE)
            ->where(fn (Builder $query) => $query
                ->whereIn('grow_ad_placement_id', $campaign->placements->pluck('id'))
                ->orWhere(fn (Builder $direct) => $direct->whereNull('grow_ad_placement_id')->where('event_payment_status', 'paid')));
    }

    public function isRegisteredForEvent(): bool
    {
        return $this->event_checkout_id === null || $this->event_payment_status === 'paid';
    }

    public static function normalizePhoneNumber(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }

    public function getWhatsappUrlAttribute(): string
    {
        return 'https://wa.me/'.$this->phone_number;
    }

    public function registrationId(): string
    {
        return $this->registration_code ?? 'LGA-'.$this->id;
    }

    public static function nextRegistrationCode(?string $ownerDstCode): ?string
    {
        $dstCode = trim(preg_replace('/[^A-Z0-9]+/', '-', strtoupper((string) $ownerDstCode)), '-');
        if ($dstCode === '') {
            return null;
        }

        // The registration transaction holds the sequence row lock until the lead and its CRM event commit.
        $sequence = DB::table('recruitment_registration_sequences');
        $sequence->upsert(
            [['dst_code' => $dstCode, 'last_number' => 1]],
            ['dst_code'],
            ['last_number' => DB::raw('recruitment_registration_sequences.last_number + 1')],
        );
        $number = $sequence->where('dst_code', $dstCode)->value('last_number');

        return 'LGA-'.$dstCode.'-'.$number;
    }

    public function continuePaymentUrl(): ?string
    {
        if (! $this->event_checkout_id || in_array($this->event_payment_status, ['paid', 'refunded'], true)) {
            return null;
        }

        // Use the configured Academy origin rather than the incoming Host header.
        return rtrim((string) config('app.url'), '/')
            .route('subscriber-recruitment.payment.show', [$this->source_slug, $this->event_checkout_id], false);
    }

    public function paymentFollowupWhatsappUrl(): ?string
    {
        $url = $this->continuePaymentUrl();
        if ($url === null) {
            return null;
        }

        $message = 'Halo '.$this->full_name.", pendaftaran seminar Anda sudah kami terima. Silakan lanjutkan pembayaran melalui link berikut:\n\n"
            .$url."\n\nKode pendaftaran: ".$this->registrationId();

        return $this->whatsapp_url.'?text='.rawurlencode($message);
    }
}
