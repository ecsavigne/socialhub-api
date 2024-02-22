<?php

namespace App\Http\Controllers;

use App\Business\ApiBusiness;
use App\Business\ShippingBusiness;
use App\Models\Company;
use App\Models\CompanyApi;
use App\Models\Api;
use App\Models\Contact;
use App\Models\User;
use App\Services\Http\HttpServiceBusiness;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use App\Models\CompanyProducts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SystemController extends Controller
{
    public function index() {}

    public function availableStorage() {
      $a = explode("\n", shell_exec("df -h"))[1];
      Log::debug("availableStorage: ", [$a]);
      $a = str_replace("      ", "\t", $a);
      $a = str_replace("   ", "\t", $a);
      $a = str_replace("  ", "\t", $a);
      $a = explode("\t", $a);
      $availableStorage = str_replace("G", "", $a[3]);
      return $availableStorage;
    }

}
