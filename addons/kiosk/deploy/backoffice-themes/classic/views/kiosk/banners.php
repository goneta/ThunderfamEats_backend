<?php $this->renderPartial('_tabs'); ?>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Add a promotional banner'); ?></strong></div>
    <div class="panel-body">
        <p class="text-muted"><?php echo t('Use an image already uploaded to your restaurant media library. Enter its site path beginning with upload/.'); ?></p>
        <?php echo CHtml::beginForm(array('/kiosk/banners'), 'post', array('class' => 'form-horizontal')); ?>
        <input type="hidden" name="operation" value="create">
        <div class="form-group">
            <label class="col-sm-3 control-label" for="banner-image"><?php echo t('Image path'); ?></label>
            <div class="col-sm-9"><input class="form-control" id="banner-image" name="image" type="text" maxlength="500" required placeholder="upload/merchant/banner.png"></div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 control-label" for="banner-title"><?php echo t('Title'); ?></label>
            <div class="col-sm-9"><input class="form-control" id="banner-title" name="title" type="text" maxlength="150"></div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 control-label" for="banner-subtitle"><?php echo t('Subtitle'); ?></label>
            <div class="col-sm-9"><input class="form-control" id="banner-subtitle" name="subtitle" type="text" maxlength="255"></div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 control-label" for="banner-action"><?php echo t('When tapped'); ?></label>
            <div class="col-sm-9">
                <select class="form-control" id="banner-action" name="action">
                    <option value="none"><?php echo t('No action'); ?></option>
                    <option value="food"><?php echo t('Open a menu item'); ?></option>
                    <option value="category"><?php echo t('Open a menu category'); ?></option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 control-label" for="banner-item-id"><?php echo t('Menu item ID'); ?></label>
            <div class="col-sm-9"><input class="form-control" id="banner-item-id" name="item_id" type="number" min="1"></div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 control-label" for="banner-category-id"><?php echo t('Menu category ID'); ?></label>
            <div class="col-sm-9"><input class="form-control" id="banner-category-id" name="cat_id" type="number" min="1"></div>
        </div>
        <div class="form-group"><div class="col-sm-offset-3 col-sm-9"><button type="submit" class="btn btn-green"><?php echo t('Add banner'); ?></button></div></div>
        <?php echo CHtml::endForm(); ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Current banners'); ?></strong></div>
    <div class="panel-body">
        <?php if (!$banners): ?>
            <div class="alert alert-info" role="status"><?php echo t('No promotional banners are configured.'); ?></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead><tr><th><?php echo t('Image'); ?></th><th><?php echo t('Banner'); ?></th><th><?php echo t('Action'); ?></th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($banners as $banner): ?>
                        <tr>
                            <td><?php echo CHtml::image(CMedia::homeUrl() . '/' . ltrim($banner->image, '/'), CHtml::encode($banner->title), array('width' => 150)); ?></td>
                            <td><?php echo CHtml::encode($banner->title); ?><br><span class="text-muted"><?php echo CHtml::encode($banner->subtitle); ?></span></td>
                            <td><?php echo CHtml::encode($banner->action); ?></td>
                            <td>
                                <?php echo CHtml::beginForm(array('/kiosk/banners'), 'post'); ?>
                                <input type="hidden" name="operation" value="delete">
                                <input type="hidden" name="id" value="<?php echo (int) $banner->id; ?>">
                                <button type="submit" class="btn btn-default btn-sm" onclick="return confirm('<?php echo CHtml::encode(t('Remove this banner?')); ?>')"><?php echo t('Remove'); ?></button>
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
