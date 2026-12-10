<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1, user-scalable=no" />
    <title><?php echo $this->pageTitle; ?></title>
</head>

<body class="min-h-screen font-sans text-ink-950 antialiased">
    <?php echo $content; ?>
    <audio id="notification-sound" src="<?php echo Yii::app()->baseUrl . "/assets/sound/qrnotify.mp3"; ?>" preload="auto"></audio>
</body>

</html>