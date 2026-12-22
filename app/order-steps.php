<?php
$step = array_search($progressStatus,ORDER_STEPS,true);
if ($step !== false): ?>
    <ol class="order-steps" aria-label="Tiến độ đơn hàng">
        <?php foreach (ORDER_STEPS as $index=>$stage): ?>
            <li class="<?= $index<=$step?'reached':'' ?>" <?= $index===$step?'aria-current="step"':'' ?>>
                <b aria-hidden="true"><?= $index<$step || ($stage==='completed' && $index===$step) ? '✓' : $index+1 ?></b>
                <?= e($statuses[$stage]) ?>
            </li>
        <?php endforeach ?>
    </ol>
<?php endif ?>
