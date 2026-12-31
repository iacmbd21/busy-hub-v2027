<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Product;
use App\Models\SupportInbox;
use App\Services\OpenAiSupportAssistant;

class SupportController extends Controller
{
    public function messages(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $token=(string)($_SESSION['support_visitor_token']??'');
        if($token===''){
            $this->json(['messages'=>[],'status'=>'open']);
        }
        $inbox=new SupportInbox();
        $conversation=$inbox->findVisitorConversation($token);
        if(!$conversation){
            $this->json(['messages'=>[],'status'=>'open']);
        }
        $afterId=filter_var($_GET['after']??0,FILTER_VALIDATE_INT);
        if($afterId===false||$afterId<0){$this->json(['error'=>'Invalid message cursor.'],400);}
        $this->json([
            'messages'=>$inbox->messages((int)$conversation['id'],$afterId),
            'status'=>$conversation['status'],
        ]);
    }

    public function send(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        Csrf::verify();

        if(($_POST['ai_consent']??'')!=='1'){
            $this->json(['error'=>'Please consent to AI processing before sending a message.'],422);
        }
        $content=trim((string)($_POST['message']??''));
        if($content===''||mb_strlen($content,'UTF-8')>1200){
            $this->json(['error'=>'Enter a message of up to 1,200 characters.'],422);
        }
        $name=trim((string)($_POST['visitor_name']??''));
        $email=trim((string)($_POST['visitor_email']??''));
        if(mb_strlen($name,'UTF-8')>120||mb_strlen($email,'UTF-8')>254
            ||($email!==''&&filter_var($email,FILTER_VALIDATE_EMAIL)===false)){
            $this->json(['error'=>'Enter a valid name and email address.'],422);
        }
        $user=current_user();
        $userId=$user&&$user['user_type']==='customer'?(int)$user['id']:null;
        if(empty($_SESSION['support_visitor_token'])){
            $_SESSION['support_visitor_token']=bin2hex(random_bytes(32));
        }
        $inbox=new SupportInbox();
        $conversation=$inbox->findOrCreateVisitorConversation(
            (string)$_SESSION['support_visitor_token'],$userId,$name,$email
        );
        $conversationId=(int)$conversation['id'];
        if($inbox->visitorMessageCountLastMinute($conversationId)>=8){
            $this->json(['error'=>'Please wait a moment before sending another message.'],429);
        }
        $inbox->addMessage($conversationId,'visitor',null,$content);

        $siteContext=$this->siteContext($content);
        try{
            $assistant=new OpenAiSupportAssistant();
            $reply=$assistant->respond($inbox->recentMessages($conversationId),$siteContext);
        }catch(\RuntimeException $error){
            error_log('Public support escalation: '.$error->getMessage());
            $reply=[
                'answer'=>'ধন্যবাদ। আপনার বার্তাটি আমাদের সহায়তা টিমের কাছে পাঠানো হয়েছে। একজন প্রতিনিধি এই কথোপকথনে উত্তর দেবেন।',
                'needs_human'=>true,
            ];
        }
        $inbox->addMessage($conversationId,'assistant',null,$reply['answer']);
        if($reply['needs_human']){$inbox->markNeedsHuman($conversationId);}
        $this->json([
            'messages'=>$inbox->messages($conversationId,0,200),
            'status'=>$inbox->findConversation($conversationId)['status']??'open',
        ]);
    }

    private function siteContext(string $question): string
    {
        $products=(new Product())->browse('',null,12);
        $productFacts=[];
        foreach($products as $product){
            $price=(float)($product['discount_price']??0)>0?(float)$product['discount_price']:(float)($product['selling_price']??0);
            $productFacts[]=[
                'name'=>(string)$product['name'],
                'category'=>(string)$product['category_name'],
                'vendor'=>(string)$product['business_name'],
                'price'=>number_format($price,2,'.',''),
                'available'=>true,
            ];
        }
        $siteFacts=[
            'site'=>setting('site_name','Business Hub'),
            'tagline'=>setting('site_tagline','Shop, Deal, Grow'),
            'contact_email'=>setting('site_email',''),
            'contact_phone'=>setting('site_mobile',''),
            'return_window_hours'=>max(1,(new \App\Services\CommissionSettingsService())->getInt('sales_return_window_hours',12)),
            'products'=>$productFacts,
        ];
        return json_encode($siteFacts,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }

    private function json(array $payload,int $status=200): never
    {
        http_response_code($status);
        echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        exit;
    }
}
