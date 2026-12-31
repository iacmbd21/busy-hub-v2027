<div class="public-support-chat" data-support-chat data-messages-url="<?= e(url('/support/messages')) ?>" data-send-url="<?= e(url('/support/message')) ?>">
  <button class="public-support-launcher" type="button" data-support-open aria-controls="public-support-panel" aria-expanded="false">
    <i class="bi bi-chat-dots-fill"></i><span>Chat with us</span>
  </button>
  <section class="public-support-panel" id="public-support-panel" data-support-panel hidden aria-label="Business Hub support chat">
    <header class="public-support-header">
      <span class="public-support-header-icon"><i class="bi bi-headset"></i></span>
      <div><strong>Business Hub Support</strong><small data-support-status>AI assistant · Human help available</small></div>
      <button type="button" data-support-close aria-label="Close support chat"><i class="bi bi-x-lg"></i></button>
    </header>
    <div class="public-support-privacy"><i class="bi bi-info-circle-fill"></i><span>AI answers are processed by OpenAI. Please do not share passwords, OTPs, or full payment details.</span></div>
    <details class="public-support-contact">
      <summary><i class="bi bi-person-lines-fill"></i> Add contact details for follow-up <small>(optional)</small></summary>
      <div>
        <label>Name<input type="text" maxlength="120" data-support-name autocomplete="name"></label>
        <label>Email<input type="email" maxlength="254" data-support-email autocomplete="email"></label>
      </div>
    </details>
    <div class="public-support-messages" data-support-transcript aria-live="polite" aria-relevant="additions text">
      <p class="public-support-welcome" data-support-welcome>Hi! Ask us about products, shopping, your account, or commissions.</p>
    </div>
    <form class="public-support-compose" data-support-form>
      <?= csrf_field() ?>
      <label class="public-support-consent"><input type="checkbox" data-support-consent> I agree to have my message processed by OpenAI for an answer.</label>
      <div class="public-support-input-row">
        <textarea name="message" rows="2" maxlength="1200" data-support-input placeholder="Type your message..." aria-label="Your message" required></textarea>
        <button type="submit" data-support-send disabled aria-label="Send message"><i class="bi bi-send-fill"></i></button>
      </div>
      <small data-support-error role="status" hidden></small>
    </form>
  </section>
</div>
