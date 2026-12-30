<?php

namespace App\Http\Controllers;

use App\Services\ChinaAccounting\FinancialReports;
use App\Services\ChinaAccounting\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ChinaAccountingController extends Controller
{
    public function __construct(private LedgerService $ledger, private FinancialReports $reports)
    {
        $this->middleware(['auth','verified','isAdmin','can:is-verified-admin']);
    }

    private function screen(string $view, array $data)
    {
        return response()->view('dashboard.china-accounting.'.$view,$data,200,
            ['Cache-Control'=>'no-store, private','Referrer-Policy'=>'same-origin']);
    }

    public function index()
    {
        Gate::authorize('is-verified-admin');
        return $this->screen('index',['books'=>DB::table('cn_books')->orderBy('id')->simplePaginate(30)]);
    }

    public function storeBook(Request $r)
    {
        Gate::authorize('is-verified-admin');
        $d=$r->validate(['name'=>'required|string|max:100','taxpayer_type'=>['required',Rule::in(['small','general'])],
            'start_date'=>'required|date_format:Y-m-d']);
        $book=$this->ledger->createBook($d['name'],$d['taxpayer_type'],$d['start_date'],(int)$r->user()->id);
        return $this->go($book,substr($d['start_date'],0,7),'已建立独立人民币账套。');
    }

    public function show(Request $r, int $book)
    {
        Gate::authorize('is-verified-admin');
        $b=$this->book($book);
        $d=$r->validate(['period'=>'sometimes|required|date_format:Y-m','voucher'=>'sometimes|required|integer|min:1',
            'account_code'=>'sometimes|required|string|max:40']);
        $period=$d['period'] ?? max(substr($b->start_date,0,7),now()->format('Y-m'));
        $from=$period.'-01'; $to=(new \DateTimeImmutable($from))->format('Y-m-t');
        if ($from<$b->start_date) abort(422,'所选期间早于启用日期。');
        $accounts=DB::table('cn_accounts')->where('book_id',$book)->orderBy('code')->get();
        $vouchers=DB::table('cn_vouchers')->where('book_id',$book)->where('period',$period)
            ->orderByDesc('voucher_date')->orderByDesc('id')->simplePaginate(20,['*'],'voucher_page')->withQueryString();
        $detail=$lines=$detailRows=null;
        if (isset($d['voucher'])) {
            $detail=DB::table('cn_vouchers')->where('book_id',$book)->where('id',$d['voucher'])->first();
            abort_unless($detail,404);
            $lines=DB::table('cn_voucher_lines as l')->join('cn_accounts as a','a.id','=','l.account_id')
                ->where('a.book_id',$book)->where('l.voucher_id',$detail->id)->orderBy('l.id')
                ->get(['a.code','a.name','l.debit_cents','l.credit_cents','l.partner']);
        }
        $code=$d['account_code'] ?? null;
        if ($code !== null) {
            abort_unless($accounts->contains(fn($a)=>(string)$a->code===$code),404);
            $detailRows=$this->reports->ledger($book,$from,$to,$code);
        }
        $trial=$this->ledger->trialBalance($book,$from,$to);
        return $this->screen('show',compact('b','accounts','period','vouchers','detail','lines','trial','detailRows','code')+[
            'closed'=>DB::table('cn_periods')->where('book_id',$book)->where('period',$period)->value('status')==='closed',
            'balance'=>$this->reports->balances($trial),'profit'=>$this->reports->profit($book,$from,$to),
            'partners'=>$this->reports->partners($book,$to),'requestKey'=>(string)Str::uuid(),
        ]);
    }

    public function storeVoucher(Request $r,int $book)
    {
        Gate::authorize('is-verified-admin'); $this->book($book);
        $d=$r->validate(['voucher_date'=>'required|date_format:Y-m-d','summary'=>'required|string|max:160',
            'entry_mode'=>['required',Rule::in(['manual','opening','receipt','payment','sales_cost'])],
            'request_key'=>'required|uuid','source_ref'=>'nullable|string|max:60',
            'partner'=>'nullable|string|max:100','amount'=>'nullable|string|max:16','lines'=>'nullable|array|list|max:60',
            'lines.*'=>'array:account_code,debit,credit,partner','lines.*.account_code'=>'nullable|string|max:40',
            'lines.*.debit'=>'nullable|string|max:16','lines.*.credit'=>'nullable|string|max:16','lines.*.partner'=>'nullable|string|max:100']);
        $mode=$d['entry_mode']; $lines=[]; $source='ui:'.$d['request_key']; $kind=$mode;
        if (in_array($mode,['receipt','payment','sales_cost'],true)) {
            $ref=trim($d['source_ref'] ?? ''); $partner=trim($d['partner'] ?? '');
            if ($ref==='') throw ValidationException::withMessages(['source_ref'=>'业务模板必须填写唯一业务流水号（同一单分次收付款请分开编号）。']);
            if ($mode!=='sales_cost' && $partner==='') throw ValidationException::withMessages(['partner'=>'收付款请填写对应的客户或供应商。']);
            $amount=FinancialReports::cents($d['amount'] ?? null);
            if ($amount<1) throw ValidationException::withMessages(['amount'=>'模板金额必须大于零。']);
            [$debit,$credit]=match($mode){'receipt'=>['1002','1122'],'payment'=>['2202','1002'],'sales_cost'=>['5401','1405']};
            $lines=[['account_code'=>$debit,'debit_cents'=>$amount,'credit_cents'=>0,'partner'=>$mode==='payment'?$partner:null],
                    ['account_code'=>$credit,'debit_cents'=>0,'credit_cents'=>$amount,'partner'=>$mode==='receipt'?$partner:null]];
            $source='ui:'.$mode.':'.$ref; $kind='business';
        } else {
            foreach ($d['lines'] ?? [] as $line) {
                $code=$line['account_code'] ?? ''; $partner=trim($line['partner'] ?? '');
                $dr=FinancialReports::cents($line['debit'] ?? null); $cr=FinancialReports::cents($line['credit'] ?? null);
                if ($code==='' && !$dr && !$cr && $partner==='') continue;
                $lines[]=['account_code'=>$code,'debit_cents'=>$dr,'credit_cents'=>$cr,'partner'=>$partner===''?null:$partner];
            }
        }
        $id=$this->ledger->createDraft($book,$d['voucher_date'],$d['summary'],$lines,(int)$r->user()->id,$source,$kind);
        return $this->go($book,substr($d['voucher_date'],0,7),'凭证已登记；草稿不影响账簿和报表。',$id);
    }

    public function transition(Request $r,int $book,int $voucher,string $action)
    {
        Gate::authorize('is-verified-admin'); $this->book($book);
        $v=DB::table('cn_vouchers')->where('book_id',$book)->where('id',$voucher)->first();
        abort_unless($v,404); $actor=(int)$r->user()->id; $period=$v->period;
        switch ($action) {
            case 'review': $this->ledger->review($book,$voucher,$actor); $notice='已审核，尚未记账。'; break;
            case 'post': $this->ledger->post($book,$voucher,$actor); $notice='已记账，可在报表核对。'; break;
            case 'void': $this->ledger->voidDraft($book,$voucher,$actor); $notice='草稿已作废，原始记录保留。'; break;
            case 'reverse':
                $d=$r->validate(['reversal_date'=>'required|date_format:Y-m-d','reason'=>'required|string|max:120']);
                $voucher=$this->ledger->reverse($book,$voucher,$d['reversal_date'],$d['reason'],$actor);
                $period=substr($d['reversal_date'],0,7); $notice='已生成冲销草稿，须另行审核、记账。'; break;
            default: abort(404);
        }
        return $this->go($book,$period,$notice,$voucher);
    }

    public function close(Request $r,int $book)
    {
        Gate::authorize('is-verified-admin'); $this->book($book);
        $d=$r->validate(['period'=>'required|date_format:Y-m','confirm'=>'accepted'],
            ['confirm.accepted'=>'确认核对完毕后才能结账。']);
        $this->ledger->closePeriod($book,$d['period'],(int)$r->user()->id);
        return $this->go($book,$d['period'],'本期已封账，不再接受记账变更。');
    }

    private function book(int $book)
    {
        $b=DB::table('cn_books')->where('id',$book)->first(); abort_unless($b,404); return $b;
    }

    private function go(int $book,string $period,string $notice,?int $id=null)
    {
        $params=['book'=>$book,'period'=>$period]; if ($id!==null) $params['voucher']=$id;
        return redirect()->route('cn.accounting.show',$params)->with('cn_notice',$notice);
    }
}
