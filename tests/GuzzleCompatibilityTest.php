<?php

namespace Daworks\Sens\Tests;

use Daworks\Sens\Exceptions\SensException;
use Daworks\Sens\Sms\Sms;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

/**
 * Guzzle 7 과 8 양쪽에서 똑같이 동작해야 하는 지점들.
 *
 * Guzzle 8 은 문자열이 아닌 헤더 값을 거부하고, HTTP 메서드를 받은 대소문자
 * 그대로 보내며, 응답이 없는 RequestException 에서 getResponse() 를 없앴다.
 * CI 는 두 메이저 버전을 모두 설치해 이 파일을 돌린다.
 */
class GuzzleCompatibilityTest extends TestCase
{
    /**
     * 내부 call() 을 직접 부를 수 있는 Sms.
     *
     * @param  array  $responses
     * @return \Daworks\Sens\Sms\Sms
     */
    protected function exposedSms(array $responses)
    {
        $sms = new class($this->config()) extends Sms {
            public function rawCall($method, $path, array $body = [], array $query = [])
            {
                return $this->call($method, $path, $body, $query);
            }
        };

        return $sms->setHttpClient($this->fakeClient($responses));
    }

    public function testSignatureHeadersAreStrings(): void
    {
        $headers = (new Sms($this->config()))->prepareRequestHeaders('POST', '/sms/v2/services/x/messages');

        $this->assertArrayHasKey('x-ncp-apigw-timestamp', $headers);
        $this->assertArrayHasKey('x-ncp-iam-access-key', $headers);
        $this->assertArrayHasKey('x-ncp-apigw-signature-v2', $headers);

        foreach ($headers as $name => $value) {
            $this->assertIsString($value, "Header [{$name}] must be a string for Guzzle 8.");
        }

        $this->assertMatchesRegularExpression('/^\d{13}$/', $headers['x-ncp-apigw-timestamp']);
    }

    /**
     * Guzzle 8 은 메서드를 받은 그대로 보낸다. 소문자로 넘겨도 SENS 에는
     * 대문자로 나가야 하고, 서명도 그 대문자 메서드를 덮어야 한다.
     */
    public function testLowercaseMethodIsSentUppercase(): void
    {
        $sms = $this->exposedSms([new Response(202, [], json_encode(['statusCode' => '202']))]);

        $sms->rawCall('post', '/sms/v2/services/ncp:sms:kr:123456789:sens/messages', ['type' => 'SMS']);

        $request = $this->lastRequest();

        $this->assertSame('POST', $request->getMethod());
        $this->assertSignatureMatchesRequest($request);
    }

    public function testRequestCarriesTheFullUrlAndStringHeaders(): void
    {
        $sms = $this->exposedSms([new Response(200, [], json_encode(['messages' => []]))]);

        $sms->rawCall('get', '/sms/v2/services/ncp:sms:kr:123456789:sens/messages', [], ['requestId' => 'R-1']);

        $request = $this->lastRequest();

        $this->assertSame('GET', $request->getMethod());
        $this->assertSame(
            'https://sens.apigw.ntruss.com/sms/v2/services/ncp:sms:kr:123456789:sens/messages?requestId=R-1',
            (string) $request->getUri()
        );
        $this->assertSame(self::ACCESS_KEY, $request->getHeaderLine('x-ncp-iam-access-key'));
        $this->assertSame('application/json; charset=utf-8', $request->getHeaderLine('Content-Type'));
        $this->assertSignatureMatchesRequest($request);
    }

    /**
     * Guzzle 8 의 RequestException 에는 getResponse() 가 없다. 응답 없이
     * 실패한 요청도 Error 가 아니라 SensException 으로 바뀌어야 한다.
     */
    public function testRequestFailureWithoutResponseBecomesSensException(): void
    {
        $sms = $this->exposedSms([
            new RequestException('Request body could not be read', new Request('POST', 'https://sens.apigw.ntruss.com')),
        ]);

        try {
            $sms->rawCall('POST', '/sms/v2/services/x/messages', ['type' => 'SMS']);
            $this->fail('SensException was not thrown.');
        } catch (SensException $e) {
            $this->assertNull($e->getStatusCode());
            $this->assertSame([], $e->getResponseBody());
            $this->assertSame('Request body could not be read', $e->getMessage());
            $this->assertInstanceOf(RequestException::class, $e->getPrevious());
        }
    }

    public function testNetworkFailureBecomesSensException(): void
    {
        $sms = $this->exposedSms([
            new ConnectException('Connection refused', new Request('POST', 'https://sens.apigw.ntruss.com')),
        ]);

        try {
            $sms->rawCall('POST', '/sms/v2/services/x/messages', ['type' => 'SMS']);
            $this->fail('SensException was not thrown.');
        } catch (SensException $e) {
            $this->assertNull($e->getStatusCode());
            $this->assertSame('Connection refused', $e->getMessage());
        }
    }

    /**
     * 사이트에 퍼블리시된 예전 설정 파일은 env() 값을 (int) 로 감싸지 않는다.
     * Guzzle 8 은 timeout 에 문자열을 받지 않으므로 숫자로 바꿔 넘긴다.
     */
    public function testNumericStringTimeoutsAreNormalized(): void
    {
        $sms = (new class(['http_timeout' => '20', 'http_connect_timeout' => '2.5'] + $this->config()) extends Sms {
            public function client()
            {
                return $this->httpClient();
            }
        });

        $this->assertSame(20, $sms->client()->getConfig('timeout'));
        $this->assertSame(2.5, $sms->client()->getConfig('connect_timeout'));
    }
}
