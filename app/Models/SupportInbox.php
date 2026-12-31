<?php
namespace App\Models;

use App\Core\Database;

class SupportInbox
{
    public function findOrCreateVisitorConversation(string $visitorToken, ?int $userId, string $name, string $email): array
    {
        $db=Database::pdo();
        $insert=$db->prepare(
            "INSERT IGNORE INTO support_conversations(visitor_token,user_id,visitor_name,visitor_email)
             VALUES(?,?,?,?)"
        );
        $insert->execute([$visitorToken,$userId?:null,$name?:null,$email?:null]);
        $query=$db->prepare('SELECT * FROM support_conversations WHERE visitor_token=? LIMIT 1');
        $query->execute([$visitorToken]);
        $conversation=$query->fetch();
        if(!$conversation){throw new \RuntimeException('Could not create the support conversation.');}

        $update=$db->prepare(
            'UPDATE support_conversations SET user_id=COALESCE(?,user_id),
             visitor_name=COALESCE(NULLIF(?,\'\'),visitor_name),
             visitor_email=COALESCE(NULLIF(?,\'\'),visitor_email) WHERE id=?'
        );
        $update->execute([$userId?:null,$name,$email,(int)$conversation['id']]);
        return $this->findConversation((int)$conversation['id'])??$conversation;
    }

    public function findVisitorConversation(string $visitorToken): ?array
    {
        $query=Database::pdo()->prepare('SELECT * FROM support_conversations WHERE visitor_token=? LIMIT 1');
        $query->execute([$visitorToken]);
        return $query->fetch()?:null;
    }

    public function findConversation(int $id): ?array
    {
        $query=Database::pdo()->prepare(
            'SELECT c.*,u.full_name AS assigned_name FROM support_conversations c
             LEFT JOIN users u ON u.id=c.assigned_user_id WHERE c.id=? LIMIT 1'
        );
        $query->execute([$id]);
        return $query->fetch()?:null;
    }

    public function addMessage(int $conversationId, string $senderType, ?int $senderUserId, string $content): int
    {
        $insert=Database::pdo()->prepare(
            'INSERT INTO support_messages(conversation_id,sender_type,sender_user_id,content) VALUES(?,?,?,?)'
        );
        $insert->execute([$conversationId,$senderType,$senderUserId?:null,$content]);
        Database::pdo()->prepare(
            "UPDATE support_conversations SET last_message_at=NOW(),
             status=IF(?='visitor' AND status='resolved','open',status) WHERE id=?"
        )->execute([$senderType,$conversationId]);
        return (int)Database::pdo()->lastInsertId();
    }

    public function messages(int $conversationId, int $afterId = 0, int $limit = 100): array
    {
        $limit=max(1,min(200,$limit));
        $query=Database::pdo()->prepare(
            "SELECT id,sender_type,content,created_at FROM support_messages
             WHERE conversation_id=? AND id>? ORDER BY id ASC LIMIT {$limit}"
        );
        $query->execute([$conversationId,$afterId]);
        return $query->fetchAll();
    }

    public function recentMessages(int $conversationId, int $limit = 12): array
    {
        $limit=max(1,min(20,$limit));
        $query=Database::pdo()->prepare(
            "SELECT sender_type,content FROM support_messages
             WHERE conversation_id=? ORDER BY id DESC LIMIT {$limit}"
        );
        $query->execute([$conversationId]);
        return array_reverse($query->fetchAll());
    }

    public function visitorMessageCountLastMinute(int $conversationId): int
    {
        $query=Database::pdo()->prepare(
            "SELECT COUNT(*) FROM support_messages
             WHERE conversation_id=? AND sender_type='visitor'
               AND created_at>=DATE_SUB(NOW(),INTERVAL 1 MINUTE)"
        );
        $query->execute([$conversationId]);
        return (int)$query->fetchColumn();
    }

    public function markNeedsHuman(int $conversationId): void
    {
        Database::pdo()->prepare(
            "UPDATE support_conversations SET status='needs_human',last_message_at=NOW() WHERE id=? AND status<>'resolved'"
        )->execute([$conversationId]);
    }

    public function adminConversations(string $status = ''): array
    {
        $sql="SELECT c.id,c.visitor_name,c.visitor_email,c.status,c.assigned_user_id,
                     c.last_message_at,u.full_name AS assigned_name,
                     (SELECT m.content FROM support_messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) AS latest_message
              FROM support_conversations c LEFT JOIN users u ON u.id=c.assigned_user_id";
        $params=[];
        if(in_array($status,['open','needs_human','resolved'],true)){
            $sql.=' WHERE c.status=?';
            $params[]=$status;
        }
        $sql.=' ORDER BY FIELD(c.status,\'needs_human\',\'open\',\'resolved\'),c.last_message_at DESC LIMIT 200';
        $query=Database::pdo()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function admins(): array
    {
        return Database::pdo()->query(
            "SELECT id,full_name FROM users WHERE user_type IN ('admin','system_admin')
             AND status='active' AND deleted_at IS NULL ORDER BY full_name"
        )->fetchAll();
    }

    public function assign(int $conversationId, ?int $userId): void
    {
        Database::pdo()->prepare('UPDATE support_conversations SET assigned_user_id=? WHERE id=?')
            ->execute([$userId?:null,$conversationId]);
    }

    public function setStatus(int $conversationId, string $status): void
    {
        if(!in_array($status,['open','needs_human','resolved'],true)){
            throw new \InvalidArgumentException('Invalid support conversation status.');
        }
        Database::pdo()->prepare('UPDATE support_conversations SET status=? WHERE id=?')
            ->execute([$status,$conversationId]);
    }
}
