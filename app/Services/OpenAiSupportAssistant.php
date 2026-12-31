<?php
namespace App\Services;

class OpenAiSupportAssistant
{
    public function respond(array $history, string $siteContext): array
    {
        $apiKey=trim((string)($_ENV['OPENAI_API_KEY']??''));
        if($apiKey===''){
            throw new \RuntimeException('OpenAI support is not configured.');
        }
        if(!function_exists('curl_init')){
            throw new \RuntimeException('The PHP cURL extension is required for AI support.');
        }

        $messages=[[
            'role'=>'system',
            'content'=>"You are the Business Hub public support assistant. Answer accurately and helpfully using only the provided site facts and conversation. You may answer ordinary general questions, but for anything about Business Hub policy, orders, payments, delivery, refunds, accounts, or commissions that is not directly supported by the facts, do not guess: set needs_human to true and give a brief helpful reply. If a customer asks for a person, set needs_human to true. Never promise earnings, claim an order action was completed, or request passwords, OTPs, or full payment credentials. Reply in the same language as the visitor. Output only valid JSON with keys answer (string) and needs_human (boolean). Site facts:\n".$siteContext,
        ]];
        foreach(array_slice($history,-12) as $message){
            $role=($message['sender_type']??'')==='visitor'?'user':'assistant';
            $content=trim((string)($message['content']??''));
            if($content!==''){$messages[]=['role'=>$role,'content'=>$content];}
        }
        if(count($messages)<2){throw new \InvalidArgumentException('A visitor message is required.');}

        $payload=json_encode([
            'model'=>trim((string)($_ENV['OPENAI_MODEL']??''))?:'gpt-4o-mini',
            'messages'=>$messages,
            'temperature'=>0.2,
            'max_tokens'=>700,
            'response_format'=>['type'=>'json_object'],
        ],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $handle=curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($handle,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>$payload,
            CURLOPT_HTTPHEADER=>[
                'Authorization: Bearer '.$apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>8,
            CURLOPT_TIMEOUT=>25,
        ]);
        $response=curl_exec($handle);
        $status=(int)curl_getinfo($handle,CURLINFO_RESPONSE_CODE);
        $curlError=curl_error($handle);
        curl_close($handle);
        if(!is_string($response)){
            error_log('OpenAI support request failed: '.$curlError);
            throw new \RuntimeException('The AI support service is temporarily unavailable.');
        }
        $decoded=json_decode($response,true);
        if($status<200||$status>=300){
            error_log('OpenAI support request returned HTTP '.$status.'.');
            throw new \RuntimeException('The AI support service is temporarily unavailable.');
        }
        $content=$decoded['choices'][0]['message']['content']??'';
        $answer=json_decode((string)$content,true);
        if(!is_array($answer)||!isset($answer['answer'])||!is_string($answer['answer'])){
            error_log('OpenAI support response did not match the expected format.');
            throw new \RuntimeException('The AI support service returned an unusable reply.');
        }
        $text=trim($answer['answer']);
        if($text===''){
            throw new \RuntimeException('The AI support service returned an empty reply.');
        }
        return [
            'answer'=>mb_substr($text,0,2000,'UTF-8'),
            'needs_human'=>!empty($answer['needs_human']),
        ];
    }
}
