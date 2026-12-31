<section class="admin-support-page">
  <div class="admin-page-heading">
    <div>
      <span class="admin-module-kicker"><i class="bi bi-chat-dots"></i> CUSTOMER CARE</span>
      <h1>Support Messages</h1>
      <p>Review AI escalations, assign conversations, and reply to visitors.</p>
    </div>
    <span class="admin-module-count"><i class="bi bi-inbox"></i> <?= count($conversations) ?> conversations</span>
  </div>

  <div class="admin-support-filters" aria-label="Filter conversations">
    <?php foreach([''=>'All','needs_human'=>'Needs human','open'=>'Open','resolved'=>'Resolved'] as $filter=>$label): ?>
      <a class="<?= $selectedStatus===$filter?'active':'' ?>" href="<?= e(url('/admin/messages'.($filter!==''?'?status='.$filter:''))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>

  <div class="admin-support-layout">
    <aside class="admin-support-list" aria-label="Conversations">
      <?php if($conversations): ?>
        <?php foreach($conversations as $item): ?>
          <?php $activeConversation=$selectedConversation&&(int)$selectedConversation['id']===(int)$item['id']; ?>
          <a class="admin-support-list-item <?= $activeConversation?'active':'' ?>" href="<?= e(url('/admin/messages?id='.(int)$item['id'].($selectedStatus!==''?'&status='.rawurlencode($selectedStatus):''))) ?>">
            <span class="admin-support-avatar"><i class="bi bi-person-fill"></i></span>
            <span class="admin-support-list-copy">
              <strong><?= e($item['visitor_name']?:'Website visitor') ?></strong>
              <small><?= e($item['latest_message']??'No messages yet') ?></small>
              <span><?= e($item['assigned_name']?'Assigned to '.$item['assigned_name']:'Unassigned') ?></span>
            </span>
            <span class="admin-support-list-meta">
              <time><?= e(date('M j',strtotime($item['last_message_at']))) ?></time>
              <b class="status-<?= e($item['status']) ?>"><?= e(str_replace('_',' ',$item['status'])) ?></b>
            </span>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="admin-support-empty"><i class="bi bi-inbox"></i><strong>No conversations here</strong><span>New visitor messages will appear in this inbox.</span></div>
      <?php endif; ?>
    </aside>

    <section class="admin-support-thread">
      <?php if($selectedConversation): ?>
        <header class="admin-support-thread-header">
          <div>
            <span class="admin-support-avatar"><i class="bi bi-person-fill"></i></span>
            <div>
              <h2><?= e($selectedConversation['visitor_name']?:'Website visitor') ?></h2>
              <p><?= e($selectedConversation['visitor_email']?:'No contact email provided') ?></p>
            </div>
          </div>
          <span class="admin-support-status status-<?= e($selectedConversation['status']) ?>"><?= e(str_replace('_',' ',$selectedConversation['status'])) ?></span>
        </header>

        <div class="admin-support-messages">
          <?php foreach($messages as $message): ?>
            <article class="admin-support-message message-<?= e($message['sender_type']) ?>">
              <span><?= e(match($message['sender_type']){'visitor'=>$selectedConversation['visitor_name']?:'Visitor','assistant'=>'AI assistant',default=>'Support team'}) ?></span>
              <p><?= nl2br(e($message['content'])) ?></p>
              <time><?= e(date('M j, Y · g:i A',strtotime($message['created_at']))) ?></time>
            </article>
          <?php endforeach; ?>
        </div>

        <form class="admin-support-reply-form" method="post" action="<?= e(url('/admin/messages/update')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="conversation_id" value="<?= (int)$selectedConversation['id'] ?>">
          <div class="admin-support-controls">
            <label>Assign to
              <select name="assigned_user_id">
                <option value="">Unassigned</option>
                <?php foreach($admins as $person): ?>
                  <option value="<?= (int)$person['id'] ?>" <?= (int)$selectedConversation['assigned_user_id']===(int)$person['id']?'selected':'' ?>><?= e($person['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Status
              <select name="status">
                <?php foreach(['needs_human'=>'Needs human','open'=>'Open','resolved'=>'Resolved'] as $value=>$label): ?>
                  <option value="<?= e($value) ?>" <?= $selectedConversation['status']===$value?'selected':'' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <label class="visually-hidden" for="admin-support-reply">Reply to visitor</label>
          <textarea id="admin-support-reply" name="reply" rows="3" maxlength="2000" placeholder="Write a reply to the visitor..."></textarea>
          <div class="admin-support-reply-footer">
            <span>Visitor will see your reply in the website chat.</span>
            <button type="submit"><i class="bi bi-send-fill"></i> Save &amp; reply</button>
          </div>
        </form>
      <?php else: ?>
        <div class="admin-support-thread-placeholder">
          <i class="bi bi-chat-square-text"></i>
          <h2>Select a conversation</h2>
          <p>Choose a visitor conversation to review and reply.</p>
        </div>
      <?php endif; ?>
    </section>
  </div>
</section>
