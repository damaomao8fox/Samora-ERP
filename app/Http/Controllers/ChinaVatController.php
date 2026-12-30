<?php

namespace App\Http\Controllers;

use App\Services\ChinaAccounting\VatRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ChinaVatController extends Controller
{
    public function __construct(private readonly VatRegister $vat)
    {
        $this->middleware(['auth','verified','isAdmin','can:is-verified-admin']);
    }

    public function index(Request $request)
    {
        Gate::authorize('is-verified-admin');
        $data=$request->validate(['book_id'=>['nullable','integer','min:1','exists:cn_books,id'],'month'=>['nullable','date_format:Y-m']]);
        $books=DB::table('cn_books')->where('currency','CNY')->orderBy('id')->get();
        $book=isset($data['book_id'])?$books->firstWhere('id',(int)$data['book_id']):$books->first();
        if (isset($data['book_id'])) abort_unless($book,404);
        $month=$data['month']??now()->format('Y-m');
        $rules=collect(); $totals=[]; $records=null; $reversed=[];
        if ($book) {
            $rules=VatRegister::rules($book->id)->get()->keyBy('id');
            $totals=$this->vat->summary($book->id,$month);
            $records=DB::table('cn_vat_records')->where('book_id',$book->id)->whereBetween('tax_date',[$month.'-01',(new \DateTimeImmutable($month.'-01'))->format('Y-m-t')])
                ->orderByDesc('tax_date')->orderByDesc('id')->simplePaginate(25)->withQueryString();
            $reversed=DB::table('cn_vat_records')->where('book_id',$book->id)->whereIn('reversal_of',$records->pluck('id'))->pluck('reversal_of')->all();
        }
        return response()->view('dashboard.china-vat.index',compact('books','book','month','rules','totals','records','reversed'),200,
            ['Cache-Control'=>'no-store, private','Referrer-Policy'=>'same-origin']);
    }

    public function storeRecord(Request $r)
    {
        Gate::authorize('is-verified-admin');
        $d=$r->validate(['book_id'=>'required|integer|min:1','direction'=>['required',Rule::in(['sale','purchase'])],'tax_date'=>'required|date_format:Y-m-d',
            'reference'=>'required|string|max:96','rule_id'=>'required|integer|min:1','price_mode'=>['required',Rule::in(['gross','net'])],
            'amount'=>'required|string|max:18','invoice_type'=>['required',Rule::in(array_keys(VatRegister::INVOICES))],'invoice_no'=>'nullable|string|max:80',
            'document_tax'=>'nullable|string|max:18','policy_ack'=>'sometimes|boolean','eligible'=>'sometimes|boolean','note'=>'nullable|string|max:240']);
        $this->vat->record((int)$d['book_id'],$d,(int)$r->user()->id);
        return $this->backToBook($d['book_id'],substr($d['tax_date'],0,7),'已登记税务台账；未自动生成会计凭证。');
    }

    public function storeRule(Request $r)
    {
        Gate::authorize('is-verified-admin');
        $d=$r->validate(['book_id'=>'required|integer|min:1','label'=>'required|string|max:120','percent'=>'required|string|max:8',
            'seller_type'=>['required',Rule::in(array_keys(VatRegister::TYPES))],'starts_on'=>'required|date_format:Y-m-d',
            'ends_on'=>'nullable|date_format:Y-m-d','basis'=>'required|string|max:400']);
        $this->vat->addRule((int)$d['book_id'],$d,(int)$r->user()->id);
        return $this->backToBook($d['book_id'],substr($d['starts_on'],0,7),'已添加本账套规则版本，历史记录保持原税额。');
    }

    public function reverseRecord(Request $r,int $record)
    {
        Gate::authorize('is-verified-admin');
        $d=$r->validate(['book_id'=>'required|integer|min:1','reverse_date'=>'required|date_format:Y-m-d','reason'=>'required|string|max:240']);
        $this->vat->reverse((int)$d['book_id'],$record,$d['reverse_date'],$d['reason'],(int)$r->user()->id);
        return $this->backToBook($d['book_id'],substr($d['reverse_date'],0,7),'已登记台账冲销；这不是红字发票。');
    }

    private function backToBook($book,string $month,string $status)
    {
        return redirect()->route('china-vat.index',['book_id'=>$book,'month'=>$month])->with('cn_vat_status',$status);
    }
}
