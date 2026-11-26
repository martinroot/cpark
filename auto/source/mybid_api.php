<?php
/**
 * Simple MyBid API client for campaign endpoints.
 *
 * Endpoints covered:
 * - GET /gateway/v1/api/campaign/status/:id
 * - GET /gateway/v1/api/campaign/:id
 * - POST /gateway/v1/api/statistic
 *
 * Returns arrays in format:
 * [
 *   'code' => int,
 *   'message' => string,
 *   'data' => mixed|null
 * ]
 */
class MyBidApi
{
    /**
     * @var string
     */
    private $token;

    /**
     * @var string
     */
    private $baseUrl;

    /**
     * @param string $token   X-Auth-Token
     * @param string $baseUrl Base API URL, default points to production
     */
    public function __construct($token, $baseUrl = 'http://api.mybid.io/gateway/v1/api')
    {
        $this->token = $token;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * GET /campaign/status/:id
     *
     * @param int $id
     * @return array{code:int,message:string,data:mixed}
     */
    public function getCampaignStatus($id)
    {
        $id = (int)$id;
        $url = $this->baseUrl . '/campaign/status/' . $id;
        return $this->request('GET', $url);
    }

    /**
     * GET /campaign/:id
     *
     * @param int $id
     * @return array{code:int,message:string,data:mixed}
     */
    public function getCampaign($id)
    {
        $id = (int)$id;
        $url = $this->baseUrl . '/campaign/' . $id;
        return $this->request('GET', $url);
    }

    /**
     * POST /statistic
     *
     * @param array $params
     * @return array{code:int,message:string,data:mixed}
     */
    public function getStatistic(array $params)
    {
        $url = $this->baseUrl . '/statistic';
        return $this->request('POST', $url, $params);
    }

    /**
     * Perform HTTP request with cURL and normalize response.
     *
     * @param string $method
     * @param string $url
     * @param array|null $payload
     * @return array{code:int,message:string,data:mixed}
     */
    private function request($method, $url, array $payload = null)
    {
        $ch = curl_init();
        $headers = [
            'Accept: application/json',
            'X-Auth-Token: ' . $this->token,
        ];
        $options = [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
        ];

        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
            $options[CURLOPT_POSTFIELDS] = json_encode($payload ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno) {
            return [
                'code' => 0,
                'message' => 'transport error: ' . $error,
                'data' => null,
            ];
        }

        // Try to decode JSON body
        $decoded = null;
        if ($body !== false && $body !== '' && $httpCode !== 204) {
            $decoded = json_decode($body, true);
        }

        // If API already returns the expected envelope, pass it through
        if (is_array($decoded) && array_key_exists('code', $decoded) && array_key_exists('message', $decoded) && array_key_exists('data', $decoded)) {
            // Ensure types are aligned
            $decoded['code'] = (int)$decoded['code'];
            $decoded['message'] = isset($decoded['message']) ? (string)$decoded['message'] : '';
            $decoded['data'] = array_key_exists('data', $decoded) ? $decoded['data'] : null;
            return $decoded;
        }

        // Normalize common cases
        if ($httpCode === 204) {
            return [
                'code' => 204,
                'message' => 'content not found',
                'data' => null,
            ];
        }

        // Fallback: wrap raw decoded data (if any) or null
        return [
            'code' => $httpCode ?: 500,
            'message' => '',
            'data' => $decoded !== null ? $decoded : null,
