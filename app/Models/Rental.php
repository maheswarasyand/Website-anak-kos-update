<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
class Rental extends Model
{
    protected $fillable = ['user_id','room_id','kos_name','room_name','monthly_price','move_in','status','reviewed_by','reviewed_at'];
    protected $casts = ['move_in'=>'date','monthly_price'=>'integer','reviewed_at'=>'datetime'];
    public const LABELS = ['pending'=>'Menunggu persetujuan','active'=>'Sewa aktif','rejected'=>'Ditolak','cancelled'=>'Dibatalkan','closed'=>'Selesai'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function invoices(): HasMany { return $this->hasMany(RentalInvoice::class); }
}
