<?php
namespace App\Http\Controllers\dealer_reports;

use App\Helpers\ConfigurationHelper;
use App\Helpers\TaskHelper;
use App\Http\Controllers\RootController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class DealerSalesBonusDeliveryDetailsReportController extends RootController
{
    public $api_url = 'dealer_reports/dealer_sales_bonus_delivery_details';
    public $permissions;

    public function __construct()
    {
        parent::__construct();
        $this->permissions = TaskHelper::getPermissions($this->api_url, $this->user);
    }

    public function initialize(): JsonResponse
    {
        if ($this->permissions->action_0 == 1) {
            $response = [];
            $response['error'] ='';
            $response['permissions']=$this->permissions;
            $response['hidden_columns']=TaskHelper::getHiddenColumns($this->api_url,$this->user);


            $response['location_parts'] = DB::table(TABLE_LOCATION_PARTS)
                ->select('id', 'name', 'status')
                ->orderBy('name', 'ASC')
                ->get();
            $response['location_areas'] = DB::table(TABLE_LOCATION_AREAS)
                ->select('id', 'name','part_id', 'status')
                ->orderBy('name', 'ASC')
                ->get();
            $response['location_territories'] = DB::table(TABLE_LOCATION_TERRITORIES)
                ->select('id', 'name','area_id', 'status')
                ->orderBy('name', 'ASC')
                ->get();
            $response['distributors'] = DB::table(TABLE_DISTRIBUTORS)
                ->select('id', 'name','territory_id', 'status')
                ->orderBy('name', 'ASC')
                ->get();
            $response['dealers'] = DB::table(TABLE_DEALERS)
                ->select('id', 'name','distributor_id', 'status')
                ->orderBy('name', 'ASC')
                ->get();
            $response['crops'] = DB::table(TABLE_CROPS)
                ->select('id', 'name', 'status')
                ->orderBy('ordering', 'ASC')
                ->orderBy('id', 'ASC')
                ->get();
            $response['crop_types'] = DB::table(TABLE_CROP_TYPES.' as crop_types')
                ->select('crop_types.*')
                ->join(TABLE_CROPS.' as crops', 'crops.id', '=', 'crop_types.crop_id')
                ->addSelect('crops.name as crop_name')
                ->orderBy('crops.ordering', 'ASC')
                ->orderBy('crops.id', 'ASC')
                ->orderBy('crop_types.ordering', 'ASC')
                ->orderBy('crop_types.id', 'ASC')
                ->get();
            $response['pack_sizes'] = DB::table(TABLE_PACK_SIZES.' as ps')
                ->select('ps.id', 'ps.name','ps.variety_id', 'ps.status','ps.value')
                ->join(TABLE_VARIETIES.' as varieties', 'varieties.id', '=', 'ps.variety_id')
                ->addSelect('varieties.name as variety_name')
                ->join(TABLE_CROP_TYPES.' as crop_types', 'crop_types.id', '=', 'varieties.crop_type_id')
                ->addSelect('crop_types.name as type_name')
                ->join(TABLE_CROPS.' as crops', 'crops.id', '=', 'crop_types.crop_id')
                ->addSelect('crops.name as crop_name')
                ->orderBy('crops.ordering', 'ASC')
                ->orderBy('crop_types.ordering', 'ASC')
                ->orderBy('varieties.ordering', 'ASC')
                ->orderBy('ps.ordering', 'ASC')
                ->get();
            $response['bonus_setup'] = DB::table(TABLE_DEALER_PRODUCT_BONUS_SETUP)
                ->select('id', 'crop_id', 'crop_type_ids', 'quantity')
                ->orderBy('ordering', 'ASC')
                ->get();
            $response['user_locations']=['part_id'=>$this->user->part_id,'area_id'=>$this->user->area_id,'territory_id'=>$this->user->territory_id];
            return response()->json($response);
        } else {
            return response()->json(['error' => 'ACCESS_DENIED', 'messages' => __('You do not have access on this page')]);
        }
    }

    public function getItems(Request $request): JsonResponse
    {
        if ($this->permissions->action_0 == 1) {
            $response = [];
            $response['error'] ='';
            $options = $request->input('options');
            //$start_date=($options['fiscal_year']).'-'.ConfigurationHelper::getCurrentFiscalYearStartingMonth().'-01';
            //$end_date=($options['fiscal_year']+1).'-'.ConfigurationHelper::getCurrentFiscalYearStartingMonth().'-01';

            $start_date=$options['sales_from'];
            $end_date=$options['sales_to'];
            //initialize items start
            $items=[];
            $dealers_ids=[];
            $dealers_data=[];
            $query=DB::table(TABLE_DEALERS.' as dealers');
            $query->select('dealers.*');
            $query->join(TABLE_DISTRIBUTORS.' as d', 'd.id', '=', 'dealers.distributor_id');
            $query->addSelect('d.name as distributor_name');
            $query->join(TABLE_LOCATION_TERRITORIES.' as territories', 'territories.id', '=', 'd.territory_id');
            $query->addSelect('territories.name as territory_name','territories.id as territory_id');
            $query->join(TABLE_LOCATION_AREAS.' as areas', 'areas.id', '=', 'territories.area_id');
            $query->addSelect('areas.name as area_name','areas.id as area_id');
            $query->join(TABLE_LOCATION_PARTS.' as parts', 'parts.id', '=', 'areas.part_id');
            $query->addSelect('parts.name as part_name','parts.id as part_id');

            if($options['part_id']>0){
                $query->where('parts.id','=',$options['part_id']);
                if($options['area_id']>0){
                    $query->where('areas.id','=',$options['area_id']);
                    if($options['territory_id']>0){
                        $query->where('territories.id','=',$options['territory_id']);
                        if($options['distributor_id']>0){
                            $query->where('d.id','=',$options['distributor_id']);
                            if($options['dealer_id']>0){
                                $query->where('dealers.id','=',$options['dealer_id']);
                            }
                        }
                    }
                }
            }
            if($options['status']!='All'){
                $query->where('dealers.status','=',$options['status']);
            }
            $query->orderBy('parts.name', 'ASC');
            $query->orderBy('areas.name', 'ASC');
            $query->orderBy('territories.name', 'ASC');
            $query->orderBy('d.name', 'ASC');
            $query->orderBy('dealers.name', 'ASC');
            $results=$query->get();
            foreach ($results as $result){
                $item=[];
                $item['part_name']=$result->part_name;
                $item['area_name']=$result->area_name;
                $item['territory_name']=$result->territory_name;
                $item['distributor_name']=$result->distributor_name;
                $item['dealer_name']=$result->name;
                $item['delivery_data']=[];
                $dealers_data[$result->id]=$item;
                $dealers_ids[]=$result->id;
                //$items[]=$item;
            }
            //initialize items end
            $results = DB::table(TABLE_PACK_SIZES)->get();
            $pack_sizes=[];
            foreach($results as $result){
                $pack_sizes[$result->id]=$result;
            }
            //bonus calculation
            $query=DB::table(TABLE_DEALER_PRODUCT_BONUS_GENERATE_BONUS.' as pbgb');
            $query->select('pbgb.*');
            $query->join(TABLE_DEALER_PRODUCT_BONUS_GENERATE_DATE.' as pd', 'pd.id', '=', 'pbgb.generated_date_id');
            $query->where('pbgb.delivery_data', '!=', '{}');
            $query->where('pbgb.status', '=', SYSTEM_STATUS_ACTIVE);
            //$query->where('pbgb.dealer_id','=',1);
            if($options['sales_from']){
                $query->whereDate('pd.generated_at','>=',$options['sales_from']);
            }
            if($options['sales_to']){
                $query->whereDate('pd.generated_at','<=',$options['sales_to']);
            }
            $query->whereIn('pbgb.dealer_id',$dealers_ids);//if array is empty it produces where 0=1
            $results=$query->get();
            foreach ($results as $result){
                $delivery_data=json_decode($result->delivery_data,true);
                $dealers_data[$result->dealer_id]['delivery_data'][$result->id]=$delivery_data;
//                foreach ($delivery_data as $bonus_id=>$datum){
//                    $dealers_data[$result->dealer_id]['delivery_data'][$bonus_id][$result->id]=$datum;
//                    //$dealers_data[$result->dealer_id]['delivery_data'][$bonus_id][]=$datum;
//                }
            }
            //bonus calculation end
            if(sizeof($dealers_ids)>0)
            {
                foreach ($dealers_ids as $dealers_id){
                    //if($dealers_data[$dealers_id]['delivery_data'])
                    {
                        $items[]=$dealers_data[$dealers_id];
                    }

                }
            }
            $response['items']=$items;
            return response()->json($response);
        } else {
            return response()->json(['error' => 'ACCESS_DENIED', 'messages' => __('You do not have access on this page')]);
        }
    }
}

