<ul class="nav nav-tabs m-b-20" role="tablist">
    <li role="presentation" class="<?php echo Yii::app()->controller->action->id === 'index' ? 'active' : ''; ?>">
        <?php echo CHtml::link(t('Settings'), array('/kiosk/index'), array('role' => 'tab')); ?>
    </li>
    <li role="presentation" class="<?php echo Yii::app()->controller->action->id === 'devices' ? 'active' : ''; ?>">
        <?php echo CHtml::link(t('Devices'), array('/kiosk/devices'), array('role' => 'tab')); ?>
    </li>
    <li role="presentation" class="<?php echo Yii::app()->controller->action->id === 'banners' ? 'active' : ''; ?>">
        <?php echo CHtml::link(t('Promotional banners'), array('/kiosk/banners'), array('role' => 'tab')); ?>
    </li>
</ul>

<?php foreach (Yii::app()->user->getFlashes() as $type => $message): ?>
    <div class="alert alert-<?php echo $type === 'success' ? 'success' : 'danger'; ?>" role="status">
        <?php echo CHtml::encode($message); ?>
    </div>
<?php endforeach; ?>
