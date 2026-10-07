<?php

namespace App\Http\Controllers;

use App\Business\ApiBusiness;
use App\Business\ShippingBusiness;
use App\Models\Company;
use App\Models\CompanyApi;
use App\Models\Api;
use App\Models\Contact;
use App\Models\User;
use App\Repositories\Company\CompanyRepository;
use App\Services\Http\HttpServiceBusiness;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use App\Models\CompanyProducts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TestController extends Controller
{
    public function index()
    {
      $a = Contact::find(3);
      // $a = CompanyApi::find(534)->apis()
      // ->where('updated_at', '>', Carbon::yesterday())
      // ->where('status_id', StatusController::API_RECEIVED)
      // ->get();
      // $a->each(function ($q) {
      //   $q->update(['status_id' => StatusController::API_FAIL]);
      // });
      dd($a);
      // $a = CompanyApi::find(15);
      // dd($a->apis()->whereNotNull('message_id')->oldest('updated_at')->first());
      // $this->test4();
      // $this->teste3();
      // $this->testJose();
    }

    public function test()
    {
      // return  (new ApiBusiness)->processCompanyNextObjects(Company::find(1));
    }

    public function test2(){
        dd(CompanyApi::whereApiToken('bttfGG7q090VR9IZaVVNubJQu81bCjMD')->exists());
    }

    public function teste3()
    {
      $Companies = Company::with('companyApis')->whereHas('companyApis', function ($companyApis) {
        $companyApis->where(['api_contracted' => true]);
      })->get();

      dd($Companies);
    }
    
    public function test4()
    {
      $a = CompanyApi::whereNotNull('whatsapp')->each(function($query) {
          $query->apis()->whereStatusId(7)->update([
            'status_id' => 4
          ]);
        // $query->apis()->whereStatusId(4)->update();
      });
    }

    public function testJose() {
      $Companies = Company::with('companyApis')->whereHas('companyApis', function ($companyApis) {
          $companyApis->where(['api_contracted' => true]);
      })->get();

      foreach ($Companies as $Company) {
        if($Company->id == 1851) {
          echo "compania encontrada";
        }
      }
    }
    
    public function createCompanyProductsInModule(Request $request)
    {
        Log::debug("TestController -> createCompanyProductsInModule.");
        CompanyProducts::where('company_id', $request->company_id)->forceDelete();
        CompanyProducts::firstOrCreate(['company_id' => $request->company_id], $request->all());
    }

    public function createCompanyInModule(Request $request)
    {
        Log::debug("TestController -> createCompanyInModule.");
        Company::firstOrCreate(['id' => $request->id], $request->all());

        // Sin lanzar: la rutina de integridad del principal corta su loop ante el primer error
        try {
            if ($request->filled('id')) {
                (new CompanyRepository(app()))->createApisTable((int) $request->id);
            }
        } catch (\Throwable $th) {
            Log::error("TestController-createCompanyInModule: could not create apis table for company {$request->id}. " . $th->getMessage());
        }
    }

    public function firstOrCreateUser(Request $request) {
      Log::debug("TestController -> firstOrCreateUser.");
      $user = $request->all();
      if ($user['role_id'] == 1 || $user['role_id'] == 2 || $user['role_id'] == 5) {
        User::firstOrCreate(['id' => $user['id']], $user);
      } else {
        $company = Company::where('id', $user['company_id'])->first();
        if ($company) {
          User::firstOrCreate(['id' => $user['id']], $user);
        }
      }
    }

    public function updateTunnels(Request $request) {
      $N = CompanyApi
          ::where('whatsapp', $request->whatsapp)
          ->where('api_tunnel', '<>', $request->api_tunnel)
          ->update(['api_tunnel' => $request->api_tunnel]);
      Log::debug("TestController -> updateTunnels: $request->whatsapp", [$N]);
    }


    public function deleteFullCompany() {
      Contact::where('company_id', 1820)->delete();
    }
      
}
