<?php /** @var string $adminActive */ $adminActive = $adminActive ?? ''; ?>
<div class="card" style="padding:10px 14px">
    <div class="chip-row">
        <a href="<?= url('/admin') ?>" class="chip <?= $adminActive==='dashboard'?'selected':'' ?>">📊 Panel</a>
        <a href="<?= url('/admin/users') ?>" class="chip <?= $adminActive==='users'?'selected':'' ?>">👥 Kullanıcılar</a>
        <a href="<?= url('/admin/modules') ?>" class="chip <?= $adminActive==='modules'?'selected':'' ?>">📚 Modüller</a>
        <a href="<?= url('/admin/prompts') ?>" class="chip <?= $adminActive==='prompts'?'selected':'' ?>">🤖 Promptlar</a>
        <a href="<?= url('/admin/ai') ?>" class="chip <?= $adminActive==='ai'?'selected':'' ?>">⚙️ Yapay Zekâ</a>
        <a href="<?= url('/admin/settings') ?>" class="chip <?= $adminActive==='settings'?'selected':'' ?>">🔧 Sistem</a>
    </div>
</div>
