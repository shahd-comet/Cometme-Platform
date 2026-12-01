<?php



namespace App\Http\Controllers\Auth;



use App\Http\Controllers\Controller;

use App\Providers\RouteServiceProvider;

use Illuminate\Foundation\Auth\AuthenticatesUsers;

use Illuminate\Http\Request;

use Auth;

use Route;

use App\Models\AllEnergyMeter;

use App\Models\User;

use App\Models\Community;

use Carbon\Carbon;

use App\Models\CommunityDonor;

use App\Models\CommunityStatus;

use App\Models\CommunityRepresentative;

use App\Models\CommunityRole;

use App\Models\Compound;

use App\Models\Donor;

use App\Models\EnergySystem;

use App\Models\EnergySystemType;

use App\Models\EnergyUser;

use App\Models\Household;

use App\Models\HouseholdMeter;

use App\Models\H2oUser;

use App\Models\GridUser;

use App\Models\Photo;

use App\Models\Region;

use App\Models\SubRegion;

use App\Models\SubCommunity;

use App\Models\Settlement;

use App\Models\ServiceType;

use App\Models\PublicStructure;

use App\Models\PublicStructureCategory;

use App\Models\ProductType;

use App\Models\CommunityWaterSource;

use App\Models\Town;

use App\Models\BsfStatus;

use App\Models\H2oSharedUser;

use App\Models\H2oStatus;

use App\Models\Incident;

use App\Models\MgIncident;

use App\Models\IncidentStatusMgSystem;

use App\Models\InternetUser;

use App\Models\MeterList;

use App\Models\UserCode;

use DB;

use Mail;

use App\Mail\SendMail;
use App\Services\EmployeeActivityLogger;


class LoginController extends Controller

{

    /*

    |--------------------------------------------------------------------------

    | Login Controller

    |--------------------------------------------------------------------------

    |

    | This controller handles authenticating users for the application and

    | redirecting them to your home screen. The controller uses a trait

    | to conveniently provide its functionality to your applications.

    |

    */



    use AuthenticatesUsers;



    /**

     * Where to redirect users after login.

     *

     * @var string

     */

    protected $redirectTo = RouteServiceProvider::HOME;



    /**

     * Create a new controller instance.

     *

     * @return void

     */

public function __construct()
{
    $this->middleware('guest:user')->except([
        'logout',
        'profile',
    ]);
}


    /**

     * Show Login form

     *

     * @return void

     */

    public function showLoginForm()

    {

        $pageConfigs = ['myLayout' => 'blank'];



        return view('auth.login', ['pageConfigs' => $pageConfigs]);

    }

 

    /**

     * Login to system.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return void

     */

public function login(Request $request)
{
    $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'min:6'],
    ]);

    $credentials = [
        'email' => $request->input('email'),
        'password' => $request->input('password'),
        'is_archived' => 0,
    ];

    if (!Auth::guard('user')->attempt($credentials)) {
        return redirect('login')->with(
            'message',
            'Invalid credentials or inactive account.'
        );
    }

    $request->session()->regenerate();

    // A previous verification must not carry into this login.
    $request->session()->forget('user_2fa');

    Auth::guard('user')->user()->generateCode();

    return redirect()->route('2fa.index');
}



    /**

     * Create a new controller instance.

     *

     * @param  \Illuminate\Http\Request  $request

     * @return void

     */

public function logout(
    Request $request,
    EmployeeActivityLogger $logger
) {
    $user = Auth::guard('user')->user();

    $verified = $user
        && (string) $request->session()->get('user_2fa', '')
            === (string) $user->id;

    try {
        if ($verified) {
            $logger->authentication($user, 'logout');
        }
    } finally {
        // Always close the session, even if writing the log fails.
        Auth::guard('user')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    return redirect('/');
}


    /**

     * Create a new controller instance.

     *

     * @param  int  $id

     * @return void

     */

    public function profile($id)

    {

        if (Auth::guard('user')->user() != null) {



            $user = User::findOrFail($id);



            return view('auth.profile', compact('user'));

        } else {



            return view('errors.not-found');

        }



    }

}