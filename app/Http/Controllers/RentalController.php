<?php
namespace App\Http\Controllers;

use App\Models\{Rental, RentalInvoice, RentalPaymentReport, Room};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RentalController extends Controller
{
    private function ensure(bool $condition, string $message): void
    {
        if (!$condition) throw ValidationException::withMessages(['rental'=>$message]);
    }
    private function admin(Request $request): void { abort_unless($request->user()->is_admin, 403); }
    public function index(Request $request)
    {
        $rentals = Rental::where('user_id',$request->user()->id)->with(['invoices'=>fn($q)=>$q->latest('period'),'invoices.reports'=>fn($q)=>$q->latest('id')])->latest('id')->paginate(8);
        return view('rentals.index', compact('rentals'));
    }
    public function create(Room $room)
    {
        $room->load('kos');
        abort_unless($room->kos->is_active && !$room->kos->isSampleListing() && $room->status === 'tersedia' && $room->price > 0, 404);
        return view('rentals.create', compact('room'));
    }
    public function store(Request $request, Room $room)
    {
        $data = $request->validate(['move_in'=>['required','date_format:Y-m-d','after_or_equal:today']]);
        DB::transaction(function () use ($request,$room,$data) {
            $locked = Room::query()->lockForUpdate()->findOrFail($room->id);
            $kos = $locked->kos;
            $this->ensure($kos->is_active && !$kos->isSampleListing() && $locked->status === 'tersedia' && $locked->price > 0,'Kamar tidak dapat diajukan.');
            $this->ensure(!Rental::where('room_id',$locked->id)->where('status','active')->exists(),'Kamar sudah memiliki sewa aktif.');
            $this->ensure(!Rental::where('room_id',$locked->id)->where('user_id',$request->user()->id)->whereIn('status',['pending','active'])->exists(),'Kamu sudah memiliki pengajuan untuk kamar ini.');
            Rental::create(['user_id'=>$request->user()->id,'room_id'=>$locked->id,'kos_name'=>$kos->name,'room_name'=>$locked->name,'monthly_price'=>$locked->price,'move_in'=>$data['move_in'],'status'=>'pending']);
        },3);
        return redirect()->route('rentals.index')->with('rental_success','Pengajuan terkirim. Belum ada pembayaran atau reservasi yang dikonfirmasi.');
    }
    public function cancel(Request $request, Rental $rental)
    {
        abort_unless((int) $rental->user_id === (int) $request->user()->id,403);
        DB::transaction(function () use ($rental) {
            $locked=Rental::lockForUpdate()->findOrFail($rental->id);
            $this->ensure($locked->status==='pending','Hanya pengajuan yang menunggu dapat dibatalkan.');
            $locked->update(['status'=>'cancelled']);
        },3);
        return back()->with('rental_success','Pengajuan dibatalkan.');
    }
    public function report(Request $request, RentalInvoice $invoice)
    {
        abort_unless((int) $invoice->rental->user_id === (int) $request->user()->id,403);
        $data=$request->validate(['reference'=>['required','string','max:100'],'paid_on'=>['required','date_format:Y-m-d','before_or_equal:today']]);
        DB::transaction(function () use ($invoice,$data) {
            $rental = Rental::lockForUpdate()->findOrFail($invoice->rental_id);
            $locked=RentalInvoice::lockForUpdate()->findOrFail($invoice->id);
            $this->ensure($locked->status==='unpaid' && $rental->status==='active','Tagihan tidak dapat dilaporkan saat ini.');
            $locked->reports()->create($data+['status'=>'pending']);
            $locked->update(['status'=>'review']);
        },3);
        return back()->with('rental_success','Laporan diterima. Status belum lunas sampai diverifikasi admin.');
    }
    public function manage(Request $request)
    {
        $this->admin($request);
        $rentals=Rental::with(['user','invoices'=>fn($q)=>$q->latest('period'),'invoices.reports'=>fn($q)=>$q->latest('id')])->latest('id')->paginate(12);
        return view('rentals.manage',compact('rentals'));
    }
    public function decide(Request $request, Rental $rental)
    {
        $this->admin($request);
        $data=$request->validate(['decision'=>'required|in:approve,reject,close']);
        DB::transaction(function () use ($request,$rental,$data) {
            // Always lock room before rental to serialize competing approvals.
            $room=Room::lockForUpdate()->findOrFail($rental->room_id);
            $locked=Rental::lockForUpdate()->findOrFail($rental->id);
            $decision=$data['decision'];
            $audit=['reviewed_by'=>$request->user()->id,'reviewed_at'=>now()];
            if ($decision==='close') {
                $this->ensure($locked->status==='active' && !$locked->invoices()->where('status','!=','paid')->exists(),'Selesaikan seluruh tagihan sebelum menutup sewa.');
                $locked->update(['status'=>'closed']+$audit);
                $room->update(['status'=>'tersedia']);
                return;
            }
            $this->ensure($locked->status==='pending','Pengajuan sudah diproses.');
            if ($decision==='reject') { $locked->update(['status'=>'rejected']+$audit); return; }
            $this->ensure($room->status==='tersedia' && $room->kos->is_active && !$room->kos->isSampleListing() && !Rental::where('room_id',$room->id)->where('status','active')->exists(),'Kamar sudah tidak tersedia.');
            $this->ensure($locked->monthly_price===$room->price && $locked->move_in->gte(today()),'Harga atau tanggal berubah. Tolak pengajuan dan minta pengajuan baru.');
            $locked->update(['status'=>'active']+$audit);
            $room->update(['status'=>'terisi']);
            $locked->invoices()->create(['period'=>$locked->move_in->copy()->startOfMonth(),'due_date'=>$locked->move_in,'amount'=>$locked->monthly_price,'status'=>'unpaid']);
        },3);
        return back()->with('rental_success','Status sewa diperbarui.');
    }
    public function issue(Request $request, Rental $rental)
    {
        $this->admin($request);
        $data = $request->validate(['last_invoice_id' => ['required', 'integer', 'min:1']]);
        DB::transaction(function () use ($rental, $data) {
            $locked=Rental::lockForUpdate()->findOrFail($rental->id);
            $this->ensure($locked->status==='active','Sewa tidak aktif.');
            $last=$locked->invoices()->latest('period')->firstOrFail();
            $this->ensure($last->id === (int) $data['last_invoice_id'], 'Tagihan sudah berubah. Muat ulang halaman sebelum menerbitkan tagihan berikutnya.');
            $period=$last->period->copy()->addMonthNoOverflow()->startOfMonth();
            $this->ensure($period->lte(now()->startOfMonth()->addMonth()),'Tagihan hanya dapat diterbitkan hingga bulan depan.');
            $due=$period->copy()->addDays(min($locked->move_in->day,$period->daysInMonth)-1);
            $locked->invoices()->create(['period'=>$period,'due_date'=>$due,'amount'=>$locked->monthly_price,'status'=>'unpaid']);
        },3);
        return back()->with('rental_success','Tagihan bulan berikutnya diterbitkan.');
    }
    public function verify(Request $request, RentalInvoice $invoice, RentalPaymentReport $report)
    {
        $this->admin($request);
        $data=$request->validate(['decision'=>'required|in:accept,reject','review_note'=>'required_if:decision,reject|nullable|string|max:300']);
        DB::transaction(function () use ($request,$invoice,$report,$data) {
            $rental = Rental::lockForUpdate()->findOrFail($invoice->rental_id);
            $locked=RentalInvoice::lockForUpdate()->findOrFail($invoice->id);
            $this->ensure($rental->status === 'active', 'Sewa tidak aktif.');
            $entry=$locked->reports()->lockForUpdate()->findOrFail($report->id);
            $this->ensure($locked->status==='review' && $entry->status==='pending','Laporan sudah diproses.');
            $accepted=$data['decision']==='accept';
            $entry->update(['status'=>$accepted?'accepted':'rejected','review_note'=>$data['review_note']??null,'reviewed_by'=>$request->user()->id,'reviewed_at'=>now()]);
            $locked->update(['status'=>$accepted?'paid':'unpaid','paid_at'=>$accepted?now():null]);
        },3);
        return back()->with('rental_success','Hasil verifikasi disimpan.');
    }
}
