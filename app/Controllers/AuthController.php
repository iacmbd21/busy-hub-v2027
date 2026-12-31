<?php
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Auth;
use App\Core\Csrf;
use App\Models\Cart;
use App\Models\User;
use App\Models\Vendor;
class AuthController extends Controller {
    public function login(): void {
        if($_SERVER['REQUEST_METHOD']==='POST'){
            Csrf::verify();
            $identifier=trim($_POST['identifier']??'');$password=$_POST['password']??'';
            if(Auth::attempt($identifier,$password)){
                $u=Auth::user();
                if($u['user_type']==='customer' && !empty($_SESSION['guest_cart'])){
                    $unavailable=(new Cart())->mergeGuestCart((int)$u['id'],$_SESSION['guest_cart'],$_SESSION['guest_cart_referrers']??[]);
                    unset($_SESSION['guest_cart'],$_SESSION['guest_cart_referrers']);
                    if($unavailable>0){flash('error','Some cart items were unavailable and could not be transferred.');}
                    $this->redirect('/cart');
                }
                $this->redirect(match($u['user_type']){'system_admin'=>'/system-admin','admin'=>'/admin','vendor'=>'/vendor','customer'=>'/customer',default=>'/'});
            }
            flash('error','Invalid login details or your account is not active.');
        }
        $this->view('auth/login',['title'=>'Login']);
    }
    public function register(): void {
        if($_SERVER['REQUEST_METHOD']==='POST'){
            Csrf::verify();
            $name=trim($_POST['full_name']??'');$email=trim($_POST['email']??'');$mobile=trim($_POST['mobile']??'');$password=$_POST['password']??'';
            $referral=strtoupper(trim($_POST['referral_code']??''));
            $position=strtolower(trim($_POST['placement_position']??''));
            if(($_POST['accepted_sales_partner_terms']??'0')!=='1'){flash('error','Create account requires accepting the Sales Partner terms.');$this->redirect('/register'.($referral!==''?'?ref='.rawurlencode($referral):''));}
            if($name==='' || $password==='' || (!$email && !$mobile) || strlen($password)<8){flash('error','Enter your name, email or mobile, and a password of at least 8 characters.');$this->redirect('/register');}
            $network=new \App\Services\BinaryNetworkService();
            $sponsor=$referral!==''?$network->findByReferralCode($referral):null;
            if($referral!=='' && !$sponsor){flash('error','Referral code not found. Please check the code and try again.');$this->redirect('/register');}
            try {
                $uid=(new User())->create(['user_type'=>'customer','full_name'=>$name,'email'=>$email,'mobile'=>$mobile,'password'=>$password,'status'=>'active']);
                $settings=new \App\Services\CommissionSettingsService();
                $status=$settings->getBool('auto_activate_on_register',true)?'active':'pending';
                $network->ensureProfile($uid,$status);
                if($sponsor){
                    $network->attachSponsor($uid,(int)$sponsor['customer_id']);
                    $availability=$network->placementAvailability((int)$sponsor['customer_id']);
                    if(!in_array($position,['left','right'],true) || empty($availability[$position])){
                        $position=!empty($availability['left'])?'left':(!empty($availability['right'])?'right':'');
                    }
                    if($position===''){
                        flash('success','Account created. Your referral has been saved; your sponsor can place you from their Binary Network dashboard.');
                        $this->redirect('/login');
                    }
                    $network->placeCustomer($uid,(int)$sponsor['customer_id'],$position,$uid,'Referral registration');
                }
                flash('success','Account created. Please log in.');$this->redirect('/login');
            } catch(\Throwable $e){flash('error','Could not create account. Email or mobile may already be registered.');}
        }
        $this->view('auth/register',[
            'title'=>'Create account',
            'referralCode'=>strtoupper(trim($_GET['ref']??'')),
        ]);
    }
    public function vendorRegister(): void {
        if($_SERVER['REQUEST_METHOD']==='POST'){
            Csrf::verify();
            $name=trim($_POST['full_name']??'');$business=trim($_POST['business_name']??'');$email=trim($_POST['email']??'');$mobile=trim($_POST['mobile']??'');$password=$_POST['password']??'';
            if(!$name||!$business||(!$email&&!$mobile)||strlen($password)<8){flash('error','Please complete all required fields. Password must be at least 8 characters.');$this->redirect('/vendor/register');}
            try {
                $uid=(new User())->create(['user_type'=>'vendor','full_name'=>$name,'email'=>$email,'mobile'=>$mobile,'password'=>$password,'status'=>'pending']);
                (new Vendor())->create($uid,'VND-'.str_pad((string)$uid,6,'0',STR_PAD_LEFT),$business);
                flash('success','Vendor application submitted. Admin approval is required before you can sell.');
                $this->redirect('/login');
            } catch(\Throwable $e){flash('error','Registration failed. Email or mobile may already be used.');}
        }
        $this->view('auth/vendor-register',['title'=>'Become a seller']);
    }
    public function logout(): void { Csrf::verify(); Auth::logout(); header('Location: '.url('/')); exit; }
}
