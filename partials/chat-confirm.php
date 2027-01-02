<?php
// Block and Report for one conversation (COM-20): the same form in two places. In a popup, or, without JavaScript, in
// the page where the messages are (messages.php?id=5&confirm=block).
// Expects $kind ('block' or 'report'), $name (the other member's first name), $action (where the form is sent), $back
// (the conversation's address), $in_dialog, and for a report $error, $reason and $note: what was sent, when it came back.

$title_id = 'chat-' . $kind . '-title';
?>
<form class="modal-form" method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= e($kind) ?>">

  <div class="modal-head">
    <h2 class="modal-title" id="<?= e($title_id) ?>"><?= $kind === 'block' ? 'Block ' . e($name) . '?' : 'Report this conversation' ?></h2>
    <?php if ($in_dialog): ?>
      <button class="icon-btn" formmethod="dialog" formnovalidate aria-label="Close"><?= icon('x') ?></button>
    <?php endif; ?>
  </div>

  <div class="modal-body">
    <?php if ($kind === 'block'): ?>
      <p>Neither of you can send messages to the other any more. The messages you have stay here.</p>
      <p><?= e($name) ?> is not notified, and can still send a request for one of your listings. An exchange you already agreed on goes on.</p>
      <p>You can unblock <?= e($name) ?> here or in Settings.</p>
    <?php else: ?>
      <p>The project team can read this conversation to check your report. <?= e($name) ?> is not told.</p>
      <fieldset class="form-fieldset"<?= $error ? ' aria-describedby="chat-reason-error"' : '' ?>>
        <legend class="field-label">What is wrong?</legend>
        <?php foreach (chat_report_reasons() as $value => $label): ?>
          <label class="check"><input type="radio" name="reason" value="<?= e($value) ?>" required<?= $reason === $value ? ' checked' : '' ?>> <span><?= e($label) ?></span></label>
        <?php endforeach; ?>
        <?php if ($error): ?>
          <p class="field-error" id="chat-reason-error"><?= e($error) ?></p>
        <?php endif; ?>
      </fieldset>
      <div class="field">
        <label class="field-label" for="chat-report-note">Tell us more <span class="field-optional">(optional)</span></label>
        <textarea class="input" id="chat-report-note" name="note" rows="2" maxlength="300"><?= e($note) ?></textarea>
      </div>
    <?php endif; ?>
  </div>

  <div class="modal-foot">
    <?php if ($in_dialog): ?>
      <button class="btn btn-secondary" formmethod="dialog" formnovalidate<?= $kind === 'block' ? ' autofocus' : '' ?>>Cancel</button>
    <?php else: ?>
      <a class="btn btn-secondary" href="<?= e($back) ?>">Cancel</a>
    <?php endif; ?>
    <button class="btn <?= $kind === 'block' ? 'btn-danger' : 'btn-primary' ?>" type="submit"><?= $kind === 'block' ? 'Block ' . e($name) : 'Send report' ?></button>
  </div>
</form>
