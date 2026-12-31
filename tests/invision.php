<?php
// Offline test of the packaged Invision gateway. Supply the unpacked application directory.
namespace IPS\nexus {
    class Gateway {}
}
namespace IPS\paysum\extensions\nexus\Gateway {
    // Capture the real request options without contacting the payment service.
    function curl_init($url) { return (object) ['url' => $url, 'options' => []]; }
    function curl_setopt_array($ch, $options) { $ch->options = $options; }
    function curl_setopt($ch, $key, $value) { $ch->options[$key] = $value; }
    function curl_exec($ch)
    {
        $GLOBALS['requests'][] = $ch->options;
        return json_encode(['id' => 'cs_' . str_repeat('a', 32), 'status' => 'pending']);
    }
    function curl_getinfo($ch, $key) { return array_shift($GLOBALS['codes']); }
    define('IPS\SUITE_UNIQUE_KEY', 'fixture');
    require $argv[1] . '/extensions/nexus/Gateway/paysum.php';
    $requests = [];
    $codes = [504, 200, 201, 200];
    $body = ['webhook_url' => 'https://store.example/webhook', 'client_reference_id' => 'ips:17'];
    try {
        _paysum::request('fixture', '', $body);
        throw new \LogicException('An uncertain response should fail.');
    } catch (\RuntimeException $error) {}
    $session = _paysum::request('fixture', '', $body);
    $body['client_reference_id'] = 'ips:18';
    _paysum::request('fixture', '', $body);
    _paysum::request('fixture', $session['id']);
    $keys = array_map(static function ($row) {
        return array_values(array_filter($row[CURLOPT_HTTPHEADER],
            static fn ($value) => strpos($value, 'Idempotency-Key: ') === 0));
    }, $requests);
    if (count($keys[0]) !== 1 || $keys[0] !== $keys[1] || $keys[1] === $keys[2] || $keys[3] !== []) {
        throw new \RuntimeException('Incorrect checkout replay key.');
    }
    echo "Invision timeout, replay, independent transactions and readback passed.\n";
}
