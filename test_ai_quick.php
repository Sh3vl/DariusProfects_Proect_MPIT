<?php
require_once 'php/services/AIService.php';

echo "<h1>🚀 Быстрый тест AI провайдеров</h1>\n";

try {
    $aiService = new AIService();
    
    echo "<h2>📊 Статус провайдеров:</h2>\n";
    $status = $aiService->getProviderStatus();
    foreach ($status as $provider => $info) {
        $icon = $info['configured'] ? '✅' : '❌';
        echo "$icon $provider: " . ($info['configured'] ? 'настроен' : 'не настроен') . "<br>\n";
    }
    
    echo "<h2>💬 Тест ГигаЧат:</h2>\n";
    try {
        $response = $aiService->sendMessage("Скажи привет!", 'gigachat');
        echo "✅ Ответ: " . htmlspecialchars($response) . "<br>\n";
    } catch (Exception $e) {
        echo "❌ Ошибка: " . $e->getMessage() . "<br>\n";
    }
    
    echo "<h2>🎨 Тест DALL-E (замена Алисы):</h2>\n";
    if ($status['dalle']['configured']) {
        try {
            $imageUrl = $aiService->generateImage("красивый закат над морем", 'dalle');
            echo "✅ Изображение сгенерировано: <a href='$imageUrl' target='_blank'>Открыть</a><br>\n";
        } catch (Exception $e) {
            echo "❌ Ошибка генерации: " . $e->getMessage() . "<br>\n";
        }
    } else {
        echo "⚠️ DALL-E не настроен (нужен OPENAI_API_KEY)<br>\n";
    }
    
} catch (Exception $e) {
    echo "❌ Критическая ошибка: " . $e->getMessage() . "\n";
}

echo "<br><a href='test_integration.php'>← Назад к полному тесту</a>\n";
?>

<style>
body { background: #1a1a1a; color: #e0e0e0; font-family: Arial; padding: 20px; }
h1, h2 { color: #4CAF50; }
a { color: #64B5F6; }
</style>