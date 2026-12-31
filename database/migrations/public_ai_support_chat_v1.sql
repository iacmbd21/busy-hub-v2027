CREATE TABLE IF NOT EXISTS support_conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  visitor_token CHAR(64) NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  visitor_name VARCHAR(120) NULL,
  visitor_email VARCHAR(254) NULL,
  status ENUM('open','needs_human','resolved') NOT NULL DEFAULT 'open',
  assigned_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_conversation_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_support_conversation_assignee FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY uq_support_conversation_visitor (visitor_token),
  INDEX idx_support_conversations_status_last (status,last_message_at),
  INDEX idx_support_conversations_assignee (assigned_user_id,status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS support_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_type ENUM('visitor','assistant','admin') NOT NULL,
  sender_user_id BIGINT UNSIGNED NULL,
  content TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_message_conversation FOREIGN KEY (conversation_id)
    REFERENCES support_conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_support_message_user FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_support_messages_conversation_id (conversation_id,id),
  INDEX idx_support_messages_sender_rate (conversation_id,sender_type,created_at)
) ENGINE=InnoDB;
