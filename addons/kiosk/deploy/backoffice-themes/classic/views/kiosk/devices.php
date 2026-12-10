<?php $this->renderPartial('_tabs'); ?>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Register a kiosk device'); ?></strong></div>
    <div class="panel-body">
        <p class="text-muted"><?php echo t('Create a device for this restaurant. The device ID is shown after registration and entered once in the Kiosk app.'); ?></p>
        <?php echo CHtml::beginForm(array('/kiosk/devices'), 'post', array('class' => 'form-inline')); ?>
        <input type="hidden" name="operation" value="create">
        <div class="form-group">
            <label class="sr-only" for="kiosk-name"><?php echo t('Device name'); ?></label>
            <input class="form-control" id="kiosk-name" name="kiosk_name" type="text" minlength="2" maxlength="120" required placeholder="<?php echo CHtml::encode(t('For example, Front counter')); ?>">
        </div>
        <button type="submit" class="btn btn-green"><?php echo t('Register device'); ?></button>
        <?php echo CHtml::endForm(); ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Registered devices'); ?></strong></div>
    <div class="panel-body">
        <?php if (!$devices): ?>
            <div class="alert alert-info" role="status"><?php echo t('No kiosk devices are registered yet.'); ?></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead><tr><th><?php echo t('Name'); ?></th><th><?php echo t('Device ID'); ?></th><th><?php echo t('Status'); ?></th><th><?php echo t('Pairing'); ?></th><th><?php echo t('Actions'); ?></th></tr></thead>
                    <tbody>
                    <?php foreach ($devices as $device): ?>
                        <tr>
                            <td><?php echo CHtml::encode($device->kiosk_name); ?></td>
                            <td><code><?php echo CHtml::encode($device->device_id); ?></code></td>
                            <td><?php echo $device->status === 'active' ? t('Active') : t('Disabled'); ?></td>
                            <td><?php echo empty($device->token_hash) ? t('Needs pairing') : t('Paired'); ?></td>
                            <td>
                                <?php echo CHtml::beginForm(array('/kiosk/devices'), 'post', array('class' => 'form-inline')); ?>
                                <input type="hidden" name="id" value="<?php echo (int) $device->id; ?>">
                                <input type="hidden" name="operation" value="reset">
                                <button type="submit" class="btn btn-default btn-sm"><?php echo t('Reset pairing'); ?></button>
                                <?php echo CHtml::endForm(); ?>
                                <?php echo CHtml::beginForm(array('/kiosk/devices'), 'post', array('class' => 'form-inline m-t-5')); ?>
                                <input type="hidden" name="id" value="<?php echo (int) $device->id; ?>">
                                <input type="hidden" name="operation" value="toggle">
                                <button type="submit" class="btn btn-default btn-sm"><?php echo $device->status === 'active' ? t('Disable') : t('Enable'); ?></button>
                                <?php echo CHtml::endForm(); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
