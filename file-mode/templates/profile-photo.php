<?php use CareFile\Renderer as View; ?>
<section class="care-admin-card" aria-labelledby="profile-photo-heading">
  <h2 id="profile-photo-heading"><?= $t('Profile photo','Profilbild') ?></h2>
  <div class="care-profile-photo">
    <img src="/manage/avatar/<?= View::escape($personId) ?>/" alt="" width="96" height="96">
    <form method="post" action="/manage/profile/<?= View::escape($personId) ?>/" enctype="multipart/form-data">
      <input type="hidden" name="_token" value="<?= View::escape($token) ?>">
      <?php if (!empty($returnToAccount)): ?><input type="hidden" name="return" value="account"><?php endif ?>
      <label for="avatar"><?= $t('Choose a photo','Foto auswählen') ?></label>
      <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-photo-limits">
      <p class="care-admin-hint" id="profile-photo-limits">JPEG, PNG, WebP · 2 MB</p>
      <div class="care-admin-actions">
        <button type="submit" class="cms-outline-button" name="action" value="upload"><?= $t('Save photo','Foto speichern') ?></button>
        <?php if ($hasAvatar): ?><button type="submit" class="cms-outline-button" name="action" value="remove"><?= $t('Remove photo','Foto entfernen') ?></button><?php endif ?>
      </div>
    </form>
  </div>
</section>
