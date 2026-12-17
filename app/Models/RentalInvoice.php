<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class RentalInvoice extends Model
{
    protected $fillable = ['period','due_date','amount','status','paid_at'];
    protected $casts = ['period'=>'date','due_date'=>'date','amount'=>'integer','paid_at'=>'datetime'];
    public const LABELS = ['unpaid'=>'Belum lunas','review'=>'Menunggu verifikasi','paid'=>'Lunas'];
    public function rental(): BelongsTo { return $this->belongsTo(Rental::class); }
    public function reports(): HasMany { return $this->hasMany(RentalPaymentReport::class); }
}
