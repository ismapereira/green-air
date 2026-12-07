<?php
use GreenAir\Services\UploadService;

/** @var TestRunner $runner */

$runner->test('UploadService sanitiza imagem via GD, redimensiona e gera thumbnail WebP (400px)', function (TestRunner $t) {
    if (!extension_loaded('gd')) {
        $t->assertTrue(true);
        return;
    }

    $tmpDir = STORAGE_PATH . '/cache/_test_upload';
    @mkdir($tmpDir, 0755, true);

    // Cria uma imagem JPEG sintética 1200x900
    $srcPath = $tmpDir . '/source_sample.jpg';
    $img = imagecreatetruecolor(1200, 900);
    $green = imagecolorallocate($img, 20, 54, 39);
    imagefill($img, 0, 0, $green);
    imagejpeg($img, $srcPath, 90);
    imagedestroy($img);

    $service = new UploadService();
    $res = $service->processImageFile($srcPath, $tmpDir, 'tree', true, false);

    $t->assertTrue($res['success']);
    $t->assertTrue(!empty($res['filename']));

    $mainPath = $tmpDir . '/' . $res['filename'];
    $t->assertTrue(is_file($mainPath));

    // Verifica thumbnail WebP gerado com dimensão máxima de 400px
    $t->assertTrue(!empty($res['thumb']));
    $thumbPath = $tmpDir . '/' . $res['thumb'];
    $t->assertTrue(is_file($thumbPath));

    $thumbInfo = getimagesize($thumbPath);
    $t->assertTrue(is_array($thumbInfo) && $thumbInfo[0] <= 400 && $thumbInfo[1] <= 400);

    // delete() deve apagar tanto a imagem principal quanto o thumbnail
    $t->assertTrue($service->delete($res['filename'], $tmpDir));
    $t->assertFalse(is_file($mainPath));
    $t->assertFalse(is_file($thumbPath));

    // Limpeza de teste
    @unlink($srcPath);
    @rmdir($tmpDir . '/thumbs');
    @rmdir($tmpDir);
});

$runner->test('UploadService rejeita arquivo de texto disfarçado com extensão .jpg (validação MIME real)', function (TestRunner $t) {
    $tmpDir = STORAGE_PATH . '/cache/_test_upload_mime';
    @mkdir($tmpDir, 0755, true);

    $fakeImg = $tmpDir . '/malicious.jpg';
    file_put_contents($fakeImg, '<?php echo "not an image";');

    $service = new UploadService();
    $res = $service->processImageFile($fakeImg, $tmpDir, 'tree', true, false);

    $t->assertFalse($res['success']);
    $t->assertContains('não permitido', $res['message'] ?? '');

    @unlink($fakeImg);
    @rmdir($tmpDir);
});
