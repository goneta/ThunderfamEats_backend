<?php $this->renderPartial('_tabs'); ?>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Order types'); ?></strong></div>
    <div class="panel-body">
        <p class="text-muted"><?php echo t('Choose from the order types already enabled for this restaurant. Kiosk uses the existing merchant services and fees.'); ?></p>
        <?php echo CHtml::beginForm(array('/kiosk/index'), 'post', array('class' => 'form-horizontal')); ?>

        <?php if (!$services): ?>
            <div class="alert alert-warning" role="status">
                <?php echo t('Enable at least one merchant service before configuring Kiosk.'); ?>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($services as $service): ?>
                    <?php $code = (string) $service['service_code']; ?>
                    <div class="col-md-6">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="order_types[]" value="<?php echo CHtml::encode($code); ?>" <?php echo in_array($code, $settings['ordering']['order_types'], true) ? 'checked="checked"' : ''; ?>>
                                <?php echo CHtml::encode($service['service_name']); ?>
                            </label>
                        </div>
                        <div class="form-group">
                            <label class="col-sm-4 control-label" for="order-image-<?php echo CHtml::encode($code); ?>"><?php echo t('Kiosk image'); ?></label>
                            <div class="col-sm-8">
                                <input class="form-control" id="order-image-<?php echo CHtml::encode($code); ?>" type="text" name="order_images[<?php echo CHtml::encode($code); ?>]" value="<?php echo CHtml::encode($settings['ordering']['order_images'][$code] ?? ''); ?>" placeholder="upload/merchant/image.png" maxlength="500">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Welcome and menu'); ?></strong></div>
    <div class="panel-body">
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="startup-video-type"><?php echo t('Welcome screen media type'); ?></label>
                <select class="form-control" id="startup-video-type" name="startup_video_type">
                    <?php foreach (array('image' => t('Image'), 'internal' => t('Hosted video'), 'youtube' => t('YouTube')) as $value => $label): ?>
                        <option value="<?php echo CHtml::encode($value); ?>" <?php echo $settings['startup_video']['type'] === $value ? 'selected="selected"' : ''; ?>><?php echo CHtml::encode($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 form-group">
                <label for="startup-video-link"><?php echo t('Image or video URL'); ?></label>
                <input class="form-control" id="startup-video-link" name="startup_video_link" type="text" maxlength="500" value="<?php echo CHtml::encode($settings['startup_video']['link']); ?>">
            </div>
            <div class="col-md-6 form-group">
                <label for="menu-layout"><?php echo t('Category navigation'); ?></label>
                <select class="form-control" id="menu-layout" name="menu_layout">
                    <option value="sidebar" <?php echo $settings['menu']['layout'] === 'sidebar' ? 'selected="selected"' : ''; ?>><?php echo t('Sidebar'); ?></option>
                    <option value="category" <?php echo $settings['menu']['layout'] === 'category' ? 'selected="selected"' : ''; ?>><?php echo t('Category bar'); ?></option>
                </select>
            </div>
            <div class="col-md-6 form-group">
                <label for="menu-style"><?php echo t('Product card layout'); ?></label>
                <select class="form-control" id="menu-style" name="menu_style">
                    <option value="1" <?php echo (int) $settings['menu_style'] === 1 ? 'selected="selected"' : ''; ?>><?php echo t('Photo card'); ?></option>
                    <option value="2" <?php echo (int) $settings['menu_style'] === 2 ? 'selected="selected"' : ''; ?>><?php echo t('Compact card with price and add button'); ?></option>
                </select>
            </div>
            <div class="col-md-6 form-group">
                <label for="table-number"><?php echo t('Dine in table number'); ?></label>
                <select class="form-control" id="table-number" name="table_number">
                    <?php foreach (array('disabled' => t('Do not ask'), 'optional' => t('Optional'), 'required' => t('Required')) as $value => $label): ?>
                        <option value="<?php echo CHtml::encode($value); ?>" <?php echo $settings['table_number'] === $value ? 'selected="selected"' : ''; ?>><?php echo CHtml::encode($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="row">
            <?php foreach (array(
                'show_category_banner' => t('Show the category banner'),
                'show_best_sellers' => t('Show best sellers'),
                'show_recommended_items' => t('Show recommended items'),
                'show_category_images' => t('Show category images'),
                'show_category_description' => t('Show category descriptions'),
            ) as $key => $label): ?>
                <div class="col-md-6 checkbox">
                    <label><input type="checkbox" name="<?php echo CHtml::encode($key); ?>" value="1" <?php echo !empty($settings['menu'][$key]) ? 'checked="checked"' : ''; ?>> <?php echo CHtml::encode($label); ?></label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="panel panel-default">
    <div class="panel-heading"><strong><?php echo t('Session and order completion'); ?></strong></div>
    <div class="panel-body">
        <div class="row">
            <div class="col-md-4 form-group">
                <label for="idle-timeout"><?php echo t('Idle timeout in seconds, zero disables it'); ?></label>
                <input class="form-control" id="idle-timeout" type="number" min="0" max="7200" name="idle_timeout" value="<?php echo (int) $settings['session']['idle_timeout']; ?>">
            </div>
            <div class="col-md-4 form-group">
                <label for="confirmation-timeout"><?php echo t('Still there confirmation in seconds'); ?></label>
                <input class="form-control" id="confirmation-timeout" type="number" min="5" max="600" name="confirmation_timeout" value="<?php echo (int) $settings['session']['confirmation_timeout']; ?>">
            </div>
            <div class="col-md-4 form-group">
                <label for="success-duration"><?php echo t('Order confirmation display in seconds'); ?></label>
                <input class="form-control" id="success-duration" type="number" min="10" max="600" name="success_duration" value="<?php echo (int) $settings['order_complete']['success_duration']; ?>">
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 checkbox"><label><input type="checkbox" name="show_still_there" value="1" <?php echo !empty($settings['session']['show_still_there']) ? 'checked="checked"' : ''; ?>> <?php echo t('Ask customers to confirm they are still there'); ?></label></div>
            <div class="col-md-6 checkbox"><label><input type="checkbox" name="show_order_number" value="1" <?php echo !empty($settings['order_complete']['show_order_number']) ? 'checked="checked"' : ''; ?>> <?php echo t('Show the order number'); ?></label></div>
            <div class="col-md-6 checkbox"><label><input type="checkbox" name="show_view_receipt" value="1" <?php echo !empty($settings['order_complete']['show_view_receipt']) ? 'checked="checked"' : ''; ?>> <?php echo t('Show the receipt action'); ?></label></div>
        </div>
        <div class="form-group m-t-20">
            <button type="submit" class="btn btn-green"><?php echo t('Save settings'); ?></button>
        </div>
        <?php echo CHtml::endForm(); ?>
    </div>
</div>
