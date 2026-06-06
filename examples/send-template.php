<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use FlowSell\Connect\FlowSell;
use FlowSell\Connect\FlowSellException;

$client = new FlowSell(
    apiKey: getenv('FLOWSELL_API_KEY') ?: '',
    baseUrl: getenv('FLOWSELL_API_BASE_URL') ?: null
);

try {
    $response = $client->messages->sendTemplate([
        'channel' => 'whatsapp',
        'phoneNumberId' => getenv('FLOWSELL_PHONE_NUMBER_ID') ?: '1131858666672190',
        'to' => getenv('FLOWSELL_TEST_RECIPIENT') ?: '+919999999999',
        'template' => getenv('FLOWSELL_TEMPLATE_NAME') ?: 'order_update_en',
        'variables' => [
            'customer_name' => 'John',
            'order_id' => '#1234',
        ],
    ]);

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (FlowSellException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    fwrite(STDERR, json_encode($error->body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    exit(1);
}
