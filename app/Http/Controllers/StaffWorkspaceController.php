<?php
namespace App\Http\Controllers;

use App\Services\Authorization\PositionAccess;
use App\Services\Inventory\WarehouseInventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StaffWorkspaceController extends Controller
{
    private const TYPES = [
        'sales' => ['permission'=>'sales.view','title'=>'销售单查询','table'=>'sale_invoice','id'=>'sale_invoice_id','date'=>'sale_invoice_date','line'=>'sale_invoice_item','foreign'=>'sale_invoice_id','subtotal'=>'quantity * price_per_unit','warehouse'=>true],
        'purchase' => ['permission'=>'purchase.view','title'=>'采购单查询','table'=>'purchase','id'=>'purchase_id','date'=>'purchase_date','line'=>'purchase_item','foreign'=>'purchase_id','subtotal'=>'purchase_price_total','warehouse'=>true],
        'expense' => ['permission'=>'expense.view','title'=>'费用单查询','table'=>'expense','id'=>'expense_id','date'=>'date','line'=>'expense_item','foreign'=>'expense_id','subtotal'=>'amount','warehouse'=>false],
    ];
    public function __construct(){ $this->middleware(['auth','verified']); }

    public static function menu(): array {
        return [
            ['permission'=>'inventory.warehouses.view','title'=>'仓库与库存流水','description'=>'按授权仓库管理出入库、调拨、盘点','route'=>'inventory.warehouses','parameters'=>[]],
            ['permission'=>'inventory.returns.view','title'=>'销售／采购退货','description'=>'按授权范围查询原单并办理退货','route'=>'inventory.returns.index','parameters'=>[]],
            ['permission'=>'sales.view','title'=>'销售单查询','description'=>'只读访问授权范围内的销售单','route'=>'staff.documents','parameters'=>['kind'=>'sales']],
            ['permission'=>'purchase.view','title'=>'采购单查询','description'=>'只读访问授权范围内的采购单','route'=>'staff.documents','parameters'=>['kind'=>'purchase']],
            ['permission'=>'expense.view','title'=>'费用单查询','description'=>'只读访问授权范围内的费用单','route'=>'staff.documents','parameters'=>['kind'=>'expense']],
        ];
    }
    public static function accessibleMenu($user, PositionAccess $access): array {
        return array_values(array_filter(self::menu(), function(array $item) use ($user,$access) {
            if (!$access->allows($user, $item['permission'])) return false;
            if (in_array($item['permission'],['inventory.returns.view','sales.view','purchase.view'],true)) {
                return $access->allows($user,$item['permission'],[app(WarehouseInventoryService::class)->defaultWarehouseId()]);
            }
            return true;
        }));
    }
    public function index(Request $request, PositionAccess $access): View {
        $menus = self::accessibleMenu($request->user(), $access);
        abort_if(count($menus) === 0, 403, '尚未分配业务岗位权限。');
        return view('staff.index', compact('menus'));
    }
    public function documents(Request $request, string $kind, PositionAccess $access, WarehouseInventoryService $inventory): View {
        $type = self::TYPES[$kind] ?? null;
        abort_unless($type && $access->allows($request->user(), $type['permission']), 403);
        // Current sales and purchase entry flows post to MAIN. Expense rows have owner scope only.
        $warehouseIds = $type['warehouse'] ? [$inventory->defaultWarehouseId()] : [];
        abort_unless($access->allows($request->user(), $type['permission'], $warehouseIds),403);
        $owners = $access->allowedOwnerIds($request->user(), $type['permission'], $warehouseIds);
        $query = DB::table($type['table'].' as d')->whereNull('d.deleted_at');
        if ($owners !== null) { $query->whereIn('d.creator_id', $owners); }
        $lineQuery = DB::table($type['line'].' as l')
            ->whereColumn('l.'.$type['foreign'], 'd.'.$type['id'])->whereNull('l.deleted_at')
            ->selectRaw('COALESCE(SUM('.$type['subtotal'].'),0)');
        $documents = $query->select('d.'.$type['id'].' as id', 'd.'.$type['date'].' as date', 'd.creation_status','d.payment_status')
            ->selectSub($lineQuery,'subtotal')->orderByDesc('d.'.$type['id'])->paginate(20);
        $title=$type['title'];
        return view('staff.documents',compact('documents','title','type'));
    }
}
