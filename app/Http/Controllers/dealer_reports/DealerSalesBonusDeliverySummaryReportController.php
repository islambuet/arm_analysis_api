<?php
namespace App\Http\Controllers\dealer_reports;

use App\Helpers\ConfigurationHelper;
use App\Helpers\TaskHelper;
use App\Http\Controllers\RootController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class DealerSalesBonusDeliverySummaryReportController extends RootController
{
    public $api_url = 'dealer_reports/dealer_sales_bonus_delivery_summary';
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
                ->select('id', 'name', 'status','name as part_name')
                ->orderBy('name', 'ASC')
                ->get();
            $response['location_areas']=DB::table(TABLE_LOCATION_AREAS.' as areas')
                ->select('areas.id', 'areas.name','areas.part_id', 'areas.status','areas.name as area_name')
                ->join(TABLE_LOCATION_PARTS.' as parts', 'parts.id', '=', 'areas.part_id')
                ->addSelect('parts.name as part_name')
                ->orderBy('parts.name', 'ASC')
                ->orderBy('areas.name', 'ASC')
                ->get();
            $response['location_territories'] = DB::table(TABLE_LOCATION_TERRITORIES.' as territories')
                ->select('territories.id', 'territories.name','territories.area_id', 'territories.status','territories.name as territory_name')
                ->join(TABLE_LOCATION_AREAS.' as areas', 'areas.id', '=', 'territories.area_id')
                ->addSelect('areas.name as area_name')
                ->join(TABLE_LOCATION_PARTS.' as parts', 'parts.id', '=', 'areas.part_id')
                ->addSelect('parts.name as part_name','parts.id as part_id')
                ->orderBy('parts.name', 'ASC')
                ->orderBy('areas.name', 'ASC')
                ->orderBy('territories.name', 'ASC')
                ->get();
            $response['distributors'] = DB::table(TABLE_DISTRIBUTORS.' as d')
                ->select('d.id', 'd.name','d.territory_id', 'd.status','d.name as distributor_name')
                ->join(TABLE_LOCATION_TERRITORIES.' as territories', 'territories.id', '=', 'd.territory_id')
                ->addSelect('territories.name as territory_name')
                ->join(TABLE_LOCATION_AREAS.' as areas', 'areas.id', '=', 'territories.area_id')
                ->addSelect('areas.name as area_name')
                ->join(TABLE_LOCATION_PARTS.' as parts', 'parts.id', '=', 'areas.part_id')
                ->addSelect('parts.name as part_name','parts.id as part_id')
                ->orderBy('parts.name', 'ASC')
                ->orderBy('areas.name', 'ASC')
                ->orderBy('territories.name', 'ASC')
                ->orderBy('d.name', 'ASC')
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
            $response['varieties']=DB::table(TABLE_VARIETIES.' as varieties')
                ->select('varieties.*')
                ->join(TABLE_CROP_TYPES.' as crop_types', 'crop_types.id', '=', 'varieties.crop_type_id')
                ->addSelect('crop_types.name as crop_type_name')
                ->join(TABLE_CROPS.' as crops', 'crops.id', '=', 'crop_types.crop_id')
                ->addSelect('crops.name as crop_name','crop_types.crop_id')
                ->leftJoin(TABLE_COMPETITORS.' as competitors', 'competitors.id', '=', 'varieties.competitor_id')
                ->addSelect('competitors.name as competitor_name')
                ->where('varieties.whose', '=', 'ARM')
                ->orderBy('crops.ordering', 'ASC')
                ->orderBy('crops.id', 'ASC')
                ->orderBy('crop_types.ordering', 'ASC')
                ->orderBy('crop_types.id', 'ASC')
                ->orderBy('varieties.ordering', 'ASC')
                ->orderBy('varieties.id', 'ASC')
                ->get();
            $response['pack_sizes'] = DB::table(TABLE_PACK_SIZES.' as ps')
                ->select('ps.id', 'ps.name','ps.variety_id', 'ps.status','ps.value','ps.value as pack_size_value')
                ->join(TABLE_VARIETIES.' as varieties', 'varieties.id', '=', 'ps.variety_id')
                ->addSelect('varieties.name as variety_name')
                ->join(TABLE_CROP_TYPES.' as crop_types', 'crop_types.id', '=', 'varieties.crop_type_id')
                ->addSelect('crop_types.name as type_name','crop_types.id as crop_type_id')
                ->join(TABLE_CROPS.' as crops', 'crops.id', '=', 'crop_types.crop_id')
                ->addSelect('crops.name as crop_name','crops.id as crop_id')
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

            $query->join(TABLE_DEALERS.' as dealers', 'dealers.id', '=', 'pbgb.dealer_id');
            $query->join(TABLE_DISTRIBUTORS.' as d', 'd.id', '=', 'dealers.distributor_id');
            $query->join(TABLE_LOCATION_TERRITORIES.' as territories', 'territories.id', '=', 'd.territory_id');
            $query->join(TABLE_LOCATION_AREAS.' as areas', 'areas.id', '=', 'territories.area_id');
            if($options['part_id']>0){
                $query->where('areas.part_id','=',$options['part_id']);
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
            if($options['report_format']=='distributor'){
                $query->addSelect('d.id as location_id');
            }
            elseif($options['report_format']=='territory'){
                $query->addSelect('territories.id as location_id');
            }
            elseif($options['report_format']=='area'){
                $query->addSelect('areas.id as location_id');
            }
            elseif($options['report_format']=='part'){
                $query->addSelect('areas.part_id as location_id');
            }
            $results=$query->get();
            $items=[];
            foreach ($results as $result)
            {
                $location_id=-1;
                if($options['report_format']!='national'){
                    $location_id=$result->location_id;
                }
                $delivery_data=json_decode($result->delivery_data,true);
                foreach ($delivery_data as $bonus_id=>$datum){
                    if(isset($datum['pack_sizes']))
                    {
                        foreach($datum['pack_sizes'] as $pack_size_id=>$quantity_pkt){
                            if(isset($items[$location_id]))
                            {
                                if(isset($items[$location_id][$pack_size_id]))
                                {
                                    $items[$location_id][$pack_size_id]+=$quantity_pkt;
                                }
                                else{
                                    $items[$location_id][$pack_size_id]=$quantity_pkt;
                                }
                            }
                            else{
                                $items[$location_id][$pack_size_id]=$quantity_pkt;
                            }
                        }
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

