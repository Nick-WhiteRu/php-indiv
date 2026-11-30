<?php
/**
 * @var int    $status
 * @var string $message
 */
?>
<section class="card error-page">
    <div class="error-code"><?= (int) $status ?></div>
    <p><?= e($message) ?></p>
    <a class="btn btn-primary" href="<?= url('/') ?>">На главную</a>
</section>
