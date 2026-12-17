<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class RentalPaymentReport extends Model
{
    protected $fillable = ['reference','paid_on','status','reviewed_by','reviewed_at','review_note'];
    protected $casts = ['paid_on'=>'date','reviewed_at'=>'datetime'];
    public const LABELS = ['pending'=>'Menunggu verifikasi','accepted'=>'Diterima','rejected'=>'Ditolak'];
    public function invoice(): BelongsTo { return $this->belongsTo(RentalInvoice::class,'rental_invoice_id'); }
}
