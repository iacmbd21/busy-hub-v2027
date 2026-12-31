<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Models\SupportInbox;

class AdminSupportController extends Controller
{
    public function index(): void
    {
        $admin=$this->requireRole(['admin','system_admin']);
        $inbox=new SupportInbox();
        $status=trim((string)($_GET['status']??''));
        if(!in_array($status,['open','needs_human','resolved'],true)){$status='';}
        $conversationId=filter_var($_GET['id']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $conversation=$conversationId?(int)$conversationId:0;
        $selected=$conversation?$inbox->findConversation($conversation):null;
        if($conversation&&!$selected){
            http_response_code(404);
            $this->view('errors/404',['title'=>'Support conversation not found']);
            return;
        }
        $this->view('admin/support/inbox',[
            'title'=>'Admin Section',
            'sectionKey'=>'support-messages',
            'pageTitle'=>'Support Messages',
            'conversations'=>$inbox->adminConversations($status),
            'selectedConversation'=>$selected,
            'messages'=>$selected?$inbox->messages((int)$selected['id'],0,200):[],
            'admins'=>$inbox->admins(),
            'selectedStatus'=>$status,
            'adminUser'=>$admin,
        ]);
    }

    public function update(): void
    {
        $admin=$this->requireRole(['admin','system_admin']);
        Csrf::verify();
        $conversationId=filter_var($_POST['conversation_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if($conversationId===false){
            http_response_code(400);
            exit('Invalid support conversation.');
        }
        $inbox=new SupportInbox();
        if(!$inbox->findConversation((int)$conversationId)){
            http_response_code(404);
            exit('Support conversation not found.');
        }
        $assignee=filter_var($_POST['assigned_user_id']??'',FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $assigneeId=$assignee===false?null:($assignee?:null);
        if($assigneeId!==null){
            $validAdmins=array_map(static fn(array $user):int=>(int)$user['id'],$inbox->admins());
            if(!in_array((int)$assigneeId,$validAdmins,true)){
                http_response_code(422);
                exit('Choose an active administrator for assignment.');
            }
        }
        $status=trim((string)($_POST['status']??'open'));
        if(!in_array($status,['open','needs_human','resolved'],true)){
            http_response_code(422);
            exit('Choose a valid support status.');
        }
        $reply=trim((string)($_POST['reply']??''));
        if(mb_strlen($reply,'UTF-8')>2000){
            http_response_code(422);
            exit('A reply can contain up to 2,000 characters.');
        }

        $inbox->assign((int)$conversationId,$assigneeId);
        if($reply!==''){
            $inbox->addMessage((int)$conversationId,'admin',(int)$admin['id'],$reply);
        }
        $inbox->setStatus((int)$conversationId,$status);
        flash('success',$reply!==''?'Reply sent and conversation updated.':'Conversation assignment and status updated.');
        $this->redirect('/admin/messages?id='.(int)$conversationId);
    }
}
